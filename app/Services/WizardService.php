<?php

namespace Modules\MoadianYarPlus\Services;

use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianProductMapping;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Support\JalaliDate;

/**
 * ویزارد صدور گذشته‌نگر (فاز ۴) — صدور گروهی پیش‌نویس صورتحساب برای
 * سفارش‌های پرداخت‌شدهٔ «پیش از نصب پکیج» یا هر سفارش پرداخت‌شدهٔ بدون
 * صورتحساب در محیط فعال.
 *
 * اصول غیرقابل‌گسست:
 *   • تاریخ صدور هر صورتحساب = لحظهٔ ساختن پیش‌نویس (امروز) — ویزارد تاریخ
 *     را جعل نمی‌کند؛ فقط «حجم کار» را گروهی می‌کند. مهلت قانونی ارسال از
 *     همین تاریخ شمرده می‌شود و داشبورد روی آن هشدار می‌دهد.
 *   • idempotent — سفارشی که پیش‌نویس/صورتحساب دارد از فهرست حذف و در صدور
 *     گروهی «موجود» شمرده می‌شود (همان گارد createDraftForOrder).
 *   • هیچ ارسالی خودکار نیست — خروجی ویزارد پیش‌نویس است؛ ارسال با دکمهٔ
 *     ارسال دستی/دسته‌جمعی در صفحهٔ صورتحساب‌ها انجام می‌شود (تصمیم آگاهانهٔ
 *     ادمین، هم‌سو با سیاست auto_send_enabled).
 *   • پیش‌بررسی قاعده‌محور همیشه قطعی است؛ خلاصهٔ AI فقط «مشاوره» است و
 *     هیچ تغییری اعمال نمی‌کند.
 */
class WizardService
{
    /** سقف صدور گروهی در هر اجرا — هم‌تراز سقف ارسال دسته‌جمعی */
    public const BATCH_CAP = 50;

    /** تعداد در هر صفحهٔ فهرست ویزارد */
    public const PAGE_SIZE = 25;

    /**
     * سفارش‌های پرداخت‌شدهٔ بدون صورتحساب در محیط فعال + فیلترها.
     *
     * فیلترها: order_id (شمارهٔ سفارش)، j_from/j_to (تاریخ شمسی صدور سفارش).
     *
     * @param  array<string, mixed>  $filters
     */
    public function eligibleOrders(array $filters = []): LengthAwarePaginator
    {
        $environment = MoadianSetting::environment();

        $query = Order::query()
            ->where('status', 'paid')
            ->whereHas('items')
            // سفارش‌هایی که در محیط فعال صورتحساب دارند از ویزارد بیرون می‌مانند
            // (سندباکس و عملیاتی قاطی نمی‌شوند — الگوی بقیهٔ صفحات پکیج)
            ->whereNotIn('id', MoadianInvoice::query()
                ->where('environment', $environment)
                ->whereNotNull('order_id')
                ->select('order_id'))
            ->with(['items', 'user'])
            ->orderByDesc('id');

        $orderId = (int) ($filters['order_id'] ?? 0);

        if ($orderId > 0) {
            $query->where('id', $orderId);
        }

        $bounds = $this->rangeBounds($filters['j_from'] ?? null, $filters['j_to'] ?? null);

        if ($bounds !== null) {
            $query->whereBetween('created_at', [$bounds['start'], $bounds['end']]);
        }

        return $query->paginate(self::PAGE_SIZE)->appends($filters);
    }

    /**
     * پرچم‌های قاعده‌محور کیفیت داده برای دستهٔ فعلی فهرست — بدون N+1.
     *
     * پرچم‌ها (کلید orderId):
     *   unmapped_count — تعداد کالاهای بدون ماپینگ (با شناسهٔ جایگزین ثبت می‌شود)
     *   buyer_missing  — بدون کد ملی خریدار (برای نوع ۱ اهمیت دارد)
     *   no_tracking    — بدون شمارهٔ پیگیری معتبر (بدون ردیف پرداخت)
     *   refunded       — شامل ردیف بازگشت وجه
     *   zero_payable   — مبلغ قابل صورتحساب صفر/منفی
     *   empty_items    — بدون ردیف قابل صورتحساب
     *
     * @return array<int, array<string, int|bool>>
     */
    public function flagsFor(Collection $orders): array
    {
        $flags = [];

        foreach ($orders as $order) {
            $flags[$order->id] = [
                'unmapped_count' => 0,
                'buyer_missing' => false,
                'no_tracking' => false,
                'refunded' => false,
                'zero_payable' => false,
                'empty_items' => false,
            ];
        }

        if ($flags === []) {
            return $flags;
        }

        // ─── ماپینگ کالا — یک کوئری برای کل صفحه ───
        $productIds = [];

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                if ($item->product_id !== null && (int) $item->product_id > 0) {
                    $productIds[] = (int) $item->product_id;
                }
            }
        }

        $mapped = $productIds === []
            ? collect()
            : MoadianProductMapping::query()
                ->whereIn('product_id', array_unique($productIds))
                ->pluck('product_id')
                ->map(fn ($id) => (int) $id)
                ->flip();

        // ─── پرچم‌های هر سفارش ───
        foreach ($orders as $order) {
            $unmapped = 0;
            $hasLine = false;
            $refunded = false;

            foreach ($order->items as $item) {
                $lineIncl = (int) $item->price * max(0, (int) $item->quantity) - (int) ($item->refunded_amount ?? 0);

                if ($lineIncl > 0 || (int) ($order->shipping_cost ?? 0) > 0) {
                    $hasLine = true;
                }

                if ((int) ($item->refunded_amount ?? 0) > 0) {
                    $refunded = true;
                }

                // فقط ردیف‌های واقعاً صورتحساب‌پذیر شمرده می‌شوند — ردیفِ بازگشتِ کامل
                // پیش از رسیدن به ماپینگ از mapper حذف می‌شود
                if ($item->product_id !== null && (int) $item->product_id > 0 && $lineIncl > 0 && ! $mapped->has((int) $item->product_id)) {
                    $unmapped++;
                }
            }

            $flags[$order->id]['unmapped_count'] = $unmapped;
            $flags[$order->id]['refunded'] = $refunded;
            $flags[$order->id]['empty_items'] = ! $hasLine;
            $flags[$order->id]['zero_payable'] = (int) $order->price <= 0;

            // خریدار — فقط برای صورتحساب نوع اول معنادار است؛ قواعد اعتبارسنجی رسمی
            // برای خریدار حقیقیِ نوع ۱: کد ملی «و» کد پستی هر دو الزامی‌اند
            // (InvoiceValidator — هم‌سو با InvoiceMapper::extractBuyer)
            $buyerMissing = trim((string) ($order->user?->national_code ?? '')) === ''
                || trim((string) ($order->postal_code ?? '')) === '';

            $flags[$order->id]['buyer_missing'] = $buyerMissing
                && (string) MoadianSetting::get('inty_default', '1') === '1';

            // شمارهٔ پیگیری — فقط رقم ≤۱۴ ردیف پرداخت می‌سازد (قاعدهٔ mapper)
            $trackingDigits = preg_replace('/\D+/', '', (string) ($order->tracking_code ?? '')) ?? '';
            $flags[$order->id]['no_tracking'] = $trackingDigits === '' || strlen($trackingDigits) > 14;
        }

        return $flags;
    }

    /**
     * پیش‌بررسی گروهی — جمع‌بندی قاعده‌محور قطعی + مشاورهٔ AI (اختیاری).
     *
     * فقط سفارش‌هایی که «الان» هم واجد شرایط‌اند بررسی می‌شوند (وضعیت
     * پرداخت/بودنِ صورتحساب دوباره سنجیده می‌شود — ضد دادهٔ کهنهٔ فرم).
     *
     * @param  array<int, int>  $orderIds
     * @return array{ok: bool, message?: string, selected: int, orders: array<int, array<string, int|bool>>, metrics: array<string, int|float>, ai: ?string}
     */
    public function precheck(array $orderIds): array
    {
        $orders = $this->freshEligible($orderIds)->get();

        if ($orders->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'هیچ‌کدام از سفارش‌های انتخاب‌شده الان واجد شرایط نیستند (پرداخت‌نشده، دارای صورتحساب، یا بدون ردیف قابل صورتحساب).',
                'selected' => 0,
                'orders' => [],
                'metrics' => [],
                'summary' => [],
                'ai' => null,
            ];
        }

        $flags = $this->flagsFor($orders);

        $metrics = $this->aggregateMetrics($orders, $flags);

        $ai = null;

        if (AiAssistantService::available()) {
            $ai = app(AiAssistantService::class)->analyzeWizardBatch($metrics);
        }

        return [
            'ok' => true,
            'selected' => $orders->count(),
            'orders' => $flags,
            'metrics' => $metrics,
            'summary' => $this->ruleSummary($metrics),
            'ai' => $ai,
        ];
    }

    /**
     * صدور گروهی پیش‌نویس — idempotent با سقف و گزارش کامل.
     *
     * @param  array<int, int>  $orderIds
     * @return array{ok: bool, message: string, created: int, existing: int, failed: int, firstError: string}
     */
    public function bulkCreateDrafts(array $orderIds, int $limit = self::BATCH_CAP): array
    {
        $limit = max(1, min(self::BATCH_CAP, $limit));

        $orders = $this->freshEligible($orderIds)->get();

        if ($orders->isEmpty()) {
            return [
                'ok' => false,
                'message' => 'هیچ سفارش واجد شرایطی برای صدور پیدا نشد.',
                'created' => 0,
                'existing' => 0,
                'failed' => 0,
                'firstError' => '',
            ];
        }

        if ($orders->count() > $limit) {
            $orders = $orders->take($limit)->values();
        }

        $service = app(InvoiceService::class);
        $candidates = $orders->count();
        $created = 0;
        $existing = 0;
        $failed = 0;
        $firstError = '';

        foreach ($orders as $order) {
            // idempotency و لاگ داخل خود سرویس اصلی انجام می‌شود
            $result = $service->createDraftForOrder($order);

            if ($result['ok']) {
                // پیام «از قبل موجود» یعنی پیش‌نویس پیشین این سفارش حفظ شد
                if (mb_strpos((string) ($result['message'] ?? ''), 'از قبل') !== false) {
                    $existing++;
                } else {
                    $created++;

                    // نشانگر منبع برای زنجیرهٔ خودکار (فاز ۵): پیش‌نویس ویزارد با
                    // origin='wizard' هرگز خودکار اعتبارسنجی/ارسال نمی‌شود — اصل
                    // مستند «هیچ ارسالی خودکار نیست» ویزارد حفظ می‌ماند
                    $draft = $result['invoice'] ?? null;

                    if ($draft instanceof MoadianInvoice) {
                        $meta = is_array($draft->meta) ? $draft->meta : [];
                        $meta['origin'] = 'wizard';
                        $draft->meta = $meta;
                        $draft->save();
                    }
                }
            } else {
                $failed++;
                $firstError = $firstError === '' ? mb_substr((string) ($result['message'] ?? ''), 0, 180) : $firstError;
            }
        }

        $summary = 'ویزارد صدور گذشته‌نگر: '.$created.' پیش‌نویس ساخته شد'
            .($existing > 0 ? ' — '.$existing.' از قبل موجود بود' : '')
            .($failed > 0 ? ' — '.$failed.' ناموفق' : '');

        MoadianLog::record('draft', $summary.' ('.$candidates.' واجد شرایط از '.count($orderIds).' انتخاب).', $failed > 0 ? 'warn' : 'success');

        return [
            'ok' => $created > 0 || $existing > 0,
            'message' => $summary,
            'created' => $created,
            'existing' => $existing,
            'failed' => $failed,
            'firstError' => $firstError,
        ];
    }

    /* ==================== درونی ==================== */

    /**
     * کوئری تازهٔ واجد شرایط — فقط پرداخت‌شده + بدون صورتحساب محیط فعال.
     * سفارش‌های «مبلغ صفر/بدون ردیف» هم برمی‌گردند تا پرچم‌ها دیده شوند
     * (صدورشان در createDraftForOrder با پیام واضح ناموفق می‌شود).
     *
     * @param  array<int, int>  $orderIds
     */
    protected function freshEligible(array $orderIds): \Illuminate\Database\Eloquent\Builder
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $orderIds))));

        return Order::query()
            ->whereIn('id', $ids)
            ->where('status', 'paid')
            ->whereNotIn('id', MoadianInvoice::query()
                ->where('environment', MoadianSetting::environment())
                ->whereNotNull('order_id')
                ->select('order_id'))
            ->with(['items', 'user'])
            ->orderByDesc('id');
    }

    /**
     * شاخص‌های تجمیعی برای مشاورهٔ AI — فقط عدد و پرچم، بدون دادهٔ خریدار.
     *
     * @param  Collection<int, Order>  $orders
     * @param  array<int, array<string, int|bool>>  $flags
     * @return array<string, int|float>
     */
    protected function aggregateMetrics(Collection $orders, array $flags): array
    {
        $metrics = [
            'selected' => $orders->count(),
            'buyerMissing' => 0,
            'unmapped' => 0,
            'unmappedProducts' => 0,
            'refunded' => 0,
            'noTracking' => 0,
            'zeroPayable' => 0,
            'emptyItems' => 0,
            'intyDefault' => (string) MoadianSetting::get('inty_default', '1') === '1' ? 1 : 2,
            'oldestDays' => 0,
        ];

        foreach ($orders as $order) {
            $flag = $flags[$order->id] ?? [];

            if (! empty($flag['buyer_missing'])) {
                $metrics['buyerMissing']++;
            }

            if (! empty($flag['refunded'])) {
                $metrics['refunded']++;
            }

            if (! empty($flag['no_tracking'])) {
                $metrics['noTracking']++;
            }

            if (! empty($flag['zero_payable'])) {
                $metrics['zeroPayable']++;
            }

            if (! empty($flag['empty_items'])) {
                $metrics['emptyItems']++;
            }

            $unmapped = (int) ($flag['unmapped_count'] ?? 0);

            if ($unmapped > 0) {
                $metrics['unmapped']++;
                $metrics['unmappedProducts'] += $unmapped;
            }

            if ($order->created_at !== null) {
                $metrics['oldestDays'] = max($metrics['oldestDays'], (int) $order->created_at->diffInDays(now()));
            }
        }

        return $metrics;
    }

    /**
     * خلاصهٔ متنی قاعده‌محور — خطوط فارسی با ارقام فارسی برای پنل پیش‌بررسی.
     *
     * @param  array<string, int|float>  $metrics
     * @return array<int, string>
     */
    protected function ruleSummary(array $metrics): array
    {
        $lines = [
            'سفارش‌های واجد شرایط: '.JalaliDate::fa(number_format((float) ($metrics['selected'] ?? 0))),
        ];

        if ((int) ($metrics['intyDefault'] ?? 1) === 1) {
            $lines[] = 'کد ملی یا کد پستی خریدار ناقص (نوع ۱): '.JalaliDate::fa(number_format((float) ($metrics['buyerMissing'] ?? 0)))
                .' — در پروفایل کاربر/سفارش تکمیل یا از صفحهٔ جزئیات صورتحساب تکمیل کنید';
        }

        if ((int) ($metrics['unmapped'] ?? 0) > 0) {
            $lines[] = 'کالای بدون ماپینگ شناسه: '.JalaliDate::fa(number_format((float) ($metrics['unmapped'] ?? 0)))
                .' سفارش ('.JalaliDate::fa(number_format((float) ($metrics['unmappedProducts'] ?? 0))).' ردیف) — با شناسهٔ جایگزین ثبت می‌شود';
        }

        if ((int) ($metrics['refunded'] ?? 0) > 0) {
            $lines[] = 'شامل بازگشت وجه: '.JalaliDate::fa(number_format((float) ($metrics['refunded'] ?? 0))).' — مبلغ ردیف کسر می‌شود';
        }

        if ((int) ($metrics['noTracking'] ?? 0) > 0) {
            $lines[] = 'بدون شمارهٔ پیگیری معتبر: '.JalaliDate::fa(number_format((float) ($metrics['noTracking'] ?? 0))).' — بدون ردیف پرداخت';
        }

        if ((int) ($metrics['zeroPayable'] ?? 0) > 0) {
            $lines[] = 'مبلغ صفر/بدون ردیف قابل صورتحساب: '.JalaliDate::fa(number_format((float) ($metrics['zeroPayable'] ?? 0))).' — صدور ناموفق می‌ماند';
        }

        if ((int) ($metrics['oldestDays'] ?? 0) > 0) {
            $lines[] = 'پیرترین سفارش: '.JalaliDate::fa(number_format((float) ($metrics['oldestDays'] ?? 0))).' روز پیش — تاریخ صدور همه امروز ثبت می‌شود';
        }

        return $lines;
    }

    /** بازهٔ گریگوری از ورودی‌های تاریخ شمسی — null یعنی بدون فیلتر تاریخ */
    protected function rangeBounds(?string $jFrom, ?string $jTo): ?array
    {
        if (($jFrom === null || trim($jFrom) === '') && ($jTo === null || trim($jTo) === '')) {
            return null;
        }

        $from = JalaliDate::parseJalali($jFrom);
        $to = JalaliDate::parseJalali($jTo);

        if ($from === null && $to === null) {
            return null;
        }

        // ورودی ناقص با «امروز» تکمیل می‌شود (نه حد ثابت — سال جاری همیشه پوشش دارد)
        [$tjy, $tjm, $tjd] = JalaliDate::jalaliFrom(now('Asia/Tehran'));

        [$fy, $fm, $fd] = $from ?? [1300, 1, 1];
        [$ty, $tm, $td] = $to ?? [$tjy, $tjm, $tjd];

        return JalaliDate::jalaliRangeBounds($fy, $fm, $fd, $ty, $tm, $td);
    }
}
