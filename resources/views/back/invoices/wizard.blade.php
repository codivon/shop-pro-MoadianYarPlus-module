@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'ویزارد صدور گذشته‌نگر مودیان')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.4.0">
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/vendor/persian-datepicker.min.css') }}?v=1.2.0">
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-datepicker.css') }}?v=1.1.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-wand-magic-sparkles"></i></span>
                    <div>
                        <h4 class="my-page-title">ویزارد صدور گذشته‌نگر</h4>
                        <p class="my-page-desc">صدور گروهی پیش‌نویس صورتحساب برای سفارش‌های پرداخت‌شدهٔ بدون صورتحساب — مخصوص فروش‌های پیش از نصب پکیج</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.invoices.index') }}" class="my-btn my-btn--ghost"><i class="fas fa-file-invoice"></i> صورتحساب‌ها</a>
                </div>
            </div>

            @if (!$moadianOn)
                <div class="my-alert my-alert--warn"><i class="fas fa-triangle-exclamation"></i> پکیج مودیان‌یار پلاس غیرفعال است — ویزارد کار نمی‌کند. <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">فعال‌سازی</a></div>
            @endif

            @if (session('toast-success'))
                <div class="my-alert my-alert--success"><i class="fas fa-circle-check"></i>{{ session('toast-success') }}</div>
            @endif
            @if (session('toast-error'))
                <div class="my-alert my-alert--danger"><i class="fas fa-circle-xmark"></i>{{ session('toast-error') }}</div>
            @endif
            @if (session('toast-info'))
                <div class="my-alert my-alert--info"><i class="fas fa-circle-info"></i>{{ session('toast-info') }}</div>
            @endif

            <div class="my-alert my-alert--info">
                <i class="fas fa-circle-info"></i>
                <span>
                    این ویزارد برای فروش‌های گذشته سفارش‌های پرداخت‌شده را یک‌جا فهرست و گروهی «پیش‌نویس» می‌سازد.
                    <strong>تاریخ صدور هر صورتحساب = امروز</strong> (قاعدهٔ رسمی — تاریخ سفارش تکرار نمی‌شود) و مهلت ۷ روزهٔ ارسال از همین تاریخ شمرده می‌شود.
                    محیط فعال: <strong>{{ $environment === 'live' ? 'عملیاتی' : 'سندباکس' }}</strong> — هیچ ارسالی خودکار نیست؛ ارسال از صفحهٔ صورتحساب‌ها انجام می‌شود.
                </span>
            </div>

            {{-- گام‌ها --}}
            <div class="my-card" style="padding: 14px 16px;">
                <div style="display: flex; flex-wrap: wrap; gap: 14px; align-items: center; font-size: 12.5px;">
                    <span class="my-badge my-badge--violet">گام ۱</span><span>فیلتر و انتخاب سفارش‌ها با چک‌باکس</span>
                    <i class="fas fa-chevron-left" style="opacity: .4; font-size: 11px;"></i>
                    <span class="my-badge my-badge--violet">گام ۲</span><span>پیش‌بررسی قواعد {{ $aiAvailable ? 'و مشاورهٔ هوش مصنوعی' : '(بدون AI — پکیج هوش مصنوعی غیرفعال)' }}</span>
                    <i class="fas fa-chevron-left" style="opacity: .4; font-size: 11px;"></i>
                    <span class="my-badge my-badge--violet">گام ۳</span><span>ساخت گروهی پیش‌نویس و ارسال آگاهانه از صفحهٔ صورتحساب‌ها</span>
                </div>
            </div>

            {{-- فیلترها --}}
            <form method="GET" action="{{ route('admin.moadian.invoices.wizard') }}" class="my-filter">
                <input type="number" name="order_id" placeholder="شمارهٔ سفارش" class="my-input my-input--sm" value="{{ request('order_id') }}" style="width: 130px;">
                <span class="my-date-range">
                    <input type="text" name="j_from" value="{{ $jFrom }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="از تاریخ">
                    <span class="my-date-sep">تا</span>
                    <input type="text" name="j_to" value="{{ $jTo }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="تا تاریخ">
                </span>
                <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-filter"></i> اعمال</button>
            </form>

            {{-- نوار صدور گروهی + پیش‌بررسی --}}
            <form method="POST" action="{{ route('admin.moadian.invoices.wizard-create') }}" id="my-wizard-create">
                @csrf
                <div class="my-inline-form" style="padding: 10px 14px; border: 1px solid var(--my-line, #e5e7eb); border-radius: 10px 10px 0 0;">
                    <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                        <input type="checkbox" data-batch-all aria-label="انتخاب همهٔ سفارش‌های صفحه">
                        <span style="font-size: 12.5px; font-weight: 700;">انتخاب همهٔ صفحه</span>
                    </label>
                    <button type="button" id="my-precheck-btn" class="my-btn my-btn--ghost my-btn--sm" title="جمع‌بندی قواعد {{ $aiAvailable ? 'و مشاورهٔ هوش مصنوعی' : '' }} برای سفارش‌های انتخاب‌شده">
                        <i class="fas fa-clipboard-check"></i> پیش‌بررسی انتخاب‌شده‌ها
                    </button>
                    <button type="submit" class="my-btn my-btn--primary my-btn--sm" title="ساخت گروهی پیش‌نویس صورتحساب — بدون ارسال">
                        <i class="fas fa-file-circle-plus"></i> ساخت پیش‌نویس گروهی
                    </button>
                    <span style="font-size: 11.5px; color: var(--my-muted, #6b7280);">حداکثر {{ JalaliDate::fa($batchCap) }} سفارش در هر اجرا — پیش‌نویس تکراری ساخته نمی‌شود</span>
                </div>
            </form>

            {{-- نتیجهٔ پیش‌بررسی --}}
            <div id="my-precheck-panel" hidden style="border: 1px solid var(--my-line, #e5e7eb); border-top: none; border-radius: 0 0 10px 10px; padding: 14px 16px; margin-bottom: 16px;">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                    <strong style="font-size: 13px;">نتیجهٔ پیش‌بررسی</strong>
                    <span id="my-precheck-ai-badge" class="my-badge my-badge--violet" hidden>مشاورهٔ هوش مصنوعی</span>
                    <span id="my-precheck-busy" class="my-badge my-badge--muted" hidden>در حال بررسی…</span>
                </div>
                <ul id="my-precheck-summary" style="margin: 0; padding: 0 18px 0 0; font-size: 12.5px; line-height: 2; list-style: disc;"></ul>
                <div id="my-precheck-ai" hidden style="margin-top: 10px; padding: 10px 12px; background: var(--my-violet-50, #f5f3ff); border-radius: 8px; font-size: 12.5px; line-height: 1.9; white-space: pre-wrap;"></div>
                <div id="my-precheck-message" hidden style="margin-top: 10px; font-size: 12.5px;"></div>
            </div>

            {{-- جدول سفارش‌ها --}}
            <div class="my-card">
                @if ($orders->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> سفارش پرداخت‌شدهٔ بدون صورتحساب یافت نشد — همهٔ سفارش‌های این بازه صورتحساب دارند یا سفارشی در این بازه ثبت نشده است.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr>
                                    <th style="width: 34px;"><input type="checkbox" data-batch-all form="my-wizard-create" aria-label="انتخاب همه" title="انتخاب همه"></th>
                                    <th>سفارش</th><th>تاریخ ثبت</th><th>خریدار</th><th>ردیف‌ها</th><th>مبلغ کل</th><th>نکته‌های کیفیت داده</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    @php $myFlag = $flags[$order->id] ?? []; @endphp
                                    <tr>
                                        <td>
                                            <input type="checkbox" name="ids[]" value="{{ $order->id }}" form="my-wizard-create" data-batch-id aria-label="انتخاب سفارش {{ $order->id }} برای صدور گروهی">
                                        </td>
                                        <td>
                                            @if (Route::has('np.orders.show'))
                                                <a href="{{ route('np.orders.show', $order->id) }}" target="_blank" class="my-link">#{{ JalaliDate::fa($order->id) }}</a>
                                            @else
                                                #{{ JalaliDate::fa($order->id) }}
                                            @endif
                                        </td>
                                        <td>{{ $order->created_at ? JalaliDate::dateTime($order->created_at) : '—' }}</td>
                                        <td>{{ $order->user?->fullname ?? $order->user?->username ?? 'میهمان' }}</td>
                                        <td>{{ JalaliDate::fa($order->items->count()) }}</td>
                                        <td>{{ number_format((int) $order->price) }}</td>
                                        <td>
                                            <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                                @if (!empty($myFlag['empty_items']))
                                                    <span class="my-badge my-badge--danger" title="این سفارش ردیف قابل صورتحساب ندارد و صدورش ناموفق می‌ماند">بدون ردیف قابل صورتحساب</span>
                                                @elseif (!empty($myFlag['zero_payable']))
                                                    <span class="my-badge my-badge--warn" title="مبلغ قابل صورتحساب صفر است — صدور معنا ندارد">مبلغ صفر</span>
                                                @endif
                                                @if (!empty($myFlag['unmapped_count']))
                                                    <span class="my-badge my-badge--warn" title="این ردیف‌ها با شناسهٔ کالای جایگزین ثبت می‌شوند — از صفحهٔ ماپینگ کالا درست‌تر کنید">{{ JalaliDate::fa($myFlag['unmapped_count']) }} کالا بدون ماپینگ</span>
                                                @endif
                                                @if (!empty($myFlag['refunded']))
                                                    <span class="my-badge my-badge--info" title="بازگشت وجه از مبلغ ردیف‌ها کسر می‌شود">شامل بازگشت وجه</span>
                                                @endif
                                                @if (!empty($myFlag['buyer_missing']))
                                                    <span class="my-badge my-badge--muted" title="برای صورتحساب نوع ۱، کد ملی و کد پستی خریدار هر دو لازم است — یا در پروفایل/سفارش تکمیل کنید یا نوع ۲ صادر کنید">کد ملی یا کد پستی خریدار ناقص</span>
                                                @endif
                                                @if (!empty($myFlag['no_tracking']))
                                                    <span class="my-badge my-badge--muted" title="شمارهٔ پیگیری معتبر نیست — بدون ردیف پرداخت ثبت می‌شود">بدون پیگیری پرداخت</span>
                                                @endif
                                                @if (empty($myFlag['empty_items']) && empty($myFlag['zero_payable']) && empty($myFlag['unmapped_count']) && empty($myFlag['refunded']) && empty($myFlag['buyer_missing']) && empty($myFlag['no_tracking']))
                                                    <span class="my-badge my-badge--ok">بدون نکتهٔ خاص</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-paginate">{{ $orders->links() }}</div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')

    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
    <script src="{{ module_asset('MoadianYarPlus', 'js/vendor/jquery.min.js') }}?v=3.7.1"></script>
    <script src="{{ module_asset('MoadianYarPlus', 'js/vendor/persian-date.min.js') }}?v=1.1.0"></script>
    <script src="{{ module_asset('MoadianYarPlus', 'js/vendor/persian-datepicker.min.js') }}?v=1.2.0"></script>
    <script src="{{ module_asset('MoadianYarPlus', 'js/my-pickers.js') }}?v=1.1.0"></script>
    <script>
    (function () {
        'use strict';

        var scope = document.querySelector('.my-scope');

        if (!scope) return;

        var createForm = document.getElementById('my-wizard-create');
        var panel = document.getElementById('my-precheck-panel');
        var summaryList = document.getElementById('my-precheck-summary');
        var aiBox = document.getElementById('my-precheck-ai');
        var aiBadge = document.getElementById('my-precheck-ai-badge');
        var busyBadge = document.getElementById('my-precheck-busy');
        var messageBox = document.getElementById('my-precheck-message');
        var precheckBtn = document.getElementById('my-precheck-btn');

        function pickedIds() {
            var ids = [];

            scope.querySelectorAll('[data-batch-id]:checked').forEach(function (cb) {
                if (cb.value) { ids.push(cb.value); }
            });

            return ids;
        }

        function csrfToken() {
            var meta = document.querySelector('meta[name="csrf-token"]');

            if (meta && meta.getAttribute('content')) {
                return meta.getAttribute('content');
            }

            var hidden = createForm ? createForm.querySelector('input[name="_token"]') : null;

            return hidden ? hidden.value : '';
        }

        function showPanel() {
            if (panel) { panel.hidden = false; }
        }

        // انتخاب همهٔ چک‌باکس‌های دسته — دو کلید بالای جدول و سرستون
        scope.querySelectorAll('[data-batch-all]').forEach(function (master) {
            master.addEventListener('change', function () {
                scope.querySelectorAll('[data-batch-id]').forEach(function (cb) {
                    cb.checked = master.checked;
                });
                scope.querySelectorAll('[data-batch-all]').forEach(function (m) {
                    if (m !== master) m.checked = master.checked;
                });
            });
        });

        // صدور گروهی — گارد انتخاب خالی + تأیید
        if (createForm) {
            createForm.addEventListener('submit', function (e) {
                var picked = pickedIds().length;

                if (picked === 0) {
                    e.preventDefault();
                    alert('ابتدا سفارش‌ها را با چک‌باکس انتخاب کنید.');
                    return;
                }

                if (!window.confirm('برای ' + picked + ' سفارش پیش‌نویس صورتحساب ساخته شود؟\n(تاریخ صدور امروز ثبت می‌شود — ارسال جداگانه از صفحهٔ صورتحساب‌ها انجام خواهد شد)')) {
                    e.preventDefault();
                }
            });
        }

        // پیش‌بررسی گروهی — AJAX
        if (precheckBtn) {
            precheckBtn.addEventListener('click', function () {
                var ids = pickedIds();

                if (ids.length === 0) {
                    alert('ابتدا سفارش‌ها را با چک‌باکس انتخاب کنید.');
                    return;
                }

                if (precheckBtn) { precheckBtn.disabled = true; }
                if (busyBadge) { busyBadge.hidden = false; }
                if (summaryList) { summaryList.innerHTML = ''; }
                if (aiBox) { aiBox.hidden = true; aiBox.textContent = ''; }
                if (aiBadge) { aiBadge.hidden = true; }
                if (messageBox) { messageBox.hidden = true; messageBox.textContent = ''; }
                showPanel();

                var body = new FormData();

                ids.forEach(function (id) { body.append('ids[]', id); });

                fetch('{{ route("admin.moadian.invoices.wizard-precheck") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: body
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (busyBadge) { busyBadge.hidden = true; }
                    if (precheckBtn) { precheckBtn.disabled = false; }

                    if (!data || !data.ok) {
                        if (messageBox) {
                            messageBox.textContent = String((data && data.message) || 'پیش‌بررسی انجام نشد — دوباره تلاش کنید.');
                            messageBox.hidden = false;
                        }

                        return;
                    }

                    if (summaryList) {
                        (data.summary || []).forEach(function (line) {
                            var li = document.createElement('li');
                            li.textContent = String(line);
                            summaryList.appendChild(li);
                        });
                    }

                    if (data.ai && aiBox) {
                        aiBox.textContent = String(data.ai);
                        aiBox.hidden = false;
                        if (aiBadge) { aiBadge.hidden = false; }
                    }
                })
                .catch(function () {
                    if (busyBadge) { busyBadge.hidden = true; }
                    if (precheckBtn) { precheckBtn.disabled = false; }

                    if (messageBox) {
                        messageBox.textContent = 'خطا در ارتباط با سرور — دوباره تلاش کنید.';
                        messageBox.hidden = false;
                    }
                });
            });
        }
    })();
    </script>
@endpush
