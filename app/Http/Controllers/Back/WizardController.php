<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\WizardService;
use Throwable;

/**
 * ویزارد صدور گذشته‌نگر (فاز ۴) — صدور گروهی پیش‌نویس صورتحساب برای
 * سفارش‌های پرداخت‌شدهٔ بدون صورتحساب در محیط فعال.
 *
 * جریان سه‌گانه:
 *   ۱. فهرست واجد شرایط + پرچم‌های قاعده‌محور (سرور — GET)
 *   ۲. پیش‌بررسی گروهی + مشاورهٔ AI (AJAX — POST JSON)
 *   ۳. صدور گروهی پیش‌نویس → هدایت به صورتحساب‌ها برای ارسال آگاهانه
 */
class WizardController extends Controller
{
    /** فهرست سفارش‌های واجد شرایط با پرچم‌ها */
    public function index(Request $request)
    {
        $service = app(WizardService::class);

        $orders = $service->eligibleOrders([
            'order_id' => $request->input('order_id'),
            'j_from' => $request->input('j_from'),
            'j_to' => $request->input('j_to'),
        ]);

        $flags = $service->flagsFor($orders->getCollection());

        return view('moadianyarplus::back.invoices.wizard', [
            'orders' => $orders,
            'flags' => $flags,
            'jFrom' => trim((string) $request->input('j_from', '')),
            'jTo' => trim((string) $request->input('j_to', '')),
            'aiAvailable' => AiAssistantService::available(),
            'moadianOn' => MoadianSetting::enabled('moadian_yar_plus_enabled'),
            'batchCap' => WizardService::BATCH_CAP,
            'environment' => MoadianSetting::environment(),
        ]);
    }

    /** پیش‌بررسی گروهی — JSON برای AJAX */
    public function precheck(Request $request)
    {
        $ids = $this->selectedIds($request);

        if ($ids === []) {
            return response()->json([
                'ok' => false,
                'message' => 'ابتدا سفارش‌ها را با چک‌باکس انتخاب کنید.',
                'selected' => 0,
                'orders' => [],
                'metrics' => [],
                'ai' => null,
            ]);
        }

        try {
            return response()->json(app(WizardService::class)->precheck($ids));
        } catch (Throwable $e) {
            MoadianLog::record('wizard', 'خطای پیش‌بررسی گروهی: '.$e->getMessage(), 'error');

            return response()->json([
                'ok' => false,
                'message' => 'پیش‌بررسی ناموفق بود — خطای غیرمنتظره در سرور.',
                'selected' => 0,
                'orders' => [],
                'metrics' => [],
                'summary' => [],
                'ai' => null,
            ]);
        }
    }

    /** صدور گروهی پیش‌نویس → صورتحساب‌ها */
    public function create(Request $request)
    {
        $ids = $this->selectedIds($request);

        if ($ids === []) {
            return redirect()
                ->route('admin.moadian.invoices.wizard')
                ->with('toast-error', 'ابتدا سفارش‌ها را با چک‌باکس انتخاب کنید.');
        }

        try {
            $result = app(WizardService::class)->bulkCreateDrafts($ids);

            if ($result['ok'] && $result['failed'] === 0) {
                return redirect()
                    ->route('admin.moadian.invoices.index')
                    ->with('toast-success', $result['message'].' — حالا می‌توانید اعتبارسنجی و ارسال کنید.');
            }

            if ($result['ok']) {
                return redirect()
                    ->route('admin.moadian.invoices.index')
                    ->with('toast-error', $result['message'].' — نخستین خطا: '.$result['firstError']);
            }

            return redirect()
                ->route('admin.moadian.invoices.wizard')
                ->with('toast-error', $result['message']);
        } catch (Throwable $e) {
            MoadianLog::record('wizard', 'خطای صدور گروهی ویزارد: '.$e->getMessage(), 'error');

            return redirect()
                ->route('admin.moadian.invoices.wizard')
                ->with('toast-error', 'صدور گروهی ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /* ==================== درونی ==================== */

    /**
     * استخراج ids انتخاب‌شده — ضد دستکاری فرم (فقط عدد، سقف سرویس).
     *
     * @return array<int, int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        return array_slice($ids, 0, WizardService::BATCH_CAP);
    }
}
