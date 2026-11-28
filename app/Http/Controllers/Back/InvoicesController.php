<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Modules\MoadianYarPlus\Models\MoadianGoods;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\ErrorCatalog;
use Modules\MoadianYarPlus\Services\InvoiceService;
use Modules\MoadianYarPlus\Services\InquiryService;
use Modules\MoadianYarPlus\Support\JalaliDate;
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
            // فیلتر بازهٔ تاریخ شمسی (مبدأ صدور = created_at) — مبنای تهران
            // فقط j_to هم پذیرفته می‌شود (آن روز به‌تنهایی)
            ->when($request->filled('j_from') || $request->filled('j_to'), function ($q) use ($request) {
                $from = JalaliDate::parseJalali((string) $request->input('j_from'));
                $to = JalaliDate::parseJalali((string) $request->input('j_to'));

                if ($from === null && $to !== null) {
                    $from = $to;
                }

                if ($from !== null) {
                    if ($to === null) {
                        $to = $from;
                    }

                    $bounds = JalaliDate::jalaliRangeBounds($from[0], $from[1], $from[2], $to[0], $to[1], $to[2]);

                    if ($bounds !== null) {
                        $q->whereBetween('created_at', [$bounds['start'], $bounds['end']]);
                    }
                }
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('moadianyarplus::back.invoices.index', [
            'invoices'          => $invoices,
            'statusFilter'      => $statusFilter,
            'environmentFilter' => $environmentFilter,
            'statusLabels'      => MoadianInvoice::STATUS_LABELS,
            'moadianOn'         => MoadianSetting::enabled('moadian_yar_plus_enabled'),
            'autoSendOn'        => MoadianSetting::enabled('auto_send_enabled'),
            'jFrom'             => (string) $request->input('j_from', ''),
            'jTo'               => (string) $request->input('j_to', ''),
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

        return view('moadianyarplus::back.invoices.show', [
            'invoice'     => $invoice,
            'logs'        => $logs,
            'errorInfo'   => $errorInfo,
            'aiAvailable' => AiAssistantService::available(),
            'metaPayload' => $invoice->meta['payload'] ?? null,
            'validation'  => $invoice->meta['validation'] ?? null,
            'referencing' => $invoice->referencingInvoices()->orderByDesc('id')->limit(10)->get(),
            'isEditableCorrection' => $invoice->ins === '2'
                && in_array($invoice->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true),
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

    /** اعتبارسنجی قواعد رسمی و آماده‌سازی payload
     * ⚠️ نام متد نباید validate باشد — با Illuminate\Foundation\ValidatesRequests موجود در کنترلر والد تداخل امضا می‌کند (FatalError).
     */
    public function validateInvoice(MoadianInvoice $invoice)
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

    /* ==================== فاز ۲ — برگشت/اصلاحیه/دسته‌جمعی ==================== */

    /**
     * پیش‌نویس برگشت از فروش (ins=4) — کامل (بدون ردیف) یا جزئی (rows[itemId][am]).
     */
    public function createReturn(Request $request, MoadianInvoice $invoice)
    {
        try {
            $rowPlan = null;
            $rows = $request->input('rows');

            if (is_array($rows) && $rows !== []) {
                $rowPlan = [];

                foreach ($rows as $itemId => $payload) {
                    // نرمال‌سازی ارقام فارسی/جداکننده‌ها — (float) روی ارقام فارسی صفر می‌دهد
                    $am = (float) \Modules\MoadianYarPlus\Support\JalaliDate::latin(
                        str_replace([',', '،', '٬', ' ', '‌'], '', trim((string) (is_array($payload) ? ($payload['am'] ?? 0) : $payload)))
                    );

                    if ($am > 0) {
                        $rowPlan[] = ['item_id' => (int) $itemId, 'am' => $am];
                    }
                }

                if ($rowPlan === []) {
                    return back()->with('toast-error', 'برای برگشت جزئی، تعداد حداقل یک ردیف را وارد کنید؛ اگر همهٔ ردیف‌ها خالی باشند برگشت کامل انجام می‌شود.');
                }
            }

            $result = app(InvoiceService::class)->createReturnForInvoice($invoice, $rowPlan);

            if ($result['ok'] && ($result['invoice'] ?? null) instanceof MoadianInvoice) {
                return redirect()
                    ->route('admin.moadian.invoices.show', $result['invoice']->id)
                    ->with('toast-success', $result['message'] ?? 'پیش‌نویس برگشت ساخته شد.');
            }

            return back()->with('toast-error', 'ساخت برگشت ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('draft', 'خطای کنترلر برگشت صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'ساخت برگشت ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** پیش‌نویس اصلاحیه (ins=2) — نسخهٔ قابل ویرایشِ مرجع */
    public function createCorrection(MoadianInvoice $invoice)
    {
        try {
            $result = app(InvoiceService::class)->createCorrectionForInvoice($invoice);

            if ($result['ok'] && ($result['invoice'] ?? null) instanceof MoadianInvoice) {
                return redirect()
                    ->route('admin.moadian.invoices.show', $result['invoice']->id)
                    ->with('toast-success', $result['message'] ?? 'پیش‌نویس اصلاحیه ساخته شد.');
            }

            return back()->with('toast-error', 'ساخت اصلاحیه ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('draft', 'خطای کنترلر اصلاحیه صورتحساب #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'ساخت اصلاحیه ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** ویرایش ردیف‌های اصلاحیه — بازمحاسبهٔ زنجیرهٔ رسمی */
    public function updateItems(Request $request, MoadianInvoice $invoice)
    {
        try {
            $items = $request->input('items');

            if (! is_array($items) || $items === []) {
                return back()->with('toast-error', 'هیچ تغییری ارسال نشد.');
            }

            $normalized = [];

            foreach ($items as $itemId => $payload) {
                if (! is_array($payload)) {
                    continue;
                }

                $normalized[] = [
                    'item_id' => (int) $itemId,
                    'am'      => $payload['am'] ?? 0,
                    'fee'     => $payload['fee'] ?? 0,
                    'dis'     => $payload['dis'] ?? 0,
                    'vra'     => $payload['vra'] ?? null,
                ];
            }

            $result = app(InvoiceService::class)->updateCorrectionItems($invoice, $normalized);

            if ($result['ok']) {
                return back()->with('toast-success', $result['message'] ?? 'ردیف‌ها ویرایش شد.');
            }

            return back()->with('toast-error', 'ویرایش ناموفق بود: '.($result['message'] ?? 'خطای ناشناخته'));
        } catch (Throwable $e) {
            MoadianLog::record('validate', 'خطای کنترلر ویرایش اصلاحیه #'.$invoice->id.': '.$e->getMessage(), 'error', $invoice->id, $invoice->order_id);

            return back()->with('toast-error', 'ویرایش ردیف‌ها ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /**
     * ارسال دسته‌جمعی — ids[] (حداکثر سقف تنظیمات، پیش‌فرض ۱۵).
     * هر صورتحساب جداگانه ارسال و نتیجه‌اش جمع‌بندی می‌شود؛ شکست یکی ادامهٔ بقیه را نمی‌شکند.
     */
    public function batchSend(Request $request)
    {
        try {
            $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

            if ($ids === []) {
                return back()->with('toast-error', 'هیچ صورتحسابی انتخاب نشده است — با چک‌باکس انتخاب کنید.');
            }

            $limit = max(1, min(50, (int) MoadianSetting::get('batch_send_size', '15')));

            if (count($ids) > $limit) {
                return back()->with('toast-error', 'حداکثر '.$limit.' صورتحساب در هر اجرای دسته‌جمعی قابل ارسال است — انتخاب را کم کنید.');
            }

            $service = app(InvoiceService::class);
            $sent = 0;
            $skipped = 0;
            $failed = 0;
            $firstError = '';

            // ⚠️ فقط صورتحساب‌های محیط فعال — ارسال به نقطهٔ پایانی محیط جاری
            // (سندباکس به سندباکس، عملیاتی به عملیاتی؛ گارد دوم در InvoiceService هم هست)
            foreach (MoadianInvoice::query()
                ->whereIn('id', $ids)
                ->where('environment', MoadianSetting::environment())
                ->get() as $invoice) {
                if (! $invoice->canSend()) {
                    $skipped++;
                    continue;
                }

                $result = $service->sendInvoice($invoice);

                if ($result['ok']) {
                    $sent++;
                } else {
                    $failed++;
                    $firstError = $firstError === '' ? mb_substr((string) ($result['message'] ?? ''), 0, 180) : $firstError;
                }
            }

            $summary = 'ارسال دسته‌جمعی: '.$sent.' تحویل شد';

            if ($skipped > 0) {
                $summary .= ' — '.$skipped.' واجد ارسال نبود';
            }

            if ($failed > 0) {
                $summary .= ' — '.$failed.' ناموفق';
            }

            MoadianLog::record('send', $summary.' ('.count($ids).' انتخاب).', $failed > 0 ? 'warn' : 'success');

            if ($sent === 0 && $failed === 0) {
                return back()->with('toast-info', $summary.' — هیچ صورتحسابی واجد ارسال نبود.');
            }

            if ($failed > 0) {
                return back()->with('toast-error', $summary.' — نخستین خطا: '.$firstError);
            }

            return back()->with('toast-success', $summary.'.');
        } catch (Throwable $e) {
            MoadianLog::record('send', 'خطای ارسال دسته‌جمعی: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'ارسال دسته‌جمعی ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /* ==================== فاز ۳ — صورتحساب دستی / پرینت ==================== */

    /**
     * فرم ساخت صورتحساب دستی — فروش خارج از فروشگاه (حضوری/آفلاین).
     *
     * مقادیر پیش‌فرض از تنظیمات می‌آید تا فرم با رفتار صورتحساب‌های سفارش‌محور
     * یکدست بماند (نوع، نرخ مالیات، روش پرداخت).
     */
    public function createManual()
    {
        return view('moadianyarplus::back.invoices.manual', [
            'goodsCount'           => MoadianGoods::query()->count(),
            'intyDefault'          => MoadianSetting::get('inty_default', '1'),
            'vatDefault'           => MoadianSetting::get('vat_default', '10'),
            'paymentMethodDefault' => MoadianSetting::get('payment_method_default', '5'),
            'environment'          => MoadianSetting::environment(),
        ]);
    }

    /**
     * ذخیرهٔ صورتحساب دستی — نرمال‌سازی ارقام فارسی، حل خریدار و سپس سرویس.
     *
     * منطق خریدار: شمارهٔ اقتصادی پر ⇒ حقوقی (tob=۲ مگر ورودی دیگر) + الزام
     * کد/شناسهٔ ملی؛ شمارهٔ اقتصادی خالی ⇒ حقیقی (tob=۱ مگر ورودی دیگر) + الزام
     * کد/شناسهٔ ملی + کد پستی (قاعدهٔ رسمی اعتبارسنجی داخلی). نوع دوم (inty=۲)
     * اصلاً خریدار ندارد.
     * نرمال‌سازی ارقام فارسی/جداکننده‌ها «قبل از» سرویس انجام می‌شود تا (float)
     * روی ارقام فارسی بی‌صدا صفر نسازد.
     */
    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'inty'               => ['required', 'in:1,2'],
            'tob'                => ['nullable', 'in:1,2,3,4'],
            'tinb'               => ['nullable', 'string', 'max:30'],
            'bid'                => ['nullable', 'string', 'max:30'],
            'bpc'                => ['nullable', 'string', 'max:20'],
            'pmt'                => ['nullable', 'in:1,2,3,4,5,6,7'],
            'trn'                => ['nullable', 'string', 'max:20'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.sstid'      => ['required', 'string', 'regex:/^[0-9]{7,20}$/'],
            'items.*.sstt'       => ['nullable', 'string', 'max:500'],
            // ⚠️ قواعد مقداری «رشته‌ای»‌اند نه numeric — قاعدهٔ numeric لاراول روی
            // is_numeric استوار است و ارقام فارسی/جداکنندهٔ «۱٬۰۰۰» را پیش از رسیدن
            // به نرمال‌ساز رد می‌کند؛ رجکس زیر ارقام فارسی/عربی و جداکننده‌ها را
            // می‌پذیرد و نرمال‌سازی واقعی در ادامه انجام می‌شود.
            'items.*.am'         => ['required', 'string', 'max:25', 'regex:/^[0-9\x{06F0}-\x{06F9}\x{0660}-\x{0669}.,،٬\s\x{200C}]+$/u'],
            'items.*.mu'         => ['nullable', 'regex:/^[0-9]{1,4}$/'],
            'items.*.fee'        => ['required', 'string', 'max:25', 'regex:/^[0-9\x{06F0}-\x{06F9}\x{0660}-\x{0669}.,،٬\s\x{200C}]+$/u'],
            'items.*.dis'        => ['nullable', 'string', 'max:25', 'regex:/^[0-9\x{06F0}-\x{06F9}\x{0660}-\x{0669}.,،٬\s\x{200C}]+$/u'],
            'items.*.vra'        => ['nullable', 'string', 'max:25', 'regex:/^[0-9\x{06F0}-\x{06F9}\x{0660}-\x{0669}.,،٬\s\x{200C}]+$/u'],
            'items.*.product_id' => ['nullable', 'integer'],
        ], [
            'required' => 'فیلد :attribute الزامی است.',
            'in'       => 'مقدار انتخابی برای :attribute معتبر نیست.',
            'string'   => 'فیلد :attribute باید متنی باشد.',
            'numeric'  => 'فیلد :attribute باید عدد باشد.',
            'integer'  => 'فیلد :attribute باید عدد صحیح باشد.',
            'array'    => 'فیلد :attribute باید آرایه باشد.',
            'min'      => ':attribute باید حداقل :min باشد.',
            'max'      => ':attribute نباید بیشتر از :max کاراکتر باشد.',
            'regex'    => 'قالب :attribute معتبر نیست.',
        ], [
            'inty'               => 'نوع صورتحساب',
            'tob'                => 'نوع خریدار',
            'tinb'               => 'شمارهٔ اقتصادی خریدار',
            'bid'                => 'کد/شناسهٔ ملی خریدار',
            'bpc'                => 'کد پستی خریدار',
            'pmt'                => 'روش پرداخت',
            'trn'                => 'شمارهٔ پیگیری پرداخت',
            'items'              => 'ردیف‌های صورتحساب',
            'items.*.sstid'      => 'شناسهٔ کالا/خدمت',
            'items.*.sstt'       => 'شرح کالا/خدمت',
            'items.*.am'         => 'تعداد',
            'items.*.mu'         => 'واحد اندازه‌گیری',
            'items.*.fee'        => 'مبلغ واحد',
            'items.*.dis'        => 'تخفیف',
            'items.*.vra'        => 'نرخ مالیات',
            'items.*.product_id' => 'محصول مرتبط',
        ]);

        try {
            // ⚠️ نرمال‌سازی ارقام فارسی/عربی و جداکننده‌ها — الگوی updateCorrectionItems
            $normalize = fn ($value) => JalaliDate::latin(
                str_replace([',', '،', '٬', ' ', '‌'], '', trim((string) $value))
            );

            $inty = (string) $validated['inty'];

            $items = [];

            foreach (array_values((array) $validated['items']) as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $items[] = [
                    'sstid' => trim((string) ($row['sstid'] ?? '')),
                    'sstt' => trim((string) ($row['sstt'] ?? '')),
                    'am' => (float) ($normalize($row['am'] ?? 0) ?: 0),
                    'mu' => filled($row['mu'] ?? null) ? trim((string) $row['mu']) : null,
                    'fee' => (float) ($normalize($row['fee'] ?? 0) ?: 0),
                    'dis' => (float) ($normalize($row['dis'] ?? 0) ?: 0),
                    'vra' => (float) ($normalize($row['vra'] ?? 0) ?: 0),
                    'product_id' => filled($row['product_id'] ?? null) ? (int) $row['product_id'] : null,
                ];
            }

            if ($items === []) {
                return back()->with('toast-error', 'هیچ ردیفی برای صورتحساب ارسال نشد.');
            }

            /* ─── حل خریدار ─── */
            $tob = null;
            $tinb = null;
            $bid = null;
            $bpc = null;

            if ($inty === '1') {
                $tinb = trim((string) ($validated['tinb'] ?? ''));
                $bid = trim((string) ($validated['bid'] ?? ''));
                $bpc = trim((string) ($validated['bpc'] ?? ''));
                $tobInput = trim((string) ($validated['tob'] ?? ''));

                if ($tinb !== '') {
                    // شمارهٔ اقتصادی ⇒ خریدار حقوقی (tob=۲ مگر ورودی دیگر)
                    $tob = $tobInput !== '' ? $tobInput : '2';

                    if ($bid === '') {
                        return back()->with('toast-error', 'برای خریدار حقوقی، علاوه بر شمارهٔ اقتصادی، «کد/شناسهٔ ملی» نیز الزامی است.');
                    }
                } else {
                    // بدون شمارهٔ اقتصادی ⇒ خریدار حقیقی (tob=۱ مگر ورودی دیگر)
                    $tob = $tobInput !== '' ? $tobInput : '1';

                    if ($bid === '') {
                        return back()->with('toast-error', 'کد/شناسهٔ ملی خریدار برای صورتحساب نوع اول الزامی است.');
                    }

                    // قاعدهٔ رسمی: خریدار بدون شمارهٔ اقتصادی، کد پستی هم لازم دارد
                    if ($bpc === '') {
                        $bpcMessage = $tob === '1'
                            ? 'برای خریدار حقیقی، «کد پستی خریدار» الزامی است.'
                            : 'برای این نوع خریدار بدون شمارهٔ اقتصادی، «کد پستی خریدار» الزامی است.';

                        return back()->with('toast-error', $bpcMessage);
                    }
                }
            }

            // روش پرداخت/شمارهٔ پیگیری — اختیاری؛ پیش‌فرض از تنظیمات در سرویس اعمال می‌شود
            $pmt = ($validated['pmt'] ?? null) !== null ? (string) $validated['pmt'] : null;

            $trn = JalaliDate::latin(str_replace([',', '،', '٬', ' ', '‌'], '', trim((string) ($validated['trn'] ?? ''))));

            if ($trn !== '' && ! preg_match('/^[0-9]{1,14}$/', $trn)) {
                return back()->with('toast-error', 'شمارهٔ پیگیری پرداخت باید فقط رقم و حداکثر ۱۴ نویسه باشد.');
            }

            $result = app(InvoiceService::class)->createManualDraft([
                'inty' => $inty,
                'tob' => $tob,
                'tinb' => $tinb !== '' ? $tinb : null,
                'bid' => $bid !== '' ? $bid : null,
                'bpc' => $bpc !== '' ? $bpc : null,
                'pmt' => $pmt,
                'trn' => $trn !== '' ? $trn : null,
                'items' => $items,
            ]);

            if ($result['ok'] && ($result['invoice'] ?? null) instanceof MoadianInvoice) {
                return redirect()
                    ->route('admin.moadian.invoices.show', $result['invoice']->id)
                    ->with('toast-success', $result['message'] ?? 'پیش‌نویس دستی صورتحساب ساخته شد.');
            }

            return back()->with('toast-error', $result['message'] ?? 'ثبت صورتحساب دستی ناموفق بود.');
        } catch (Throwable $e) {
            MoadianLog::record('draft', 'خطای کنترلر ثبت صورتحساب دستی: '.$e->getMessage(), 'error');

            return back()->with('toast-error', 'ثبت صورتحساب دستی ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** نسخهٔ چاپی صورتحساب — سند مستقل قابل پرینت (بدون قالب پنل) */
    public function print(MoadianInvoice $invoice)
    {
        $invoice->loadMissing('items');

        return view('moadianyarplus::back.invoices.print', ['invoice' => $invoice]);
    }
}
