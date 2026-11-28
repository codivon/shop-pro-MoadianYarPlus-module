<?php

namespace Modules\MoadianYar\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Modules\MoadianYar\Models\MoadianGoods;
use Modules\MoadianYar\Models\MoadianInvoice;
use Modules\MoadianYar\Models\MoadianLog;
use Modules\MoadianYar\Models\MoadianProductMapping;
use Modules\MoadianYar\Models\MoadianSetting;
use Modules\MoadianYar\Services\AiAssistantService;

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
        $trend = MoadianInvoice::query()
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->day => (int) $row->total]);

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
            ->limit(30)
            ->get()
            ->filter(fn (MoadianInvoice $inv) => in_array($inv->deadlineLevel(), ['warn', 'danger'], true))
            ->sortBy(fn (MoadianInvoice $inv) => $inv->deadlineDaysLeft())
            ->take(6)
            ->values();

        // خلاصهٔ مالیاتی ماه جاری شمسی (تهران) — لینک گزارش کامل
        $monthBounds = \Modules\MoadianYar\Support\JalaliDate::jalaliMonthBounds(
            ...\array_slice(\Modules\MoadianYar\Support\JalaliDate::jalaliFrom(now('Asia/Tehran')), 0, 2)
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

        return view('moadianyar::back.dashboard.index', [
            'stats'        => $stats,
            'chart'        => $chart,
            'recent'       => MoadianInvoice::query()->latest('id')->limit(8)->get(),
            'recentLogs'   => MoadianLog::query()->latest('id')->limit(8)->get(),
            'moadianOn'    => MoadianSetting::enabled('moadian_enabled'),
            'autoDraftOn'  => MoadianSetting::enabled('auto_draft_enabled'),
            'autoSendOn'   => MoadianSetting::enabled('auto_send_enabled'),
            'environment'  => MoadianSetting::environment(),
            'aiAvailable'  => AiAssistantService::available(),
            'hasKeyCert'   => $hasKeyCert,
            'deadlineDays' => $deadlineDays,
            'unresolved'   => $unresolved,
            'urgent'       => $urgent,
            'monthTotals'  => $monthTotals,
        ]);
    }
}
