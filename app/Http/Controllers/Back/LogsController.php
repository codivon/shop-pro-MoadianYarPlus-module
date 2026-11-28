<?php

namespace Modules\MoadianYar\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\MoadianYar\Models\MoadianLog;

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
    ];

    public function index(Request $request)
    {
        $actionFilter = (string) $request->input('action', '');
        $levelFilter = (string) $request->input('level', '');

        $logs = MoadianLog::query()
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->input('action')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->input('level')))
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('moadianyar::back.logs.index', [
            'logs'         => $logs,
            'actionFilter' => $actionFilter,
            'levelFilter'  => $levelFilter,
            'actions'      => self::ACTION_LABELS,
            'levels'       => MoadianLog::LEVELS,
        ]);
    }
}
