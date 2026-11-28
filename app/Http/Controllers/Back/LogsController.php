<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\MoadianYarPlus\Models\MoadianLog;

class LogsController extends Controller
{
    /** برچسب فارسی actionها — فیلتر صفحهٔ لاگ */
    protected const ACTION_LABELS = [
        MoadianLog::ACTION_DRAFT      => 'ساخت پیش‌نویس',
        MoadianLog::ACTION_VALIDATE   => 'اعتبارسنجی',
        MoadianLog::ACTION_SEND       => 'ارسال',
        MoadianLog::ACTION_INQUIRY    => 'استعلام',
        MoadianLog::ACTION_CANCEL     => 'ابطال',
        MoadianLog::ACTION_TOKEN      => 'توکن احراز هویت',
        MoadianLog::ACTION_SERVER_INFO => 'اطلاعات سرور',
        MoadianLog::ACTION_IMPORT     => 'ایمپورت شناسهٔ کالا',
        MoadianLog::ACTION_AI         => 'دستیار هوشمند',
        MoadianLog::ACTION_ACCOUNTING => 'پل حسابداری',
    ];

    public function index(Request $request)
    {
        $actionFilter = (string) $request->input('action', '');
        $levelFilter = (string) $request->input('level', '');

        $logs = MoadianLog::query()
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->input('level')))
            // فیلتر بازهٔ تاریخ شمسی (فاز ۲) — فقط j_to هم پذیرفته می‌شود
            ->when($request->filled('j_from') || $request->filled('j_to'), function ($q) use ($request) {
                $from = \Modules\MoadianYarPlus\Support\JalaliDate::parseJalali((string) $request->input('j_from'));
                $to = \Modules\MoadianYarPlus\Support\JalaliDate::parseJalali((string) $request->input('j_to'));

                if ($from === null && $to !== null) {
                    $from = $to;
                }

                if ($from !== null) {
                    if ($to === null) {
                        $to = $from;
                    }

                    $bounds = \Modules\MoadianYarPlus\Support\JalaliDate::jalaliRangeBounds($from[0], $from[1], $from[2], $to[0], $to[1], $to[2]);

                    if ($bounds !== null) {
                        $q->whereBetween('created_at', [$bounds['start'], $bounds['end']]);
                    }
                }
            })
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('moadianyarplus::back.logs.index', [
            'logs'         => $logs,
            'actionFilter' => $actionFilter,
            'levelFilter'  => $levelFilter,
            'jFrom'        => (string) $request->input('j_from', ''),
            'jTo'          => (string) $request->input('j_to', ''),
            'actions'      => self::ACTION_LABELS,
            'levels'       => MoadianLog::LEVELS,
        ]);
    }
}
