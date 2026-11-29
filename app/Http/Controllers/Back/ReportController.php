<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Support\JalaliDate;
use Throwable;

/**
 * گزارش مالیاتی شمسی — خلاصهٔ دوره برای اظهارنامه و عیب‌یابی.
 *
 * مبنای دوره: تاریخ صدور صورتحساب (created_at) در منطقهٔ زمانی تهران؛
 * ورودی دوره همیشه «تاریخ شمسی» است (ماه یا بازهٔ دلخواه) و با همان
 * زنجیرهٔ JalaliDate به میلادی تبدیل می‌شود که نمایش‌ها از آن استفاده می‌کنند.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);

            if ($period === null) {
                return redirect()
                    ->route('admin.moadian.report')
                    ->with('toast-error', 'دورهٔ گزارش معتبر نیست — تاریخ شمسی را درست انتخاب کنید.');
            }

            [$start, $end, $periodTitle] = $period;
            $environment = MoadianSetting::environment();

            // ⚠️ همهٔ ستون‌های این کوئری پایه باید «کامل‌نام» (qualified) باشند:
            // clone بعدیِ vatBreakdown با جدول items join می‌کند و جدول ردیف‌ها هم
            // ستون created_at دارد (timestamps) — نام‌آمیخته (ambiguous) 500 می‌دهد
            // (MySQL 1052 / sqlite "ambiguous column name").
            $base = MoadianInvoice::query()
                ->where('moadian_yar_plus_invoices.environment', $environment)
                ->whereBetween('moadian_yar_plus_invoices.created_at', [$start, $end]);

            $statusCounts = (clone $base)
                ->selectRaw('moadian_yar_plus_invoices.status, COUNT(*) as c')
                ->groupBy('moadian_yar_plus_invoices.status')
                ->pluck('c', 'status');

            // مبالغ فقط از ثبت‌موفق‌ها
            $successQuery = (clone $base)
                ->where('moadian_yar_plus_invoices.status', MoadianInvoice::STATUS_SUCCESS);

            $totals = (clone $successQuery)
                ->selectRaw('COUNT(*) as invoices, COALESCE(SUM(tprdis),0) as tprdis, COALESCE(SUM(tdis),0) as tdis, COALESCE(SUM(tadis),0) as tadis, COALESCE(SUM(tvam),0) as tvam, COALESCE(SUM(todam),0) as todam, COALESCE(SUM(tbill),0) as tbill')
                ->first();

            // مبالغ خالص برای اظهارنامه — برگشت‌ها (ins=4) از اصلی (ins=1) کسر می‌شوند
            // (مبلغ برگشت‌ها مثبت ثبت می‌شود ولی اثر مالی‌شان منفی است)
            $insTotals = (clone $successQuery)
                ->selectRaw('moadian_yar_plus_invoices.ins, COUNT(*) as c, COALESCE(SUM(tprdis),0) as tprdis, COALESCE(SUM(tadis),0) as tadis, COALESCE(SUM(tvam),0) as tvam, COALESCE(SUM(tbill),0) as tbill')
                ->groupBy('moadian_yar_plus_invoices.ins')
                ->get()
                ->keyBy('ins');

            $net = [
                'invoices' => (int) ($insTotals['1']->c ?? 0) - (int) ($insTotals['4']->c ?? 0),
                'tprdis'   => (int) ($insTotals['1']->tprdis ?? 0) - (int) ($insTotals['4']->tprdis ?? 0),
                'tadis'    => (int) ($insTotals['1']->tadis ?? 0) - (int) ($insTotals['4']->tadis ?? 0),
                'tvam'     => (int) ($insTotals['1']->tvam ?? 0) - (int) ($insTotals['4']->tvam ?? 0),
                'tbill'    => (int) ($insTotals['1']->tbill ?? 0) - (int) ($insTotals['4']->tbill ?? 0),
            ];

            // تفکیک بر پایهٔ نرخ مالیات ردیف‌ها (مشمول/معاف/سایر نرخ‌ها)
            // ⚠️ aliasها هرگز نباید واژهٔ رزرو MySQL باشند:
            // «lines» واژهٔ رزرو است و بدون بک‌تیک روی MySQL 1064 می‌دهد
            // (روی sqlite محلی pass می‌شد ولی سرور واقعی fail می‌کرد).
            $vatBreakdown = (clone $successQuery)
                ->join('moadian_yar_plus_invoice_items', 'moadian_yar_plus_invoice_items.moadian_yar_plus_invoice_id', '=', 'moadian_yar_plus_invoices.id')
                ->selectRaw('moadian_yar_plus_invoice_items.vra, COUNT(*) as line_count, COALESCE(SUM(moadian_yar_plus_invoice_items.adis),0) as tadis, COALESCE(SUM(moadian_yar_plus_invoice_items.vam),0) as vam, COALESCE(SUM(moadian_yar_plus_invoice_items.tsstam),0) as tsstam')
                ->groupBy('moadian_yar_plus_invoice_items.vra')
                ->orderByDesc('moadian_yar_plus_invoice_items.vra')
                ->get();

            $insCounts = (clone $successQuery)
                ->selectRaw('ins, COUNT(*) as c')
                ->groupBy('ins')
                ->pluck('c', 'ins');

            $byIns = (clone $successQuery)
                ->selectRaw('ins, COUNT(*) as c, COALESCE(SUM(tbill),0) as tbill')
                ->groupBy('ins')
                ->pluck('tbill', 'ins');

            $invoices = (clone $successQuery)
                ->orderByDesc('id')
                ->limit(300)
                ->get();

            return view('moadianyarplus::back.report.index', [
                'periodTitle'   => $periodTitle,
                'periodType'    => (string) $request->input('period_type', 'month'),
                'jMonthDate'    => (string) $request->input('j_month', ''),
                'jFrom'         => (string) $request->input('j_from', ''),
                'jTo'           => (string) $request->input('j_to', ''),
                'environment'   => $environment,
                'statusCounts'  => $statusCounts,
                'totals'        => $totals,
                'net'           => $net,
                'vatBreakdown'  => $vatBreakdown,
                'insCounts'     => $insCounts,
                'invoices'      => $invoices,
                'moadianOn'     => MoadianSetting::enabled('moadian_yar_plus_enabled'),
                // آرایه — route() با پارامتر آرایه‌ای صحیح می‌سازد (رشتهٔ خام وابسته به رفتار داخلی است)
                'exportQuery'   => $request->only(['period_type', 'j_month', 'j_from', 'j_to']),
            ]);
        } catch (Throwable $e) {
            MoadianLog::record('report', 'خطای گزارش مالیاتی: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'ساخت گزارش ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** خروجی CSV — سازگار با Excel فارسی (BOM + ارقام لاتین) */
    public function export(Request $request)
    {
        try {
            $period = $this->resolvePeriod($request);

            if ($period === null) {
                return back()->with('toast-error', 'دورهٔ خروجی معتبر نیست.');
            }

            [$start, $end, $periodTitle] = $period;

            $invoices = MoadianInvoice::query()
                ->where('environment', MoadianSetting::environment())
                ->where('status', MoadianInvoice::STATUS_SUCCESS)
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id')
                ->get();

            $safeTitle = preg_replace('/[^0-9A-Za-z\-_]/u', '-', (string) $periodTitle) ?: 'report';
            $filename = 'moadian-yar-plus-report-'.$safeTitle.'.csv';

            return response()->streamDownload(function () use ($invoices) {
                $out = fopen('php://output', 'w');

                // BOM — نمایش درست فارسی در Excel
                fwrite($out, "\xEF\xBB\xBF");

                fputcsv($out, [
                    'شناسه منحصربه‌فرد مالیاتی (taxid)',
                    'شماره داخلی (inno)',
                    'تاریخ صدور (شمسی)',
                    'ساعت',
                    'موضوع',
                    'خریدار',
                    'بهای ناخالص',
                    'تخفیف',
                    'پس از تخفیف',
                    'مالیات ارزش افزوده',
                    'مجموع صورتحساب',
                    'وضعیت',
                ], ',', '"', '\\');

                foreach ($invoices as $invoice) {
                    $tehran = $invoice->created_at?->copy()->timezone('Asia/Tehran');

                    fputcsv($out, [
                        (string) $invoice->taxid,
                        (string) $invoice->inno,
                        $tehran !== null ? JalaliDate::date($tehran) : '',
                        $tehran !== null ? $tehran->format('H:i') : '',
                        $invoice->insLabel(),
                        $invoice->buyerLabel(),
                        (string) $invoice->tprdis,
                        (string) $invoice->tdis,
                        (string) $invoice->tadis,
                        (string) $invoice->tvam,
                        (string) $invoice->tbill,
                        $invoice->statusLabel(),
                    ], ',', '"', '\\');
                }

                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        } catch (Throwable $e) {
            MoadianLog::record('report', 'خطای خروجی CSV گزارش: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'خروجی CSV ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /* ==================== درونی ==================== */

    /**
     * تعیین دورهٔ گزارش از ورودی شمسی کاربر.
     *
     * @return array{0: Carbon, 1: Carbon, 2: string}|null  [شروع، پایان، عنوان فارسی]
     */
    protected function resolvePeriod(Request $request): ?array
    {
        $periodType = (string) $request->input('period_type', 'month');

        if ($periodType === 'range') {
            $from = JalaliDate::parseJalali((string) $request->input('j_from'));
            $to = JalaliDate::parseJalali((string) $request->input('j_to'));

            if ($from === null || $to === null) {
                return null;
            }

            $bounds = JalaliDate::jalaliRangeBounds($from[0], $from[1], $from[2], $to[0], $to[1], $to[2]);

            if ($bounds === null) {
                return null;
            }

            $title = JalaliDate::date(Carbon::createMidnightDate($from[0], $from[1], $from[2]), true)
                .' تا '
                .JalaliDate::date(Carbon::createMidnightDate($to[0], $to[1], $to[2]), true);

            return [$bounds['start'], $bounds['end'], $title];
        }

        // ماه شمسی — کاربر هر روزی از ماه را انتخاب می‌کند؛ همان ماه ملاک است
        $picked = JalaliDate::parseJalali((string) $request->input('j_month'));

        if ($picked !== null) {
            [$jy, $jm] = $picked;
        } else {
            // پیش‌فرض: ماه جاری تهران
            $now = Carbon::now('Asia/Tehran');
            [$jy, $jm] = JalaliDate::jalaliFrom($now);
        }

        $bounds = JalaliDate::jalaliMonthBounds($jy, $jm);

        if ($bounds === null) {
            return null;
        }

        $title = JalaliDate::monthName($jm).' '.$jy;

        return [$bounds['start'], $bounds['end'], $title];
    }
}
