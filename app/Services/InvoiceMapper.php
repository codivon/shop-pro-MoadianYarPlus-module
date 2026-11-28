<?php

namespace Modules\MoadianYarPlus\Services;

use App\Models\Order;
use Modules\MoadianYarPlus\Models\MoadianGoods;
use Modules\MoadianYarPlus\Models\MoadianProductMapping;
use Modules\MoadianYarPlus\Models\MoadianSetting;

/**
 * نگاشت سفارش فروشگاه → ساختار رسمی صورتحساب الکترونیکی (header/body/payments).
 *
 * قواعد حسابی دستورالعمل رسمی (RC_IITP.IS §7 — همهٔ مقادیر ریالی «قطع می‌شوند
 * نه گرد» R1–R3):
 *   prdis  = am × fee            (قطع)
 *   adis   = prdis − dis
 *   vam    = trunc(adis × vra/100)
 *   tsstam = adis + vam
 *   tbill  = Σ tsstam
 *
 * حالت قیمت‌ها (vat_mode):
 *   inclusive — قیمت فروشگاه شامل مالیات است (رایج‌ترین حالت ایران):
 *       vam = trunc(line_incl × vra/(100+vra))؛ adis = line_incl − vam
 *       ⇒ Σ tsstam برابر مبلغ پرداخت‌شدهٔ سفارش می‌ماند (تطابق بانکی).
 *   exclusive — قیمت‌ها بدون مالیات: vam روی قیمت محاسبه و اضافه می‌شود.
 *
 * تخفیف سفارش (discount_price/discount_percent هسته) به‌صورت تناسبی روی
 * ردیف‌ها تقسیم می‌شود (dis ردیف) و بازگشت وجه ردیف هم از مبلغ ردیف کسر می‌شود.
 */
class InvoiceMapper
{
    /** حاشیهٔ خطای شناور برای «قطع» مطابق معنای ریاضی (نه گرد کردن) */
    private const FLOAT_EPSILON = 1e-6;

    /**
     * نگاشت کامل یک سفارش به دادهٔ صورتحساب.
     *
     * @return array{
     *   header: array<string, mixed>,
     *   body: array<int, array<string, mixed>>,
     *   payments: array<int, array<string, mixed>>,
     *   buyer: array<string, ?string>,
     *   notes: array<int, string>
     * }
     */
    public function mapOrder(Order $order): array
    {
        $items = $order->items()->orderBy('id')->get();
        $currency = MoadianSetting::get('currency_unit', 'rial') === 'toman' ? 'toman' : 'rial';
        $vatMode = MoadianSetting::get('vat_mode', 'inclusive') === 'exclusive' ? 'exclusive' : 'inclusive';
        $vatDefault = (float) MoadianSetting::get('vat_default', '10');
        $fallbackGoods = (string) MoadianSetting::get('fallback_goods_id', '2720000166053');
        $shippingGoods = (string) MoadianSetting::get('shipping_goods_id', $fallbackGoods);
        $muDefault = (string) MoadianSetting::get('measurement_unit_default', '1627');
        $inty = (string) MoadianSetting::get('inty_default', '1');
        $setm = (string) MoadianSetting::get('settlement_method_default', '1');

        $notes = [];

        // ─── محاسبهٔ تخفیف سفارش (مقدار مطلق ریالی) ───
        $orderDiscountTotal = $this->orderDiscountRial($order, $currency);

        // ─── ردیف‌های محصول ───
        $lines = [];
        $grossSum = 0;

        foreach ($items as $item) {
            $lineIncl = $this->toRial((int) $item->price * (int) $item->quantity, $currency);

            // بازگشت وجه — کسر از مبلغ ردیف (برگشت کامل در گزارش‌های فاز ۲ با
            // صورتحساب «برگشت از فروش» پیگیری می‌شود)
            $refunded = $this->toRial((int) ($item->refunded_amount ?? 0), $currency);
            if ($refunded > 0) {
                $lineIncl = max(0, $lineIncl - $refunded);
                if ($lineIncl === 0) {
                    continue; // ردیف بازگشت کامل — حذف از این صورتحساب
                }
                $notes[] = 'کسر بازگشت وجه ردیف «'.$item->title.'» از مبلغ صورتحساب.';
            }

            if ($lineIncl <= 0) {
                continue;
            }

            $mapping = $item->product_id
                ? MoadianProductMapping::query()->where('product_id', (int) $item->product_id)->first()
                : null;

            $sstid = $mapping?->sstid ?? $fallbackGoods;
            if ($mapping === null) {
                $notes[] = 'ردیف «'.$item->title.'» ماپینگ شناسه کالا ندارد — از شناسهٔ جایگزین استفاده شد.';
            }

            $mu = $mapping?->mu ?? $muDefault;
            $vra = $mapping?->effectiveVat($vatDefault) ?? $vatDefault;

            $lines[] = [
                'type' => 'product',
                'product_id' => $item->product_id ? (int) $item->product_id : null,
                'sstid' => $sstid,
                'sstt' => mb_substr((string) $item->title, 0, 200),
                'am' => (int) $item->quantity,
                'mu' => $mu,
                'vra' => $vra,
                'line_incl' => $lineIncl,
            ];

            $grossSum += $lineIncl;
        }

        // ─── ردیف هزینهٔ ارسال ───
        $shipping = $this->toRial((int) ($order->shipping_cost ?? 0), $currency);
        if ($shipping > 0) {
            $shipVra = $this->goodsVat($shippingGoods, $vatDefault);

            $lines[] = [
                'type' => 'shipping',
                'product_id' => null,
                'sstid' => $shippingGoods,
                'sstt' => 'هزینهٔ ارسال سفارش',
                'am' => 1,
                'mu' => $muDefault,
                'vra' => $shipVra,
                'line_incl' => $shipping,
            ];

            $grossSum += $shipping;
        }

        if ($lines === [] || $grossSum <= 0) {
            throw new \RuntimeException('سفارش فاقد ردیف قابل صورتحساب است.');
        }

        // ─── تقسیم تناسبی تخفیف سفارش روی ردیف‌ها (قطع؛ باقیمانده به آخرین ردیف) ───
        if ($orderDiscountTotal > 0 && $grossSum > 0) {
            $distributed = 0;

            foreach ($lines as $i => &$line) {
                if ($i === count($lines) - 1) {
                    $share = max(0, min($line['line_incl'], $orderDiscountTotal - $distributed));
                } else {
                    $share = (int) floor($line['line_incl'] * $orderDiscountTotal / $grossSum + self::FLOAT_EPSILON);
                    $share = min($share, $line['line_incl']);
                    $distributed += $share;
                }

                $line['dis'] = $share;
                $line['line_incl'] -= $share;
            }
            unset($line);
        } else {
            foreach ($lines as &$line) {
                $line['dis'] = 0;
            }
            unset($line);
        }

        // ─── زنجیرهٔ حسابی هر ردیف مطابق دستورالعمل ───
        $body = [];

        foreach ($lines as $line) {
            $body[] = $this->buildLine($line, $vatMode);
        }

        // ─── رانش گردش‌گیری: اختلاف Σ tsstam با مبلغ پرداخت‌شده گزارش می‌شود ───
        // در حالت inclusive چند ریال اختلاف ذاتیِ «قطع کردن» مالیات است
        // (مثال رسمی: خط ۱۰۹ ریالی با vra=10 فقط با ۱۰۸ ریال قابل بیان است).
        // سامانهٔ مودیان فقط سازگاری درونی هر ردیف را می‌سنجد؛ اجبار جبران
        // ردیف آخر، خریدار را بالاتر از پرداخت واقعی صورتحساب می‌داد — صحیح نیست.
        if ($vatMode === 'inclusive') {
            $orderTotal = $this->toRial((int) $order->price, $currency);
            $sumTsstam = (int) array_sum(array_column($body, 'tsstam'));
            $drift = $orderTotal - $sumTsstam;

            if (abs($drift) > max((int) floor($orderTotal * 0.01), 100000)) {
                $notes[] = 'اختلاف مبلغ صورتحساب با مبلغ سفارش بیش از ۱٪ است ('.$drift.' ریال) — مبالغ دستی بررسی شود.';
            } elseif ($drift !== 0) {
                $notes[] = 'اختلاف گردش‌گیری مالیات ('.$drift.' ریال) بین صورتحساب و مبلغ پرداخت — ذاتیِ قاعدهٔ «قطع» دستورالعمل.';
            }
        }

        // ─── جمع سرصورتحساب (R10) ───
        $tprdis = (int) array_sum(array_column($body, 'prdis'));
        $tdis = (int) array_sum(array_column($body, 'dis'));
        $tadis = (int) array_sum(array_column($body, 'adis'));
        $tvam = (int) array_sum(array_column($body, 'vam'));
        $todam = 0;
        $tbill = (int) array_sum(array_column($body, 'tsstam'));

        // ─── سرصورتحساب (header) ───
        // نکتهٔ رسمی: برای inty=2 فیلدهای setm/cap/insp «خارج از الگو» است
        // (Table 1 — T2·P1) و نباید ارسال شوند.
        $header = [
            'taxid' => '',        // پس از ذخیرهٔ رکورد با TaxIdService تولید می‌شود
            'indatim' => null,    // زمان صدور (ms) — زمان ذخیرهٔ رکورد
            'indati2m' => null,   // زمان ایجاد (ms)
            'inty' => (int) $inty,
            'inno' => '',         // پس از ذخیرهٔ رکورد
            'irtaxid' => null,
            'inp' => (int) MoadianSetting::get('inp_default', '1'),
            'ins' => 1,
            'tins' => (string) MoadianSetting::get('seller_tins', ''),
            'tprdis' => $tprdis,
            'tdis' => $tdis,
            'tadis' => $tadis,
            'tvam' => $tvam,
            'todam' => $todam,
            'tbill' => $tbill,
        ];

        if ((int) $inty === 1) {
            $header['setm'] = (int) $setm;
        }

        // ─── خریدار ───
        $buyer = $this->extractBuyer($order, (int) $inty);

        $header['tob'] = $buyer['tob'] !== null ? (int) $buyer['tob'] : null;
        $header['tinb'] = $buyer['tinb'];
        $header['bid'] = $buyer['bid'];
        $header['bpc'] = $buyer['bpc'];

        // ─── پرداخت‌ها ───
        $payments = $this->buildPayments($order, $currency);

        return [
            'header' => $header,
            'body' => $body,
            'payments' => $payments,
            'buyer' => $buyer,
            'notes' => $notes,
        ];
    }

    /* ==================== زنجیرهٔ حسابی ردیف ==================== */

    /**
     * ساخت یک ردیف کامل با زنجیرهٔ رسمی دستورالعمل.
     *
     * هویت الزامی سامانه (R4–R9): prdis = trunc(am×fee)؛ adis = prdis−dis؛
     * vam = trunc(adis×vra/100)؛ tsstam = adis+vam.
     * حالت inclusive: از مبلغ شامل‌مالیات، بزرگ‌ترین adis انتخاب می‌شود که
     * adis + trunc(adis×vra/100) ≤ مبلغ شامل‌مالیات باشد (مطابق ریاضیاتِ
     * «قطع» — فرمول معکوس خطاهای ۱ ریالی می‌دهد).
     *
     * @param  array<string, mixed>  $line
     * @return array<string, mixed>
     */
    protected function buildLine(array $line, string $vatMode): array
    {
        $am = (float) $line['am'];
        $vra = (float) $line['vra'];
        $dis = (int) ($line['dis'] ?? 0);
        $lineNetIncl = (int) $line['line_incl']; // شامل مالیات، پس از همهٔ تخفیف‌ها

        if ($am <= 0) {
            throw new \RuntimeException('مقدار ردیف صفر یا منفی است.');
        }

        if ($lineNetIncl <= 0) {
            throw new \RuntimeException('مبلغ ردیف صفر یا منفی است.');
        }

        if ($dis < 0) {
            $dis = 0;
        }

        if ($vatMode === 'inclusive') {
            // بزرگ‌ترین adis که adis + vam(adis) ≤ مبلغ شامل‌مالیات
            $adis = self::trunc($lineNetIncl * 100 / (100 + $vra));

            while ($adis > 0 && $adis + self::trunc($adis * $vra / 100) > $lineNetIncl) {
                $adis--;
            }
        } else {
            // قیمت‌ها بدون مالیات: adis = مبلغ ردیف؛ vam روی آن محاسبه می‌شود
            $adis = $lineNetIncl;
        }

        $prdisTarget = $adis + $dis;

        // fee با دقت ۸ رقم اعشار طوری که trunc(am × fee) دقیقاً prdisTarget شود
        $fee = self::floor8($prdisTarget / $am);
        $prdis = self::trunc($am * $fee);

        if ($prdis !== $prdisTarget) {
            $fee += ($prdisTarget - $prdis) / $am;
            $fee = self::floor8($fee);
            $prdis = self::trunc($am * $fee);
        }

        // زنجیرهٔ نهایی — همیشه از مقادیر واقعیِ payload (سازگاری درونی تضمین)
        $adis = $prdis - $dis;
        $vam = self::trunc($adis * $vra / 100);
        $tsstam = $adis + $vam;

        return [
            'sstid' => (string) $line['sstid'],
            'sstt' => (string) $line['sstt'],
            'am' => $am,
            'mu' => (string) $line['mu'],
            'fee' => $fee,
            'prdis' => $prdis,
            'dis' => $dis,
            'adis' => $adis,
            'vra' => $vra,
            'vam' => $vam,
            'tsstam' => $tsstam,
            'product_id' => $line['product_id'] ?? null,
            'item_type' => (string) $line['type'],
        ];
    }

    /* ==================== خریدار و پرداخت ==================== */

    /**
     * استخراج اطلاعات خریدار از سفارش.
     *
     * قواعد خریدار نوع اول (S1 §7-9):
     *   حقوقی (tob=2) → tinb (شماره اقتصادی)؛
     *   حقیقی (tob=1) → tinb یا (bid کد ملی + bpc کد پستی).
     *
     * منبع داده: کد ملی کاربر (users.national_code) + کد پستی سفارش.
     * کد اقتصادی خریدار حقوقی از سفارش در دسترس نیست — ویرایش دستی ادمین
     * پس از ساخت پیش‌نویس مستقیم روی رکورد صورتحساب انجام می‌شود
     * (InvoicesController::updateBuyer) و سپس اعتبارسنجی اعمال می‌شود.
     *
     * @return array{tob: ?int, tinb: ?string, bid: ?string, bpc: ?string}
     */
    protected function extractBuyer(Order $order, int $inty): array
    {
        $buyer = ['tob' => null, 'tinb' => null, 'bid' => null, 'bpc' => null];

        if ($inty !== 1) {
            return $buyer; // نوع دوم/سوم: اطلاعات خریدار اختیاری/خارج از الگو
        }

        $bid = trim((string) ($order->user->national_code ?? ''));
        $bpc = trim((string) ($order->postal_code ?? ''));

        if ($bid !== '') {
            $buyer['tob'] = 1;
            $buyer['bid'] = $bid;
            $buyer['bpc'] = $bpc !== '' ? $bpc : null;
        }

        return $buyer;
    }

    /**
     * آرایهٔ پرداخت‌ها — درگاه اینترنتی (pmt=۵) با شمارهٔ پیگیری.
     *
     * قواعد رسمی فیلدهای پرداخت (S1 §7-۵۶):
     *   • trn «شمارهٔ پیگیری» — فقط رقم، حداکثر ۱۴ نویسه؛ بدون شمارهٔ معتبر
     *     آرایهٔ پرداخت حذف می‌شود (پرداخت‌ها برای نوع ۱/۲ اختیاری‌اند)
     *   • pid «کد فراگیر پرداخت‌کننده» — فقط رقم ≤۱۲ (چیزی جز رقم نمی‌پذیرد)
     *   • pdt زمان پرداخت — میلی‌ثانیه با دقت «روز»
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildPayments(Order $order, string $currency): array
    {
        $digits = preg_replace('/\D+/', '', (string) ($order->tracking_code ?? '')) ?? '';

        // trn فقط رقم ≤۱۴ — رهگیری نامعتبر یعنی بدون پرداخت (اختیاری)
        if ($digits === '' || strlen($digits) > 14) {
            return [];
        }

        $paidAt = ($order->updated_at ?? now())->copy()->startOfDay();

        return [[
            'iinn' => null,
            'acn' => null,
            'trmn' => null,
            'trn' => $digits,
            'pcn' => null,
            'pid' => null,
            'pmt' => (int) MoadianSetting::get('payment_method_default', '5'),
            'pdt' => $paidAt->getTimestamp() * 1000,
        ]];
    }

    /* ==================== ابزار ==================== */

    /** تبدیل مبلغ فروشگاه به ریال (واحد پول قابل تنظیم) */
    protected function toRial(int $amount, string $currency): int
    {
        return $currency === 'toman' ? $amount * 10 : $amount;
    }

    /** تخفیف سفارش به ریال — discount_price یا discount_percent */
    protected function orderDiscountRial(Order $order, string $currency): int
    {
        if (! empty($order->discount_price)) {
            return $this->toRial((int) $order->discount_price, $currency);
        }

        if (! empty($order->discount_percent) && ! empty($order->price)) {
            return (int) floor($this->toRial((int) $order->price, $currency) * min(100, (int) $order->discount_percent) / 100);
        }

        return 0;
    }

    /** نرخ VAT رسمی یک شناسه از فهرست کالا — در نبودش نرخ پیش‌فرض */
    protected function goodsVat(string $sstid, float $default): float
    {
        $goods = MoadianGoods::query()->where('sstid', $sstid)->first();

        return $goods !== null && $goods->vat > 0 ? (float) $goods->vat : $default;
    }

    /** قطع (truncate) با محافظ خطای شناور — هرگز گرد نمی‌کند */
    public static function trunc(float $value): int
    {
        return (int) floor($value + self::FLOAT_EPSILON);
    }

    /** قطع به ۸ رقم اعشار */
    public static function floor8(float $value): float
    {
        return floor($value * 1e8 + self::FLOAT_EPSILON) / 1e8;
    }
}
