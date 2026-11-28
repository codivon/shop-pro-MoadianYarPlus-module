<?php

namespace Modules\MoadianYarPlus\Services;

use App\Models\Order;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianInvoiceItem;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Support\JalaliDate;

/**
 * موتور اصلی مودیان‌یار — چرخهٔ کامل صورتحساب الکترونیکی.
 *
 * اصول ایمنی (الگوی SyncService پکیج حسابداری):
 *   • idempotency — یگانهٔ (order_id, environment)؛ تلاش دوباره هرگز رکورد دوباره نمی‌سازد
 *   • نشت‌ناپذیری — هیچ استثنایی به فلوی سفارش/پنل نشت نمی‌کند؛ به status + لاگ تبدیل می‌شود
 *   • taxid یک‌بار برای همیشه — بازتولید taxid خطای 0300101 سامانه را می‌آورد
 *   • خطای شبکه ≠ رد — بعد از ارسالِ نامطمئن، status=pending و استعلام قضاوت می‌کند
 */
class InvoiceService
{
    public function __construct(
        protected InvoiceMapper $mapper = new InvoiceMapper(),
        protected InvoiceValidator $validator = new InvoiceValidator(),
        protected MoadianClient $client = new MoadianClient(),
    ) {
    }

    /* ==================== پیش‌نویس ==================== */

    /**
     * ساخت پیش‌نویس صورتحساب برای سفارش — idempotent.
     *
     * @return array{ok: bool, message: string, invoice: ?MoadianInvoice}
     */
    public function createDraftForOrder(Order $order): array
    {
        try {
            if (! MoadianSetting::enabled('moadian_yar_plus_enabled')) {
                return ['ok' => false, 'message' => 'پکیج مودیان‌یار غیرفعال است.'];
            }

            $environment = MoadianSetting::environment();

            $existing = MoadianInvoice::query()
                ->where('order_id', $order->id)
                ->where('environment', $environment)
                ->first();

            if ($existing !== null && $existing->status !== MoadianInvoice::STATUS_FAILED) {
                return ['ok' => true, 'message' => 'صورتحساب این سفارش از قبل موجود است.', 'invoice' => $existing];
            }

            $mapped = $this->mapper->mapOrder($order);

            $invoice = $existing ?: new MoadianInvoice([
                'order_id' => $order->id,
                'environment' => $environment,
            ]);

            $invoice->inty = (string) ($mapped['header']['inty'] ?? '1');
            $invoice->ins = '1';
            $invoice->inp = (string) ($mapped['header']['inp'] ?? '1');
            $invoice->tob = $mapped['buyer']['tob'] !== null ? (string) $mapped['buyer']['tob'] : null;
            $invoice->tinb = $mapped['buyer']['tinb'];
            $invoice->bid = $mapped['buyer']['bid'];
            $invoice->bpc = $mapped['buyer']['bpc'];
            $invoice->tprdis = (int) $mapped['header']['tprdis'];
            $invoice->tdis = (int) $mapped['header']['tdis'];
            $invoice->tadis = (int) $mapped['header']['tadis'];
            $invoice->tvam = (int) $mapped['header']['tvam'];
            $invoice->todam = (int) $mapped['header']['todam'];
            $invoice->tbill = (int) $mapped['header']['tbill'];
            $invoice->setm = isset($mapped['header']['setm']) ? (string) $mapped['header']['setm'] : null;
            $invoice->status = MoadianInvoice::STATUS_DRAFT;
            $invoice->error_code = null;
            $invoice->error_message = null;
            $invoice->meta = [
                'origin' => $existing === null ? 'auto' : ($existing->meta['origin'] ?? 'auto'),
                'notes' => $mapped['notes'],
                'payments' => $mapped['payments'],
                'buyer' => $mapped['buyer'],
                'mapped_at' => now()->toIso8601String(),
                'currency_unit' => MoadianSetting::get('currency_unit', 'rial'),
                'vat_mode' => MoadianSetting::get('vat_mode', 'inclusive'),
            ];
            $invoice->save();

            // ردیف‌ها — بازسازی کامل
            if ($existing !== null) {
                $existing->items()->delete();
            }

            foreach ($mapped['body'] as $line) {
                MoadianInvoiceItem::query()->create([
                    'moadian_yar_plus_invoice_id' => $invoice->id,
                    'sstid' => (string) $line['sstid'],
                    'sstt' => (string) $line['sstt'],
                    'am' => (float) $line['am'],
                    'mu' => (string) $line['mu'],
                    'fee' => (float) $line['fee'],
                    'prdis' => (int) $line['prdis'],
                    'dis' => (int) $line['dis'],
                    'adis' => (int) $line['adis'],
                    'vra' => (float) $line['vra'],
                    'vam' => (int) $line['vam'],
                    'tsstam' => (int) $line['tsstam'],
                    'product_id' => $line['product_id'],
                    'item_type' => (string) $line['item_type'],
                ]);
            }

            foreach ($mapped['notes'] as $note) {
                MoadianLog::record('draft', $note, 'warn', $invoice->id, $order->id);
            }

            MoadianLog::record(
                'draft',
                'پیش‌نویس صورتحساب سفارش #'.$order->id.' ساخته شد — '.$invoice->items()->count().' ردیف، مجموع '.number_format($invoice->tbill).' ریال.',
                'info',
                $invoice->id,
                $order->id
            );

            return ['ok' => true, 'message' => 'پیش‌نویس صورتحساب ساخته شد.', 'invoice' => $invoice];
        } catch (\Throwable $e) {
            MoadianLog::record('draft', 'ساخت پیش‌نویس سفارش #'.$order->id.' ناموفق: '.$e->getMessage(), 'error', null, $order->id);

            return ['ok' => false, 'message' => $e->getMessage(), 'invoice' => null];
        }
    }

    /**
     * ساخت پیش‌نویس صورتحساب «دستی» — فروش خارج از فروشگاه (حضوری/آفلاین).
     *
     * برخلاف createDraftForOrder هیچ سفارشی وجود ندارد؛ خریدار و ردیف‌ها کامل
     * از فرم ادمین می‌آیند و زنجیرهٔ حسابی رسمی (R4–R10) همین‌جا با همان
     * قواعد mapping سفارش‌محور بازمحاسبه می‌شود تا خروجی یکسان بماند.
     *
     * ورودی: inty، فیلدهای خریدار (tob/tinb/bid/bpc) و items شامل
     * sstid/sstt/am/mu/fee/dis/vra/product_id — ارقام فارسی با $normalize نرمال می‌شوند.
     *
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message: string, invoice: ?MoadianInvoice}
     */
    public function createManualDraft(array $input): array
    {
        try {
            if (! MoadianSetting::enabled('moadian_yar_plus_enabled')) {
                return ['ok' => false, 'message' => 'پکیج مودیان‌یار غیرفعال است.'];
            }

            // ⚠️ نرمال‌سازی ورودی کاربر — ارقام فارسی/عربی و جداکننده‌های فارسی
            // (تبدیل مستقیم (float) روی '۱۰۰٬۰۰۰' صفر می‌دهد و مبلغ را بی‌صدا صفر می‌کند!)
            $normalize = fn ($value) => JalaliDate::latin(
                str_replace([',', '،', '٬', ' ', '‌'], '', trim((string) $value))
            );

            $inty = ((string) ($input['inty'] ?? '1')) === '2' ? '2' : '1';

            /* ─── خریدار ─── */
            $tob = null;
            $tinb = null;
            $bid = null;
            $bpc = null;

            if ($inty === '1') {
                $tinb = trim((string) ($input['tinb'] ?? ''));
                $bid = trim((string) ($input['bid'] ?? ''));
                $bpc = trim((string) ($input['bpc'] ?? ''));
                $tobInput = trim((string) ($input['tob'] ?? ''));

                // خریدار حقوقی (شمارهٔ اقتصادی) → tob=۲؛ حقیقی → tob=۱؛
                // tob=۳/۴ (نهادهای خاص) هم کد/شناسهٔ ملی لازم دارند
                $tob = $tobInput !== '' ? $tobInput : ($tinb !== '' ? '2' : '1');

                if ($bid === '') {
                    return ['ok' => false, 'message' => 'کد/شناسهٔ ملی خریدار برای صورتحساب نوع اول الزامی است.'];
                }

                if ($tob === '2' && $tinb === '') {
                    return ['ok' => false, 'message' => 'برای خریدار حقوقی، «شمارهٔ اقتصادی» الزامی است.'];
                }

                // قاعدهٔ رسمی (اعتبارسنجی داخلی): خریدار بدون شمارهٔ اقتصادی،
                // «کد/شناسهٔ ملی + کد پستی» هر دو را لازم دارد — همین‌جا
                // واضح گفته می‌شود تا پیش‌نویسِ محکوم‌به‌رد ساخته نشود.
                if ($tinb === '' && $bpc === '') {
                    $bpcMessage = $tob === '1'
                        ? 'برای خریدار حقیقی، «کد پستی خریدار» الزامی است (در کنار کد/شناسهٔ ملی).'
                        : 'برای این نوع خریدار بدون شمارهٔ اقتصادی، «کد پستی خریدار» الزامی است (در کنار کد/شناسهٔ ملی).';

                    return ['ok' => false, 'message' => $bpcMessage];
                }
            }

            /* ─── ردیف‌ها ─── */
            $rawItems = array_values(array_filter((array) ($input['items'] ?? []), fn ($row) => is_array($row)));

            if ($rawItems === []) {
                return ['ok' => false, 'message' => 'حداقل یک ردیف کالا/خدمت لازم است.'];
            }

            if (count($rawItems) > 100) {
                return ['ok' => false, 'message' => 'حداکثر ۱۰۰ ردیف در هر صورتحساب مجاز است — تعداد ردیف‌ها را کم کنید.'];
            }

            $body = [];
            $tprdis = 0;
            $tdis = 0;
            $tadis = 0;
            $tvam = 0;
            $tbill = 0;

            foreach ($rawItems as $index => $row) {
                $sstid = trim((string) ($row['sstid'] ?? ''));
                $sstt = trim((string) ($row['sstt'] ?? ''));

                // نام ردیف برای پیام خطا — عنوان اگر بود، وگرنه شمارهٔ ردیف
                $rowName = $sstt !== '' ? mb_substr($sstt, 0, 40) : ('ردیف '.($index + 1));

                if (! preg_match('/^[0-9]{7,20}$/', $sstid)) {
                    return ['ok' => false, 'message' => 'شناسهٔ کالا/خدمت «'.$rowName.'» باید عددی ۷ تا ۲۰ رقمی باشد.'];
                }

                $am = (float) ($normalize($row['am'] ?? 0) ?: 0);
                $fee = (float) ($normalize($row['fee'] ?? 0) ?: 0);
                $dis = (float) ($normalize($row['dis'] ?? 0) ?: 0);
                $vra = (float) ($normalize($row['vra'] ?? 0) ?: 0);

                if ($am <= 0) {
                    return ['ok' => false, 'message' => 'تعداد ردیف «'.$rowName.'» باید مثبت باشد.'];
                }

                if ($fee < 0 || $dis < 0) {
                    return ['ok' => false, 'message' => 'مبلغ واحد یا تخفیف ردیف «'.$rowName.'» نمی‌تواند منفی باشد.'];
                }

                if ($vra < 0 || $vra > 100) {
                    return ['ok' => false, 'message' => 'نرخ مالیات ردیف «'.$rowName.'» باید بین ۰ تا ۱۰۰ باشد.'];
                }

                // زنجیرهٔ حسابی رسمی — قطع (نه گرد)، همان قواعد updateCorrectionItems
                $prdis = InvoiceMapper::trunc($am * $fee);
                $disInt = min((int) floor($dis), $prdis);
                $adis = $prdis - $disInt;
                $vam = InvoiceMapper::trunc($adis * $vra / 100);
                $tsstam = $adis + $vam;

                // شرح حداکثر ۲۰۰ نویسه — همان سقف mapping سفارش‌محور؛ شرح بلندتر
                // رد سامانه می‌شود، پس اینجا قطع می‌شود نه در لحظهٔ ارسال
                $body[] = [
                    'sstid' => $sstid,
                    'sstt' => mb_substr($sstt !== '' ? $sstt : $sstid, 0, 200), // شرح خالی ⇒ شناسه به‌جای شرح
                    'am' => InvoiceMapper::floor8($am),
                    // mu باید کد عددی واحد اندازه‌گیری باشد — متنیِ نامعتبر ⇒ null
                    // (در buildPayload با (int) کست می‌شود؛ رشتهٔ متنی بی‌صدا صفر می‌شد)
                    'mu' => preg_match('/^[0-9]{1,4}$/', trim((string) ($row['mu'] ?? ''))) ? trim((string) $row['mu']) : null,
                    'fee' => InvoiceMapper::floor8($fee),
                    'prdis' => $prdis,
                    'dis' => $disInt,
                    'adis' => $adis,
                    'vra' => $vra,
                    'vam' => $vam,
                    'tsstam' => $tsstam,
                    'product_id' => filled($row['product_id'] ?? null) ? (int) $row['product_id'] : null,
                    'item_type' => 'product',
                ];

                $tprdis += $prdis;
                $tdis += $disInt;
                $tadis += $adis;
                $tvam += $vam;
                $tbill += $tsstam;
            }

            /* ─── پرداخت (فقط نوع اول — نوع دوم طبق دستورالعمل بدون پرداخت) ─── */
            $pmt = (int) (filled($input['pmt'] ?? null) ? $input['pmt'] : MoadianSetting::get('payment_method_default', '5'));
            $pmt = max(1, min(7, $pmt));

            // trn فقط رقم تا ۱۴ نویسه (فرمت رسمی) — رهگیری حروفی نادیده گرفته می‌شود
            $trn = preg_match('/^[0-9]{1,14}$/', $normalize($input['trn'] ?? ''))
                ? $normalize($input['trn'])
                : null;

            // قاعدهٔ هم‌سو با mapping سفارش‌محور: درگاه اینترنتی (pmt=۵) بدون شمارهٔ
            // پیگیری معتبر ⇒ کل آرایهٔ پرداخت حذف می‌شود (خطای سامانه کمتر از نداشتنِ آن)
            $payments = $inty === '1' && ! ($pmt === 5 && $trn === null)
                ? [[
                    // شکل JSON کامل و هم‌تراز با InvoiceMapper::buildPayments
                    'iinn' => null,
                    'trmn' => null,
                    'trn' => $trn,
                    'acn' => null,
                    'pcn' => null,
                    'pid' => null,
                    'pmt' => $pmt,
                    // دقت «روز» — الگوی buildPayments در InvoiceMapper
                    'pdt' => now()->startOfDay()->getTimestamp() * 1000,
                ]]
                : [];

            $invoice = new MoadianInvoice([
                'order_id' => null,
                'environment' => MoadianSetting::environment(),
                'inty' => $inty,
                'ins' => '1',
                'inp' => (string) MoadianSetting::get('inp_default', '1'),
                'tob' => $tob,
                'tinb' => $tinb !== '' ? $tinb : null,
                'bid' => $bid !== '' ? $bid : null,
                'bpc' => $bpc !== '' ? $bpc : null,
                'tprdis' => $tprdis,
                'tdis' => $tdis,
                'tadis' => $tadis,
                'tvam' => $tvam,
                'todam' => 0,
                'tbill' => $tbill,
                'setm' => $inty === '1' ? (string) MoadianSetting::get('settlement_method_default', '1') : null,
                'status' => MoadianInvoice::STATUS_DRAFT,
                'meta' => [
                    'origin' => 'manual',
                    'notes' => [],
                    'payments' => $payments,
                    'buyer' => [
                        'tob'  => $tob,
                        'tinb' => $tinb !== '' ? $tinb : null,
                        'bid'  => $bid !== '' ? $bid : null,
                        'bpc'  => $bpc !== '' ? $bpc : null,
                    ],
                    'mapped_at' => now()->toIso8601String(),
                    'currency_unit' => MoadianSetting::get('currency_unit', 'rial'),
                    'vat_mode' => MoadianSetting::get('vat_mode', 'inclusive'),
                ],
            ]);
            $invoice->save();

            $this->persistItems($invoice, $body);

            MoadianLog::record(
                'draft',
                'پیش‌نویس دستی صورتحساب ساخته شد — '.count($body).' ردیف، مجموع '.number_format($tbill).' ریال.',
                'info',
                $invoice->id,
                null
            );

            return ['ok' => true, 'message' => 'پیش‌نویس دستی صورتحساب ساخته شد — اعتبارسنجی و ارسال کنید.', 'invoice' => $invoice];
        } catch (\Throwable $e) {
            MoadianLog::record('draft', 'ساخت پیش‌نویس دستی صورتحساب ناموفق: '.$e->getMessage(), 'error');

            return ['ok' => false, 'message' => $e->getMessage(), 'invoice' => null];
        }
    }

    /* ==================== اعتبارسنجی ==================== */

    /**
     * اعتبارسنجی کامل و آماده‌سازی payload نهایی — تولید taxid/inno/تاریخ‌ها.
     *
     * @return array{ok: bool, message: string, result?: array, invoice?: MoadianInvoice}
     */
    public function validateInvoice(MoadianInvoice $invoice, bool $persist = true): array
    {
        try {
            $this->assertConfigured();

            $payload = $this->buildPayload($invoice);

            $result = $this->validator->validate(
                $payload['header'],
                $payload['body'],
                $payload['payments']
            );

            if ($persist) {
                if ($result['valid']) {
                    if ($invoice->status === MoadianInvoice::STATUS_DRAFT || $invoice->status === MoadianInvoice::STATUS_FAILED) {
                        $invoice->status = MoadianInvoice::STATUS_VALIDATED;
                    }
                    $invoice->error_code = null;
                    $invoice->error_message = null;
                } else {
                    $invoice->error_message = implode(' | ', array_slice($result['errors'], 0, 5));
                }

                $invoice->meta = array_merge((array) $invoice->meta, [
                    'payload' => $payload,
                    'validation' => [
                        'valid' => $result['valid'],
                        'errors' => $result['errors'],
                        'warnings' => $result['warnings'],
                        'checked_at' => now()->toIso8601String(),
                    ],
                ]);
                $invoice->save();

                MoadianLog::record(
                    'validate',
                    $result['valid']
                        ? 'اعتبارسنجی صورتحساب #'.$invoice->id.' موفق بود (taxid: '.$invoice->taxid.').'
                        : 'اعتبارسنجی صورتحساب #'.$invoice->id.' ناموفق: '.implode(' | ', array_slice($result['errors'], 0, 3)),
                    $result['valid'] ? 'success' : 'error',
                    $invoice->id,
                    $invoice->order_id,
                    ['errors' => $result['errors'], 'warnings' => $result['warnings']]
                );
            }

            return ['ok' => $result['valid'], 'message' => $result['valid'] ? 'اعتبارسنجی موفق بود.' : 'اعتبارسنجی ناموفق بود.', 'result' => $result, 'invoice' => $invoice];
        } catch (\Throwable $e) {
            MoadianLog::record('validate', 'خطای اعتبارسنجی صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /* ==================== ارسال ==================== */

    /**
     * ارسال صورتحساب به سامانه — فقط از وضعیت‌های مجاز.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendInvoice(MoadianInvoice $invoice): array
    {
        try {
            if (! in_array($invoice->status, MoadianInvoice::SENDABLE, true)) {
                return ['ok' => false, 'message' => 'این صورتحساب در وضعیت «'.$invoice->statusLabel().'» قابل ارسال نیست.'];
            }

            // ⚠️ گارد محیط — صورتحساب سندباکس هرگز به سامانهٔ عملیاتی نمی‌رود و برعکس
            if ($invoice->environment !== MoadianSetting::environment()) {
                return ['ok' => false, 'message' => 'محیط صورتحساب («'.($invoice->environment === 'live' ? 'عملیاتی' : 'سندباکس').'») با محیط فعال تنظیمات («'.(MoadianSetting::environment() === 'live' ? 'عملیاتی' : 'سندباکس').'») نمی‌خواند — ابتدا محیط ارسال را در تنظیمات عوض کنید.'];
            }

            if ($invoice->attempts >= max(1, (int) MoadianSetting::get('max_send_attempts', '5'))) {
                return ['ok' => false, 'message' => 'سقف تلاش ارسال ('.MoadianSetting::get('max_send_attempts').') پر شده است.'];
            }

            $this->assertConfigured();

            // اعتبارسنجی + تولید taxid (اگر هنوز ندارد)
            $validation = $this->validateInvoice($invoice);
            if (! $validation['ok']) {
                return ['ok' => false, 'message' => 'اعتبارسنجی ناموفق: '.implode(' | ', array_slice($validation['result']['errors'] ?? [], 0, 3))];
            }

            $invoice->status = MoadianInvoice::STATUS_SENDING;
            $invoice->attempts += 1;
            $invoice->save();

            $payload = $invoice->meta['payload'] ?? null;
            if ($payload === null) {
                throw new \RuntimeException('payload اعتبارسنجی‌شده یافت نشد — دوباره اعتبارسنجی کنید.');
            }

            $packet = $this->client->buildInvoicePacket(
                $payload['header'],
                $payload['body'],
                $payload['payments'] ?? []
            );

            $response = $this->client->sendInvoice([$packet]);

            // استخراج uid/reference از پاسخ — ساختارهای مختلف سامانه پوشش داده می‌شود
            [$uid, $reference] = $this->extractUidAndReference($response, $packet);

            $invoice->status = MoadianInvoice::STATUS_PENDING;
            $invoice->uid = $uid ?: ($invoice->uid ?: $packet['header']['requestTraceId']);
            $invoice->reference_number = $reference;
            $invoice->sent_at = now();
            $invoice->error_code = null;
            $invoice->error_message = null;
            $invoice->meta = array_merge((array) $invoice->meta, [
                'sent_packet_trace' => $packet['header']['requestTraceId'],
                'send_response' => $this->trimResponse($response),
            ]);
            $invoice->save();

            MoadianLog::record(
                'send',
                'صورتحساب #'.$invoice->id.' به سامانه تحویل شد — uid: '.($invoice->uid ?? '-'),
                'success',
                $invoice->id,
                $invoice->order_id
            );

            // استعلام نخست بلافاصله بعد از ۳ ثانیه ممکن نیست در کرون —
            // نخستین استعلام با کرون poll انجام می‌شود (poll_after_minutes).

            return ['ok' => true, 'message' => 'صورتحساب به سامانه مودیان تحویل شد — منتظر نتیجهٔ استعلام.'];
        } catch (MoadianTransportException $e) {
            // ⚠️ وضعیت معلوم نیست — ممکن است ثبت شده باشد؛ pending نه failed
            $invoice->status = MoadianInvoice::STATUS_PENDING;
            $invoice->uid = $invoice->uid ?: ('net-'.bin2hex(random_bytes(8)));
            $invoice->error_message = 'خطای شبکه پس از ارسال: '.$e->getMessage().' — نتیجه با استعلام تعیین می‌شود.';
            $invoice->save();

            MoadianLog::record('send', 'خطای ترنسپورت در ارسال صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'warn', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => 'خطای شبکه — صورتحساب به حالت استعلام رفت.'];
        } catch (MoadianRejectionException $e) {
            $invoice->status = MoadianInvoice::STATUS_FAILED;
            $invoice->error_code = $this->extractErrorCode($e);
            $invoice->error_message = mb_substr($e->getMessage(), 0, 900);
            $invoice->meta = array_merge((array) $invoice->meta, ['reject_response' => $this->trimResponse($e->response())]);
            $invoice->save();

            MoadianLog::record('send', 'سامانه مودیان صورتحساب #'.$invoice->id.' را رد کرد: '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => 'سامانه مودیان درخواست را رد کرد: '.$e->getMessage()];
        } catch (\Throwable $e) {
            $invoice->status = MoadianInvoice::STATUS_FAILED;
            $invoice->error_message = mb_substr($e->getMessage(), 0, 900);
            $invoice->save();

            MoadianLog::record('send', 'خطای ارسال صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /* ==================== استعلام ==================== */

    /**
     * استعلام وضعیت یک صورتحساب و به‌روزرسانی status.
     *
     * @return array{ok: bool, message: string, status?: string}
     */
    public function inquireInvoice(MoadianInvoice $invoice): array
    {
        try {
            if ($invoice->status !== MoadianInvoice::STATUS_PENDING && $invoice->status !== MoadianInvoice::STATUS_SENDING) {
                return ['ok' => false, 'message' => 'فقط صورتحساب در انتظارِ نتیجه قابل استعلام است.'];
            }

            $this->assertConfigured();

            $range = MoadianClient::todayRange();
            $sentAt = $invoice->sent_at;

            if ($sentAt !== null && !$sentAt->isToday()) {
                $tz = new \DateTimeZone('Asia/Tehran');
                $range = [
                    'start' => $sentAt->copy()->startOfDay()->format('Y-m-d').'T00:00:00.000000000+03:30',
                    'end' => $sentAt->copy()->endOfDay()->format('Y-m-d').'T23:59:59.999999999+03:30',
                ];
            }

            $response = $invoice->uid !== null
                ? $this->client->inquiryByUid([$invoice->uid], $range['start'], $range['end'])
                : $this->client->inquiryByReference([$invoice->reference_number], $range['start'], $range['end']);

            [$status, $detail, $errorCode] = $this->parseInquiry($response);

            if ($status === 'SUCCESS') {
                $invoice->status = MoadianInvoice::STATUS_SUCCESS;
                $invoice->accepted_at = now();
                $invoice->error_code = null;
                $invoice->error_message = null;
                $invoice->save();

                MoadianLog::record('inquiry', 'صورتحساب #'.$invoice->id.' در سامانه مودیان ثبت موفق شد.', 'success', $invoice->id, $invoice->order_id);

                // پل حسابداری — فقط صورتحساب عملیاتی (سندباکس تستی‌اند)
                if ($invoice->environment === 'live') {
                    AccountingBridgeService::onInvoiceAccepted($invoice);
                }

                // قطعیت‌سازی ابطال — ابطالی (ins=3) ثبت موفق شد ⇒ اصلی «ابطال‌شده»
                if ($invoice->ins === '3' && filled($invoice->irtaxid)) {
                    $original = MoadianInvoice::query()
                        ->where('taxid', $invoice->irtaxid)
                        ->where('environment', $invoice->environment)
                        ->first();

                    if ($original !== null && $original->status !== MoadianInvoice::STATUS_CANCELLED) {
                        $original->status = MoadianInvoice::STATUS_CANCELLED;
                        $original->cancelled_at = now();
                        $original->save();

                        MoadianLog::record('cancel', 'ابطال صورتحساب #'.$original->id.' قطعی شد (صورتحساب ابطالی #'.$invoice->id.' در سامانه ثبت موفق شد).', 'success', $original->id, $original->order_id);

                        if ($original->environment === 'live') {
                            AccountingBridgeService::onInvoiceCancelled($original);
                        }
                    }
                }
            } elseif ($status === 'FAILED') {
                $invoice->status = MoadianInvoice::STATUS_FAILED;
                $invoice->error_code = $errorCode;
                $invoice->error_message = mb_substr($detail !== '' ? $detail : 'سامانه مودیان صورتحساب را رد کرد.', 0, 900);
                $invoice->save();

                MoadianLog::record('inquiry', 'سامانه مودیان صورتحساب #'.$invoice->id.' را رد کرد: '.$detail, 'error', $invoice->id, $invoice->order_id, ['error_code' => $errorCode]);
            } elseif ($status === 'NOT_FOUND') {
                // هنوز ثبت نشده — اگر مهلت تلاش استعلام گذاشته failed قطعی
                if ($invoice->sent_at !== null && $invoice->sent_at->diffInMinutes(now()) > 60 * 24) {
                    $invoice->status = MoadianInvoice::STATUS_FAILED;
                    $invoice->error_message = 'پس از ۲۴ ساعت هیچ ثبت‌ای در سامانه یافت نشد (NOT_FOUND).';
                    $invoice->save();

                    MoadianLog::record('inquiry', 'صورتحساب #'.$invoice->id.' در سامانه یافت نشد — failed قطعی.', 'error', $invoice->id, $invoice->order_id);
                }
            } elseif ($status === 'TIMEOUT') {
                // TIMEOUT معنای رسمی: حافظهٔ مالیاتی ثبت‌شده نیست
                $invoice->status = MoadianInvoice::STATUS_FAILED;
                $invoice->error_code = 'TIMEOUT';
                $invoice->error_message = 'حافظهٔ مالیاتی در سامانه ثبت‌شده نیست (TIMEOUT) — ثبت‌نام کارپوشه را بررسی کنید.';
                $invoice->save();

                MoadianLog::record('inquiry', 'استعلام صورتحساب #'.$invoice->id.' وضعیت TIMEOUT داد — حافظهٔ مالیاتی ثبت‌نشده.', 'error', $invoice->id, $invoice->order_id);
            }
            // IN_PROGRESS یا نامعلوم — بدون تغییر؛ استعلام بعدی

            return ['ok' => true, 'message' => 'وضعیت: '.($status ?? 'نامعلوم'), 'status' => $status];
        } catch (MoadianRejectionException|MoadianTransportException $e) {
            MoadianLog::record('inquiry', 'خطای استعلام صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'warn', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (\Throwable $e) {
            MoadianLog::record('inquiry', 'خطای استعلام صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /* ==================== ابطال ==================== */

    /**
     * صدور صورتحساب ابطالی (ins=3) برای صورتحساب ثبت‌شده — «حذف» در مودیان وجود ندارد.
     *
     * چرخهٔ ابطال: رکورد ابطالی ساخته می‌شود → ارسال → استعلام؛ فقط وقتی ابطالی
     * در سامانه SUCCESS شد، صورتحساب اصلی «ابطال‌شده» علامت می‌خورد (قطعیت‌سازی).
     *
     * @return array{ok: bool, message: string}
     */
    public function cancelInvoice(MoadianInvoice $invoice): array
    {
        try {
            if (! $invoice->canCancel()) {
                return ['ok' => false, 'message' => 'فقط صورتحساب اصلیِ ثبت‌موفق قابل ابطال است.'];
            }

            // گارد ابطال تکراری — اگر ابطالیِ در جریان/موفق برای همین صورتحساب هست
            $existingCancel = MoadianInvoice::query()
                ->where('ins', '3')
                ->where('irtaxid', $invoice->taxid)
                ->where('environment', $invoice->environment)
                ->whereNotIn('status', [MoadianInvoice::STATUS_FAILED])
                ->first();

            if ($existingCancel !== null) {
                return ['ok' => false, 'message' => 'درخواست ابطال این صورتحساب قبلاً ثبت شده است (صورتحساب ابطالی #'.$existingCancel->id.' — وضعیت: '.$existingCancel->statusLabel().').'];
            }

            $this->assertConfigured();

            $cancelInvoice = new MoadianInvoice([
                'order_id' => $invoice->order_id,
                'environment' => $invoice->environment,
                'inty' => $invoice->inty,     // فقط برای نمایش — در payload ابطالی ارسال نمی‌شود
                'ins' => '3',
                'inp' => $invoice->inp,       // فقط برای نمایش
                'irtaxid' => $invoice->taxid,
                'tprdis' => 0,
                'tdis' => 0,
                'tadis' => 0,
                'tvam' => 0,
                'todam' => 0,
                'tbill' => 0,
                'status' => MoadianInvoice::STATUS_DRAFT,
                'meta' => [
                    'origin' => 'cancel-of-'.$invoice->id,
                    'notes' => ['صورتحساب ابطالی برای صورتحساب #'.$invoice->id.' — ابطال فقط با ins=3 ممکن است (حذف ندارد).'],
                    'payments' => [],
                ],
            ]);
            $cancelInvoice->save();

            $sent = $this->sendInvoice($cancelInvoice);

            if ($sent['ok']) {
                MoadianLog::record(
                    'cancel',
                    'صورتحساب ابطالی #'.$cancelInvoice->id.' برای صورتحساب #'.$invoice->id.' ارسال شد — پس از استعلام موفق، اصلی «ابطال‌شده» می‌شود.',
                    'info',
                    $invoice->id,
                    $invoice->order_id
                );
            }

            return $sent;
        } catch (\Throwable $e) {
            MoadianLog::record('cancel', 'خطای ابطال صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /* ==================== برگشت از فروش و اصلاحیه (فاز ۲) ==================== */

    /**
     * پیش‌نویس برگشت از فروش (ins=4) برای صورتحساب ثبت‌موفق.
     *
     * مبلغ‌ها طبق دستورالعمل «مثبت»‌اند — اثر منفی مالی از خود موضوع برگشت (ins=4)
     * اعمال می‌شود؛ irtaxid = taxid صورتحساب مرجع.
     *
     * @param  MoadianInvoice  $original  صورتحساب مرجع (ثبت‌موفق)
     * @param  array<int, array{item_id: int, am: float|int}>|null  $rowPlan
     *   null = برگشت کامل همهٔ ردیف‌ها؛ آرایه = برگشت جزئی به تعداد داده‌شده
     *   (تخفیف به‌تناسب تعداد، قطع نه گرد).
     * @return array{ok: bool, message: string, invoice?: MoadianInvoice}
     */
    public function createReturnForInvoice(MoadianInvoice $original, ?array $rowPlan = null): array
    {
        try {
            if (! $original->canReturn()) {
                return ['ok' => false, 'message' => 'فقط صورتحساب اصلیِ ثبت‌موفق قابل برگشت است.'];
            }

            $original->loadMissing('items');

            if ($original->items->isEmpty()) {
                return ['ok' => false, 'message' => 'صورتحساب مرجع ردیفی ندارد.'];
            }

            $this->assertConfigured();

            $plan = [];

            if ($rowPlan === null) {
                foreach ($original->items as $item) {
                    $plan[] = ['item' => $item, 'am' => (float) $item->am];
                }
            } else {
                $byId = $original->items->keyBy('id');

                foreach ($rowPlan as $row) {
                    $item = $byId->get((int) ($row['item_id'] ?? 0));

                    if ($item === null) {
                        return ['ok' => false, 'message' => 'ردیف مرجع یافت نشد (#'.($row['item_id'] ?? '-').').'];
                    }

                    $am = (float) ($row['am'] ?? 0);

                    if ($am <= 0) {
                        return ['ok' => false, 'message' => 'تعداد برگشت ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» باید مثبت باشد.'];
                    }

                    if ($am > (float) $item->am + 1e-6) {
                        return ['ok' => false, 'message' => 'تعداد برگشت ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» از مقدار اصلی بیشتر است.'];
                    }

                    $plan[] = ['item' => $item, 'am' => $am];
                }

                if ($plan === []) {
                    return ['ok' => false, 'message' => 'هیچ ردیفی برای برگشت انتخاب نشده است.'];
                }
            }

            $body = [];
            $tprdis = 0;
            $tdis = 0;
            $tadis = 0;
            $tvam = 0;
            $tbill = 0;
            $notes = [];

            foreach ($plan as $entry) {
                $item = $entry['item'];
                $am = (float) $entry['am'];
                $originalAm = (float) $item->am;

                // تخفیف تناسبی — قطع (نه گرد) به‌تناسب تعداد برگشتی
                $dis = $originalAm > 0 ? InvoiceMapper::trunc(((int) $item->dis) * $am / $originalAm) : 0;

                $prdis = InvoiceMapper::trunc($am * (float) $item->fee);
                $adis = $prdis - $dis;
                $vam = InvoiceMapper::trunc($adis * (float) $item->vra / 100);
                $tsstam = $adis + $vam;

                if ($adis < 0 || $tsstam < 0) {
                    return ['ok' => false, 'message' => 'مبلغ برگشت ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» منفی شد — تعداد یا تخفیف را کمتر کنید.'];
                }

                $body[] = [
                    'sstid' => $item->sstid,
                    'sstt' => $item->sstt,
                    'am' => $am,
                    'mu' => $item->mu,
                    'fee' => (float) $item->fee,
                    'prdis' => $prdis,
                    'dis' => $dis,
                    'adis' => $adis,
                    'vra' => (float) $item->vra,
                    'vam' => $vam,
                    'tsstam' => $tsstam,
                    'product_id' => $item->product_id,
                    'item_type' => $item->item_type,
                ];

                $tprdis += $prdis;
                $tdis += $dis;
                $tadis += $adis;
                $tvam += $vam;
                $tbill += $tsstam;

                if ($am < $originalAm) {
                    $notes[] = 'برگشت جزئی ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» — '.$am.' از '.$originalAm.'.';
                }
            }

            $returnInvoice = new MoadianInvoice([
                'order_id' => $original->order_id,
                'environment' => $original->environment,
                'inty' => $original->inty,      // نمایشی — در payload برگشت ارسال نمی‌شود
                'ins' => '4',
                'inp' => $original->inp,        // نمایشی
                'irtaxid' => $original->taxid,
                'tprdis' => $tprdis,
                'tdis' => $tdis,
                'tadis' => $tadis,
                'tvam' => $tvam,
                'todam' => 0,
                'tbill' => $tbill,
                'status' => MoadianInvoice::STATUS_DRAFT,
                'meta' => [
                    'origin' => 'return-of-'.$original->id,
                    'notes' => array_merge($notes, ['صورتحساب برگشت از فروش برای صورتحساب #'.$original->id.' — مبلغ‌ها مثبت‌اند؛ اثر مالی از موضوع برگشت (ins=4) اعمال می‌شود.']),
                    'payments' => [],
                ],
            ]);
            $returnInvoice->save();

            $this->persistItems($returnInvoice, $body);

            MoadianLog::record('draft', 'پیش‌نویس برگشت از فروش (#'.$returnInvoice->id.') برای صورتحساب #'.$original->id.' ساخته شد — مجموع '.number_format($tbill).' ریال.', 'info', $returnInvoice->id, $original->order_id);

            return ['ok' => true, 'message' => 'پیش‌نویس برگشت از فروش ساخته شد — اعتبارسنجی و ارسال کنید.', 'invoice' => $returnInvoice];
        } catch (\Throwable $e) {
            MoadianLog::record('draft', 'ساخت برگشت از فروش برای صورتحساب #'.$original->id.' ناموفق: '.$e->getMessage(), 'error', null, $original->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * پیش‌نویس اصلاحیه (ins=2) — نسخهٔ قابل ویرایشِ ردیف‌های صورتحساب ثبت‌موفق.
     *
     * اصلاحیه در سامانه مودیان «جایگزینِ» محتوای مرجع است: ادمین ردیف‌ها را ویرایش
     * می‌کند (تعداد/مبلغ واحد/تخفیف/نرخ) و سامانه اختلاف را با مرجع اعمال می‌کند.
     * ویرایش ردیف‌ها با updateCorrectionItems انجام می‌شود.
     *
     * @return array{ok: bool, message: string, invoice?: MoadianInvoice}
     */
    public function createCorrectionForInvoice(MoadianInvoice $original): array
    {
        try {
            if (! $original->canCorrect()) {
                return ['ok' => false, 'message' => 'فقط صورتحساب اصلیِ ثبت‌موفق قابل اصلاح است.'];
            }

            $original->loadMissing('items');

            if ($original->items->isEmpty()) {
                return ['ok' => false, 'message' => 'صورتحساب مرجع ردیفی ندارد.'];
            }

            $this->assertConfigured();

            $correction = new MoadianInvoice([
                'order_id' => $original->order_id,
                'environment' => $original->environment,
                'inty' => $original->inty,      // نمایشی — در payload اصلاحیه ارسال نمی‌شود
                'ins' => '2',
                'inp' => $original->inp,        // نمایشی
                'irtaxid' => $original->taxid,
                'tprdis' => (int) $original->tprdis,
                'tdis' => (int) $original->tdis,
                'tadis' => (int) $original->tadis,
                'tvam' => (int) $original->tvam,
                'todam' => 0,
                'tbill' => (int) $original->tbill,
                'status' => MoadianInvoice::STATUS_DRAFT,
                'meta' => [
                    'origin' => 'correction-of-'.$original->id,
                    'notes' => ['پیش‌نویس اصلاحیه برای صورتحساب #'.$original->id.' — ردیف‌ها را ویرایش و سپس اعتبارسنجی/ارسال کنید.'],
                    'payments' => [],
                ],
            ]);
            $correction->save();

            $body = [];

            foreach ($original->items as $item) {
                $body[] = [
                    'sstid' => $item->sstid,
                    'sstt' => $item->sstt,
                    'am' => (float) $item->am,
                    'mu' => $item->mu,
                    'fee' => (float) $item->fee,
                    'prdis' => (int) $item->prdis,
                    'dis' => (int) $item->dis,
                    'adis' => (int) $item->adis,
                    'vra' => (float) $item->vra,
                    'vam' => (int) $item->vam,
                    'tsstam' => (int) $item->tsstam,
                    'product_id' => $item->product_id,
                    'item_type' => $item->item_type,
                ];
            }

            $this->persistItems($correction, $body);

            MoadianLog::record('draft', 'پیش‌نویس اصلاحیه (#'.$correction->id.') برای صورتحساب #'.$original->id.' ساخته شد — ردیف‌ها قابل ویرایش‌اند.', 'info', $correction->id, $original->order_id);

            return ['ok' => true, 'message' => 'پیش‌نویس اصلاحیه ساخته شد — ردیف‌ها را ویرایش کنید.', 'invoice' => $correction];
        } catch (\Throwable $e) {
            MoadianLog::record('draft', 'ساخت اصلاحیه برای صورتحساب #'.$original->id.' ناموفق: '.$e->getMessage(), 'error', null, $original->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * ویرایش ردیف‌های اصلاحیه — بازمحاسبهٔ کامل زنجیرهٔ حسابی رسمی (R4–R9).
     *
     * ورودی برای هر ردیف: am (تعداد)، fee (مبلغ واحد)، dis (تخفیف ردیف)، vra (نرخ ٪).
     * زنجیره: prdis = trunc(am×fee) · adis = prdis−dis · vam = trunc(adis×vra/100)
     * · tsstam = adis+vam — و جمع سرصورتحساب از ردیف‌ها بازمحاسبه می‌شود.
     *
     * @param  array<int, array{id?: int, item_id?: int, am: float|string, fee: float|string, dis?: float|string|null, vra?: float|string|null}>  $items
     * @return array{ok: bool, message: string}
     */
    public function updateCorrectionItems(MoadianInvoice $invoice, array $items): array
    {
        try {
            if ($invoice->ins !== '2' || ! in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true)) {
                return ['ok' => false, 'message' => 'ویرایش ردیف‌ها فقط برای اصلاحیهٔ پیش‌نویس/رد‌شده ممکن است.'];
            }

            $invoice->loadMissing('items');
            $byId = $invoice->items->keyBy('id');

            if ($items === []) {
                return ['ok' => false, 'message' => 'هیچ ردیفی برای ویرایش ارسال نشده است.'];
            }

            $changed = 0;

            foreach ($items as $row) {
                $itemId = (int) ($row['item_id'] ?? ($row['id'] ?? 0));
                $item = $byId->get($itemId);

                if ($item === null) {
                    return ['ok' => false, 'message' => 'ردیف یافت نشد (#'.$itemId.') — صفحه را بازخوانی کنید.'];
                }

                // ⚠️ نرمال‌سازی ورودی کاربر — ارقام فارسی/عربی و جداکننده‌های فارسی
                // (تبدیل مستقیم (float) روی '۱۰۰٬۰۰۰' صفر می‌دهد و مبلغ را بی‌صدا صفر می‌کند!)
                $normalize = fn ($value) => JalaliDate::latin(
                    str_replace([',', '،', '٬', ' ', '‌'], '', trim((string) $value))
                );

                $am = (float) ($normalize($row['am'] ?? 0) ?: 0);
                $fee = (float) ($normalize($row['fee'] ?? 0) ?: 0);
                $dis = (float) ($normalize($row['dis'] ?? 0) ?: 0);
                $vraRaw = $normalize($row['vra'] ?? '');
                $vra = $vraRaw !== '' ? (float) $vraRaw : (float) $item->vra;

                if ($am <= 0) {
                    return ['ok' => false, 'message' => 'تعداد ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» باید مثبت باشد.'];
                }

                if ($fee < 0 || $dis < 0) {
                    return ['ok' => false, 'message' => 'مبلغ واحد یا تخفیف ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» نمی‌تواند منفی باشد.'];
                }

                if ($vra < 0 || $vra > 100) {
                    return ['ok' => false, 'message' => 'نرخ مالیات ردیف «'.mb_substr((string) $item->sstt, 0, 40).'» باید بین ۰ تا ۱۰۰ باشد.'];
                }

                $prdis = InvoiceMapper::trunc($am * $fee);
                $disInt = min((int) floor($dis), $prdis);
                $adis = $prdis - $disInt;
                $vam = InvoiceMapper::trunc($adis * $vra / 100);
                $tsstam = $adis + $vam;

                $item->am = InvoiceMapper::floor8($am);
                $item->fee = InvoiceMapper::floor8($fee);
                $item->prdis = $prdis;
                $item->dis = $disInt;
                $item->adis = $adis;
                $item->vra = $vra;
                $item->vam = $vam;
                $item->tsstam = $tsstam;
                $item->save();

                $changed++;
            }

            // بازمحاسبهٔ جمع سرصورتحساب از ردیف‌ها (R10)
            $invoice->tprdis = (int) $invoice->items()->sum('prdis');
            $invoice->tdis = (int) $invoice->items()->sum('dis');
            $invoice->tadis = (int) $invoice->items()->sum('adis');
            $invoice->tvam = (int) $invoice->items()->sum('vam');
            $invoice->todam = 0;
            $invoice->tbill = (int) $invoice->items()->sum('tsstam');

            // payload قبلی باطل — اعتبارسنجی بعدی از نو می‌سازد
            $meta = (array) $invoice->meta;
            unset($meta['payload'], $meta['validation']);
            $invoice->meta = $meta;
            $invoice->save();

            MoadianLog::record('validate', $changed.' ردیف اصلاحیه #'.$invoice->id.' ویرایش و بازمحاسبه شد — مجموع جدید '.number_format($invoice->tbill).' ریال.', 'info', $invoice->id, $invoice->order_id);

            return ['ok' => true, 'message' => $changed.' ردیف ویرایش و بازمحاسبه شد.'];
        } catch (\Throwable $e) {
            MoadianLog::record('validate', 'ویرایش اصلاحیه #'.$invoice->id.' ناموفق: '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** ذخیرهٔ بدنهٔ آمادهٔ ردیف‌ها برای یک پیش‌نویس — ابزار مشترک برگشت/اصلاحیه */
    protected function persistItems(MoadianInvoice $invoice, array $body): void
    {
        foreach ($body as $line) {
            MoadianInvoiceItem::query()->create([
                'moadian_yar_plus_invoice_id' => $invoice->id,
                'sstid' => (string) $line['sstid'],
                'sstt' => (string) $line['sstt'],
                'am' => (float) $line['am'],
                'mu' => $line['mu'],
                'fee' => (float) $line['fee'],
                'prdis' => (int) $line['prdis'],
                'dis' => (int) $line['dis'],
                'adis' => (int) $line['adis'],
                'vra' => (float) $line['vra'],
                'vam' => (int) $line['vam'],
                'tsstam' => (int) $line['tsstam'],
                'product_id' => $line['product_id'],
                'item_type' => (string) $line['item_type'],
            ]);
        }
    }

    /* ==================== درونی ==================== */

    /**
     * ساخت payload کامل از رکورد — با تولید یک‌بارهٔ taxid/inno و تاریخ‌ها.
     *
     * الگوی فیلدها بر اساس موضوع (جدول ۱ دستورالعمل + رفتار تأییدشدهٔ سندباکس):
     *   • ins=1 (اصلی): هدر کامل — inty/inp/مبالغ/خریدار/setm
     *   • ins=3 (ابطالی): هدر مینیمال — فقط taxid/indatim/inno/irtaxid/ins/tins؛
     *     بدون inty/inp (هشدار ۱۴۰۰۴/۱۴۰۰۷ سامانه) و بدون مبالغ (از مرجع گرفته
     *     می‌شود؛ مبالغ صفر خطای ۰۱۰۲۲۰۵ می‌دهد)
     *
     * @return array{header: array<string, mixed>, body: array<int, array<string, mixed>>, payments: array<int, array<string, mixed>>}
     */
    protected function buildPayload(MoadianInvoice $invoice): array
    {
        $meta = (array) $invoice->meta;

        $issuedAt = $invoice->created_at ?? now();
        $indatim = $issuedAt->getTimestamp() * 1000;

        // taxid یک‌بار برای همیشه (0300101: تکراری رد می‌شود)
        if ($invoice->taxid === null || $invoice->taxid === '') {
            $invoice->taxid = \Modules\MoadianYarPlus\Services\Crypto\TaxIdService::generate(
                $issuedAt,
                (int) $invoice->id,
                (string) MoadianSetting::get('fiscal_memory_id')
            );
            $invoice->inno = \Modules\MoadianYarPlus\Services\Crypto\TaxIdService::invoiceNumber((int) $invoice->id);
            $invoice->save();
        }

        $isCancellation = $invoice->ins === '3';
        $isReferring = $invoice->ins === '2' || $invoice->ins === '4';

        if ($isCancellation) {
            // ─── ابطالی — هدر مینیمال، بدنه/پرداخت خالی ───
            $header = [
                'taxid' => $invoice->taxid,
                'indatim' => $indatim,
                'inno' => $invoice->inno,
                'irtaxid' => $invoice->irtaxid,
                'ins' => 3,
                'tins' => (string) MoadianSetting::get('seller_tins', ''),
            ];

            return ['header' => $header, 'body' => [], 'payments' => []];
        }

        if ($isReferring) {
            // ─── اصلاحیه (ins=2) / برگشت از فروش (ins=4) ───
            // فیلدهای هویتی مینیمال + مبالغ (مبلغ‌های خود صورتحساب)؛ بدون
            // inty/inp/setm (هشدار ۱۴۰۰۴/۱۴۰۰۷) و بدون فیلدهای خریدار (§7-8)
            $header = [
                'taxid' => $invoice->taxid,
                'indatim' => $indatim,
                'inno' => $invoice->inno,
                'irtaxid' => $invoice->irtaxid,
                'ins' => (int) $invoice->ins,
                'tins' => (string) MoadianSetting::get('seller_tins', ''),
                'tprdis' => (int) $invoice->tprdis,
                'tdis' => (int) $invoice->tdis,
                'tadis' => (int) $invoice->tadis,
                'tvam' => (int) $invoice->tvam,
                'todam' => (int) $invoice->todam,
                'tbill' => (int) $invoice->tbill,
            ];

            $body = $invoice->items->map(function (MoadianInvoiceItem $item) {
                return [
                    'sstid' => $item->sstid,
                    'sstt' => $item->sstt,
                    'am' => (float) $item->am,
                    'mu' => $item->mu !== null ? (int) $item->mu : null,
                    'fee' => (float) $item->fee,
                    'prdis' => (int) $item->prdis,
                    'dis' => (int) $item->dis,
                    'adis' => (int) $item->adis,
                    'vra' => (float) $item->vra,
                    'vam' => (int) $item->vam,
                    'tsstam' => (int) $item->tsstam,
                ];
            })->values()->all();

            return ['header' => $header, 'body' => $body, 'payments' => []];
        }

        // ─── صورتحساب اصلی (ins=1) ───
        $header = [
            'taxid' => $invoice->taxid,
            'indatim' => $indatim,
            'indati2m' => $indatim, // فقط برای inty=۳ مجاز است — پایین حذف می‌شود
            'inty' => (int) $invoice->inty,
            'inno' => $invoice->inno,
            'irtaxid' => $invoice->irtaxid,
            'inp' => (int) $invoice->inp,
            'ins' => (int) $invoice->ins,
            'tins' => (string) MoadianSetting::get('seller_tins', ''),
            'tprdis' => (int) $invoice->tprdis,
            'tdis' => (int) $invoice->tdis,
            'tadis' => (int) $invoice->tadis,
            'tvam' => (int) $invoice->tvam,
            'todam' => (int) $invoice->todam,
            'tbill' => (int) $invoice->tbill,
        ];

        // indati2m «تاریخ قطعیت» فقط برای صورتحساب‌های موضوع مادهٔ ۹/۱۲ (inty=۳)
        // اجباری است؛ برای بقیه ارسال‌ش ⇒ هشدار ۱۴۰۰۳ — حذف می‌شود
        if ((int) $invoice->inty !== 3) {
            unset($header['indati2m']);
        }

        if ((int) $invoice->inty === 1 && $invoice->setm !== null) {
            $header['setm'] = (int) $invoice->setm;
        }

        $header['tob'] = $invoice->tob !== null ? (int) $invoice->tob : null;
        $header['tinb'] = $invoice->tinb;
        $header['bid'] = $invoice->bid;
        $header['bpc'] = $invoice->bpc;

        $body = $invoice->items->map(function (MoadianInvoiceItem $item) {
            return [
                'sstid' => $item->sstid,
                'sstt' => $item->sstt,
                'am' => (float) $item->am,
                'mu' => $item->mu !== null ? (int) $item->mu : null,
                'fee' => (float) $item->fee,
                'prdis' => (int) $item->prdis,
                'dis' => (int) $item->dis,
                'adis' => (int) $item->adis,
                'vra' => (float) $item->vra,
                'vam' => (int) $item->vam,
                'tsstam' => (int) $item->tsstam,
            ];
        })->values()->all();

        $payments = $invoice->ins === '1' ? (array) ($meta['payments'] ?? []) : [];

        return ['header' => $header, 'body' => $body, 'payments' => $payments];
    }

    /** گارد پیکربندی — پیام فارسی دقیق پیش از هر تماس شبکه */
    protected function assertConfigured(): void
    {
        if (trim((string) MoadianSetting::get('fiscal_memory_id')) === '') {
            throw new MoadianConfigurationException('شناسه یکتای حافظه مالیاتی تنظیم نشده — از تنظیمات پکیج وارد کنید.');
        }

        if (trim((string) MoadianSetting::get('seller_tins')) === '') {
            throw new MoadianConfigurationException('کد اقتصادی فروشنده (tins) تنظیم نشده است.');
        }

        if ((string) MoadianSetting::get('private_key') === '') {
            throw new MoadianConfigurationException('کلید خصوصی تنظیم نشده است.');
        }

        if ((string) MoadianSetting::get('certificate') === '') {
            throw new MoadianConfigurationException('گواهی امضای دیجیتال تنظیم نشده است.');
        }
    }

    /**
     * استخراج uid/reference از پاسخ ارسال — پوشش ساختارهای مختلف سامانه.
     *
     * @return array{0: ?string, 1: ?string}
     */
    protected function extractUidAndReference(array $response, array $packet): array
    {
        $uid = null;
        $reference = null;

        $result = $response['result'] ?? $response;
        $data = $result['data'] ?? null;

        if (is_array($data)) {
            $first = $data[0] ?? $data;

            if (is_array($first)) {
                $uid = $first['uid'] ?? ($first['requestTraceId'] ?? null);
                $reference = $first['referenceNumber'] ?? ($first['reference'] ?? null);
            } elseif (is_string($first) && $first !== '') {
                $uid = $first;
            }
        }

        if ($uid === null || $uid === '') {
            $uid = $packet['header']['requestTraceId'];
        }

        return [is_string($uid) ? $uid : null, is_string($reference) && $reference !== '' ? $reference : null];
    }

    /**
     * تفسیر پاسخ استعلام — SUCCESS | FAILED | IN_PROGRESS | NOT_FOUND | TIMEOUT | نامعلوم
     *
     * @return array{0: ?string, 1: string, 2: ?string}
     */
    protected function parseInquiry(array $response): array
    {
        $result = $response['result'] ?? $response;
        $data = $result['data'] ?? null;

        $items = [];
        if (is_array($data)) {
            $items = isset($data[0]) && is_array($data[0]) ? $data : [$data];
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $status = strtoupper((string) ($item['status'] ?? ($item['invoiceStatus'] ?? '')));

            if ($status !== '') {
                $detail = (string) ($item['errorMessage'] ?? ($item['message'] ?? ''));

                if (is_array($item['errors'] ?? null) && $item['errors'] !== []) {
                    $firstError = $item['errors'][0];
                    $detail .= ' '.(is_array($firstError)
                        ? (string) ($firstError['message'] ?? json_encode($firstError, JSON_UNESCAPED_UNICODE))
                        : (string) $firstError);
                }

                $errorCode = null;
                if (preg_match('/0[0-9]{6}/u', $detail, $m)) {
                    $errorCode = $m[0];
                }

                return [$status !== '' ? $status : null, trim($detail), $errorCode];
            }
        }

        // TIMEOUT — پاسخ استعلام حاوی فیلد timeout (معنای رسمی: حافظه ثبت‌نشده)
        if (isset($result['timeout']) || isset($response['timeout'])) {
            return ['TIMEOUT', 'حافظهٔ مالیاتی در سامانه ثبت‌شده نیست.', 'TIMEOUT'];
        }

        return ['NOT_FOUND', '', null];
    }

    /** کد خطای سامانه از پیام استثنا */
    protected function extractErrorCode(\Throwable $e): ?string
    {
        if (preg_match('/\b0[0-9]{6}\b/u', $e->getMessage(), $m)) {
            return $m[0];
        }

        return null;
    }

    /** برش پاسخ برای ذخیره در meta — ضد انباشت دیتابیس */
    protected function trimResponse(array $response): array
    {
        $json = json_encode($response, JSON_UNESCAPED_UNICODE);

        return $json !== false && mb_strlen($json) > 4000
            ? ['trimmed' => mb_substr($json, 0, 4000)]
            : $response;
    }
}
