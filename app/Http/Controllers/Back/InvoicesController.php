<?php

namespace Modules\MoadianYar\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Modules\MoadianYar\Models\MoadianInvoice;
use Modules\MoadianYar\Models\MoadianLog;
use Modules\MoadianYar\Models\MoadianSetting;
use Modules\MoadianYar\Services\AiAssistantService;
use Modules\MoadianYar\Services\ErrorCatalog;
use Modules\MoadianYar\Services\InvoiceService;
use Modules\MoadianYar\Services\InquiryService;
use Throwable;

class InvoicesController extends Controller
{
    public function index(Request $request)
    {
        $statusFilter = (string) $request->input('status', '');
        $environmentFilter = (string) $request->input('environment', '');

        $invoices = MoadianInvoice::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('environment'), fn ($q) => $q->where('environment', $request->input('environment')))
            ->when($request->filled('order_id'), fn ($q) => $q->where('order_id', (int) $request->input('order_id')))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('moadianyar::back.invoices.index', [
            'invoices'          => $invoices,
            'statusFilter'      => $statusFilter,
            'environmentFilter' => $environmentFilter,
            'statusLabels'      => MoadianInvoice::STATUS_LABELS,
            'moadianOn'         => MoadianSetting::enabled('moadian_enabled'),
            'autoSendOn'        => MoadianSetting::enabled('auto_send_enabled'),
        ]);
    }

    /** جزئیات صورتحساب — ردیف‌ها + ۲۰ لاگ آخر + توضیح خطا (دیکشنری + AI) */
    public function show(MoadianInvoice $invoice)
    {
        $invoice->loadMissing('items');

        $logs = $invoice->logs()->orderByDesc('id')->limit(20)->get();

        // توضیح خطای سامانه — ترکیب دیکشنری داخلی با توضیح هوش مصنوعی
        $errorInfo = null;

        if (filled($invoice->error_code) || filled($invoice->error_message)) {
            $catalog = ErrorCatalog::explain($invoice->error_code);

            $explained = app(AiAssistantService::class)->explainError(
                $invoice->error_code,
                (string) ($invoice->error_message ?? '')
            );

            $errorInfo = [
                'title' => $catalog['title'] ?? $explained['title'],
                'hint'  => $explained['hint'],
                'ai'    => (bool) ($explained['ai'] ?? false),
            ];
        }

        return view('moadianyar::back.invoices.show', [
            'invoice'     => $invoice,
            'logs'        => $logs,
            'errorInfo'   => $errorInfo,
            'aiAvailable' => AiAssistantService::available(),
            'metaPayload' => $invoice->meta['payload'] ?? null,
            'validation'  => $invoice->meta['validation'] ?? null,
        ]);
    }

    /** ساخت دستی پیش‌نویس صورتحساب برای یک سفارش */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
        ]);

        try {
            $order = Order::query()->findOrFail($validated['order_id']);

            $result = app(InvoiceService::class)->createDraftForOrder($order);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'پیش‌نویس صورتحساب ساخته شد.');
            }

            return back()->with('toast-error', 'ساخت پیش‌نویس ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('draft', 'خطای کنترلر ساخت پیش‌نویس سفارش #'.($validated['order_id'] ?? '-').': '.$e->getMessage(), 'error', null, (int) ($validated['order_id'] ?? 0));

            return back()->with('toast-error', 'ساخت پیش‌نویس ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** ویرایش اطلاعات خریدار (کد اقتصادی/کد ملی/کد پستی) — فقط پیش‌نویس/رد‌شده */
    public function updateBuyer(Request $request, MoadianInvoice $invoice)
    {
        if (! in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true)) {
            return back()->with('toast-error', 'ویرایش اطلاعات خریدار فقط برای صورتحساب پیش‌نویس یا رد‌شده ممکن است.');
        }

        $validated = $request->validate([
            'tob'  => ['nullable', 'in:1,2,3,4'],
            'tinb' => ['nullable', 'string', 'max:30'],
            'bid'  => ['nullable', 'string', 'max:30'],
            'bpc'  => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $tob = ($validated['tob'] ?? null) !== null ? (string) $validated['tob'] : null;
            $tinb = trim((string) ($validated['tinb'] ?? ''));
            $bid = trim((string) ($validated['bid'] ?? ''));
            $bpc = trim((string) ($validated['bpc'] ?? ''));

            // همان منطق InvoiceMapper::extractBuyer — ساده بازنویسی‌شده
            if ($tinb !== '') {
                // کد اقتصادی → خریدار حقوقی (tob=2)
                $tob = '2';
                $bid = '';
            } elseif ($bid !== '') {
                // کد/شناسهٔ ملی → خریدار حقیقی (tob=1)
                $tob = '1';
            }

            $original = [$invoice->tob, $invoice->tinb, $invoice->bid, $invoice->bpc];

            $invoice->tob = $tob;
            $invoice->tinb = $tinb !== '' ? $tinb : null;
            $invoice->bid = $bid !== '' ? $bid : null;
            $invoice->bpc = $bpc !== '' ? $bpc : null;

            $changed = $original !== [$invoice->tob, $invoice->tinb, $invoice->bid, $invoice->bpc];

            $invoice->meta = array_merge((array) $invoice->meta, [
                'buyer' => [
                    'tob'       => $invoice->tob,
                    'tinb'      => $invoice->tinb,
                    'bid'       => $invoice->bid,
                    'bpc'       => $invoice->bpc,
                    'edited_at' => now()->toIso8601String(),
                ],
            ]);

            // تغییر فیلدهای خریدار → اعتبارسنجی قبلی منقضی می‌شود
            if ($changed && $invoice->status === MoadianInvoice::STATUS_VALIDATED) {
                $invoice->status = MoadianInvoice::STATUS_DRAFT;
            }

            $invoice->save();

            MoadianLog::record('validate', 'اطلاعات خریدار صورتحساب #'.$invoice->id.' ویرایش شد.', 'info', $invoice->id, $invoice->order_id);

            return redirect()
                ->route('admin.moadian.invoices.show', $invoice->id)
                ->with('toast-success', 'اطلاعات خریدار ذخیره شد.');
        } catch (Throwable $e) {
            MoadianLog::record('validate', 'خطای ویرایش خریدار صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return redirect()
                ->route('admin.moadian.invoices.show', $invoice->id)
                ->with('toast-error', 'ذخیرهٔ اطلاعات خریدار ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** اعتبارسنجی قواعد رسمی و آماده‌سازی payload */
    public function validate(MoadianInvoice $invoice)
    {
        try {
            $result = app(InvoiceService::class)->validateInvoice($invoice);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'اعتبارسنجی موفق بود.');
            }

            $errors = implode(' | ', array_slice($result['result']['errors'] ?? [], 0, 3));

            return back()->with('toast-error', 'اعتبارسنجی ناموفق بود: '.($result['message'] ?? '').($errors !== '' ? ' — '.$errors : ''));
        } catch (Throwable $e) {
            MoadianLog::record('validate', 'خطای کنترلر اعتبارسنجی صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'اعتبارسنجی ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** ارسال صورتحساب به سامانه مودیان */
    public function send(MoadianInvoice $invoice)
    {
        try {
            $result = app(InvoiceService::class)->sendInvoice($invoice);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'صورتحساب به سامانه مودیان تحویل شد.');
            }

            return back()->with('toast-error', 'ارسال ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('send', 'خطای کنترلر ارسال صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'ارسال ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** استعلام وضعیت از سامانه */
    public function inquire(MoadianInvoice $invoice)
    {
        try {
            $result = app(InvoiceService::class)->inquireInvoice($invoice);

            if (! $result['ok']) {
                return back()->with('toast-error', 'استعلام ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
            }

            if (($result['status'] ?? null) === 'SUCCESS') {
                return back()->with('toast-success', 'صورتحساب در سامانه مودیان ثبت موفق شد.');
            }

            return back()->with('toast-info', $result['message'] ?? 'استعلام انجام شد.');
        } catch (Throwable $e) {
            MoadianLog::record('inquiry', 'خطای کنترلر استعلام صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'استعلام ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** صدور صورتحساب ابطالی برای صورتحساب ثبت‌موفق */
    public function cancel(MoadianInvoice $invoice)
    {
        try {
            $result = app(InvoiceService::class)->cancelInvoice($invoice);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'صورتحساب ابطالی صادر و ارسال شد.');
            }

            return back()->with('toast-error', 'ابطال ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('cancel', 'خطای کنترلر ابطال صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'ابطال ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** افزودن به صف ارسال خودکار — فقط پیش‌نویس/اعتبارسنجی‌شده */
    public function queue(MoadianInvoice $invoice)
    {
        if (! in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED], true)) {
            return back()->with('toast-error', 'فقط صورتحساب پیش‌نویس یا اعتبارسنجی‌شده به صف ارسال اضافه می‌شود.');
        }

        try {
            $invoice->status = MoadianInvoice::STATUS_QUEUED;
            $invoice->save();

            MoadianLog::record('send', 'صورتحساب #'.$invoice->id.' به صف ارسال خودکار اضافه شد.', 'info', $invoice->id, $invoice->order_id);

            return back()->with('toast-success', 'به صف ارسال خودکار اضافه شد.');
        } catch (Throwable $e) {
            MoadianLog::record('send', 'خطای افزودن به صف صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'افزودن به صف ارسال ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** استعلام انبوه صورتحساب‌های در انتظار نتیجه */
    public function poll(Request $request)
    {
        try {
            $count = app(InquiryService::class)->pollPending();

            return back()->with('toast-info', 'استعلام انبوه انجام شد — '.$count.' صورتحساب بررسی شد.');
        } catch (Throwable $e) {
            MoadianLog::record('inquiry', 'خطای استعلام انبوه دستی: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'استعلام انبوه ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }
}
