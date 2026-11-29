<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Modules\MoadianYarPlus\Models\MoadianGoods;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianProductMapping;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\CertificateInspector;
use Modules\MoadianYarPlus\Services\ErrorCatalog;
use Throwable;

class DashboardController extends Controller
{
    public function index()
    {
        $deadlineDays = MoadianSetting::sendDeadlineDays();

        $stats = [
            'total'     => MoadianInvoice::query()->count(),
            'draft'     => MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_DRAFT)->count(),
            'pending'   => MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_PENDING)->count(),
            'success'   => MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_SUCCESS)->count(),
            'failed'    => MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_FAILED)->count(),
            'cancelled' => MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_CANCELLED)->count(),
            'goods'     => MoadianGoods::query()->count(),
            'mappings'  => MoadianProductMapping::query()->count(),
        ];

        // روند ۱۴ روز اخیر ساخت صورتحساب
        // (alias «stat_day» — نام امن بدون واژهٔ رزرو؛ سیاست پکیج: alias فقط با آندرلاین)
        $trend = MoadianInvoice::query()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as stat_day, COUNT(*) as total')
            ->groupBy('stat_day')
            ->orderBy('stat_day')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->stat_day => (int) $row->total]);

        $chart = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'))
            ->map(fn ($day) => ['day' => $day, 'total' => $trend[$day] ?? 0]);

        // آمادگی اعتبارنامهٔ سامانه — همهٔ بخش‌ها باید غیرخالی باشند
        $hasKeyCert = filled(MoadianSetting::get('fiscal_memory_id'))
            && filled(MoadianSetting::get('seller_tins'))
            && filled(MoadianSetting::get('private_key'))
            && filled(MoadianSetting::get('certificate'));

        // صورتحساب‌های داخل مهلت که نیاز اقدام دارند (پیش‌نویس/رد‌شده)
        $unresolved = MoadianInvoice::query()
            ->whereIn('status', [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED])
            ->where('created_at', '>=', now()->subDays($deadlineDays))
            ->count();

        // هشدار مهلت ۷ روزه — نزدیک/پایان مهلت (فاز ۲)
        // ⚠️ limit بزرگ‌تر از تعداد نهایی — فیلتر deadlineLevel بعد از query است؛
        // محیط هم فیلتر می‌شود (سندباکس و عملیاتی قاطی نشوند)
        $urgent = MoadianInvoice::query()
            ->where('ins', '1')
            ->where('environment', MoadianSetting::environment())
            ->whereIn('status', [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_QUEUED, MoadianInvoice::STATUS_FAILED])
            ->where('created_at', '>=', now()->subDays($deadlineDays))
            ->orderBy('created_at')
            ->limit(200)
            ->get()
            ->filter(fn (MoadianInvoice $inv) => in_array($inv->deadlineLevel(), ['warn', 'danger'], true))
            ->sortBy(fn (MoadianInvoice $inv) => $inv->deadlineDaysLeft())
            ->take(6)
            ->values();

        // خلاصهٔ مالیاتی ماه جاری شمسی (تهران) — لینک گزارش کامل
        $monthBounds = \Modules\MoadianYarPlus\Support\JalaliDate::jalaliMonthBounds(
            ...\array_slice(\Modules\MoadianYarPlus\Support\JalaliDate::jalaliFrom(now('Asia/Tehran')), 0, 2)
        );

        $monthTotals = null;

        if ($monthBounds !== null) {
            $monthTotals = MoadianInvoice::query()
                ->where('environment', MoadianSetting::environment())
                ->where('status', MoadianInvoice::STATUS_SUCCESS)
                ->whereBetween('created_at', [$monthBounds['start'], $monthBounds['end']])
                ->selectRaw('COUNT(*) as invoices, COALESCE(SUM(tbill),0) as tbill, COALESCE(SUM(tvam),0) as tvam')
                ->first();
        }

        // بازرسی گواهی امضا — سطح هشدار انقضا برای کارت داشبورد
        $cert = CertificateInspector::inspect();

        // پوشش نگاشت کالا — درصد محصولات فروشگاهی که شناسهٔ رسمی دارند
        $mappingCoverage = $this->mappingCoverage();

        // پرتکرارترین خطاهای سامانه در صورتحساب‌های رد‌شده
        $topErrors = $this->topErrors();

        return view('moadianyarplus::back.dashboard.index', [
            'stats'        => $stats,
            'chart'        => $chart,
            'recent'       => MoadianInvoice::query()->latest('id')->limit(8)->get(),
            'recentLogs'   => MoadianLog::query()->latest('id')->limit(8)->get(),
            'moadianOn'    => MoadianSetting::enabled('moadian_yar_plus_enabled'),
            'autoDraftOn'  => MoadianSetting::enabled('auto_draft_enabled'),
            'autoSendOn'   => MoadianSetting::enabled('auto_send_enabled'),
            'environment'  => MoadianSetting::environment(),
            'aiAvailable'  => AiAssistantService::available(),
            'hasKeyCert'   => $hasKeyCert,
            'deadlineDays' => $deadlineDays,
            'unresolved'   => $unresolved,
            'urgent'       => $urgent,
            'monthTotals'  => $monthTotals,
            'cert'         => $cert,
            'mappingCoverage' => $mappingCoverage,
            'topErrors'    => $topErrors,
        ]);
    }

    /* ==================== تحلیل وضعیت (فاز ۳) ==================== */

    /**
     * تحلیل وضعیت پکیج با هوش مصنوعی (یا خلاصهٔ قطعی) — AJAX داشبورد.
     *
     * خروجی فقط «مشاوره» است و هیچ داده‌ای را تغییر نمی‌دهد — مدل تصمیم همیشه
     * ادمین است. در نبودِ AI یا بی‌پاسخی آن، خلاصهٔ قطعی از شاخص‌ها ساخته می‌شود.
     */
    public function healthAnalysis(): JsonResponse
    {
        try {
            $metrics = $this->healthMetrics();

            $text = null;
            $ai = false;

            if (AiAssistantService::available()) {
                $text = app(AiAssistantService::class)->analyzeHealth($metrics);
                $ai = $text !== null;
            }

            if ($text === null) {
                $text = $this->fallbackSummary($metrics);
            }

            return response()->json(['ok' => true, 'text' => $text, 'ai' => $ai]);
        } catch (Throwable $e) {
            MoadianLog::record('ai', 'خطای تحلیل وضعیت داشبورد: '.$e->getMessage(), 'error');

            return response()->json(['ok' => false, 'message' => 'تحلیل وضعیت ناموفق بود.'], 500);
        }
    }

    /* ==================== درونی ==================== */

    /**
     * شاخص‌های سلامت پکیج — منبع مشترک کارت‌های داشبورد و تحلیل هوش مصنوعی.
     */
    protected function healthMetrics(): array
    {
        $deadlineDays = MoadianSetting::sendDeadlineDays();

        $total = MoadianInvoice::query()->count();
        $success = MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_SUCCESS)->count();
        $failed = MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_FAILED)->count();
        $pending = MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_PENDING)->count();
        $draft = MoadianInvoice::query()->where('status', MoadianInvoice::STATUS_DRAFT)->count();

        // صورتحساب‌های داخل مهلت که نیاز اقدام دارند — همان کوئری کارت داشبورد
        $unresolved = MoadianInvoice::query()
            ->whereIn('status', [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED])
            ->where('created_at', '>=', now()->subDays($deadlineDays))
            ->count();

        // نزدیک/پایان مهلت — همان منطق کارت هشدار داشبورد، این‌بار فقط شمارش
        // (limit محافظتی ۲۰۰ — اندازهٔ رکوردهای لودشده بروندد کنترل شود)
        $urgent = MoadianInvoice::query()
            ->where('ins', '1')
            ->where('environment', MoadianSetting::environment())
            ->whereIn('status', [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_QUEUED, MoadianInvoice::STATUS_FAILED])
            ->where('created_at', '>=', now()->subDays($deadlineDays))
            ->limit(200)
            ->get()
            ->filter(fn (MoadianInvoice $inv) => in_array($inv->deadlineLevel(), ['warn', 'danger'], true))
            ->count();

        return [
            'environment'     => MoadianSetting::environment() === 'live' ? 'عملیاتی' : 'سندباکس',
            'total'           => $total,
            'success'         => $success,
            'failed'          => $failed,
            'pending'         => $pending,
            'draft'           => $draft,
            'unresolved'      => $unresolved,
            'successRate'     => $total > 0 ? round($success / $total * 100, 1) : 0.0,
            'urgent'          => $urgent,
            'mappingCoverage' => $this->mappingCoverage(),
            'topErrors'       => $this->topErrors()->all(),
            'certDaysLeft'    => CertificateInspector::inspect()['daysLeft'],
        ];
    }

    /**
     * پوشش نگاشت کالا — درصد محصولات فروشگاهی که شناسهٔ رسمی مودیان دارند.
     *
     * فروشگاه بدون محصول ⇒ ۱۰۰٪ (نگاشت لازم ندارد، نه صفر).
     */
    protected function mappingCoverage(): float
    {
        $productsTotal = Product::query()->count();

        if ($productsTotal <= 0) {
            return 100.0;
        }

        $mappedCount = MoadianProductMapping::query()->distinct()->count('product_id');

        return round($mappedCount / $productsTotal * 100);
    }

    /**
     * پرتکرارترین خطاهای سامانه در صورتحساب‌های رد‌شده — حداکثر ۵ مورد.
     *
     * عنوان هر خطا از دیکشنری داخلی (ErrorCatalog) می‌آید تا متن فارسی خوانا
     * بدون تماس شبکه در دسترس باشد.
     */
    protected function topErrors(): Collection
    {
        return MoadianInvoice::query()
            ->where('status', MoadianInvoice::STATUS_FAILED)
            ->whereNotNull('error_code')
            ->selectRaw('error_code, COUNT(*) as total')
            ->groupBy('error_code')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'code'  => $row->error_code,
                'title' => ErrorCatalog::explain($row->error_code)['title'] ?? 'خطای سامانه',
                'count' => (int) $row->total,
            ])
            ->values();
    }

    /**
     * خلاصهٔ قطعی بدون هوش مصنوعی — وقتی دستیار در دسترس نیست یا پاسخ نداد.
     */
    protected function fallbackSummary(array $metrics): string
    {
        $text = 'نرخ ثبت موفق: '.number_format((float) ($metrics['successRate'] ?? 0), 1).'٪ — '
            .number_format((float) ($metrics['unresolved'] ?? 0)).' صورتحساب در انتظار اقدام در مهلت. ';

        if ((int) ($metrics['urgent'] ?? 0) > 0) {
            $text .= number_format((float) $metrics['urgent']).' صورتحساب نزدیک پایان مهلت '
                .MoadianSetting::sendDeadlineDays().' روزه‌اند؛ اول ارسال را انجام دهید. ';
        }

        $topErrors = (array) ($metrics['topErrors'] ?? []);

        if ($topErrors !== []) {
            $first = $topErrors[0];

            $text .= 'پرتکرارترین خطا: «'.($first['title'] ?? 'خطای سامانه').'» ('
                .number_format((float) ($first['count'] ?? 0)).' بار) — از صفحهٔ گزارش اجراها پیگیری کنید. ';
        }

        $certDaysLeft = $metrics['certDaysLeft'] ?? null;

        if ($certDaysLeft !== null && (int) $certDaysLeft <= 30) {
            $text .= 'گواهی امضا تا '.number_format((float) $certDaysLeft).' روز دیگر منقضی می‌شود. ';
        }

        return $text.'پوشش نگاشت کالا: '.number_format((float) ($metrics['mappingCoverage'] ?? 0), 0).'٪.';
    }
}
