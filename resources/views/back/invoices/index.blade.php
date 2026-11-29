@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
    use Modules\MoadianYarPlus\Models\MoadianInvoice;
@endphp

@section('title', 'صورتحساب‌های الکترونیکی مودیان')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=2.0.0">
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/vendor/persian-datepicker.min.css') }}?v=1.2.0">
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-datepicker.css') }}?v=1.2.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-file-invoice"></i></span>
                    <div>
                        <h4 class="my-page-title">صورتحساب‌های الکترونیکی</h4>
                        <p class="my-page-desc">اعتبارسنجی، ارسال، استعلام، برگشت از فروش، اصلاحیه و ابطال — مهلت قانونی ارسال از تاریخ صدور</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.invoices.wizard') }}" class="my-btn my-btn--ghost my-btn--sm" title="صدور گروهی پیش‌نویس برای سفارش‌های پرداخت‌شدهٔ بدون صورتحساب (فروش‌های پیش از نصب پکیج)"><i class="fas fa-wand-magic-sparkles"></i> ویزارد فروش گذشته</a>
                    <a href="{{ route('admin.moadian.invoices.manual') }}" class="my-btn my-btn--primary" title="صدور صورتحساب برای فروش حضوری یا پایانه"><i class="fas fa-pen-to-square"></i> صدور دستی</a>
                    <form method="POST" action="{{ route('admin.moadian.invoices.store') }}" class="my-inline-form" title="ساخت پیش‌نویس صورتحساب برای یک سفارش پرداخت‌شده">
                        @csrf
                        <input type="number" name="order_id" min="1" placeholder="شمارهٔ سفارش" class="my-input my-input--sm" style="width: 130px;" required>
                        <button type="submit" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-plus"></i> پیش‌نویس دستی</button>
                    </form>
                    <form method="POST" action="{{ route('admin.moadian.invoices.poll') }}" class="my-inline-form">
                        @csrf
                        <button type="submit" class="my-btn my-btn--ghost"><i class="fas fa-rotate-right"></i> استعلام انبوه در انتظار نتیجه</button>
                    </form>
                </div>
            </div>

            @if (!$moadianOn)
                <div class="my-alert my-alert--warn"><i class="fas fa-triangle-exclamation"></i> پکیج مودیان‌یار غیرفعال است — ارسال و اعتبارسنجی کار نمی‌کند. <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">فعال‌سازی</a></div>
            @elseif (!$autoSendOn)
                <div class="my-alert my-alert--info"><i class="fas fa-circle-info"></i> ارسال خودکار خاموش است — صورتحساب‌ها را با دکمهٔ «ارسال» دستی یا ارسال دسته‌جمعی بفرستید.</div>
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

            {{-- فیلترها — بازهٔ تاریخ شمسی با تاریخ‌گیر --}}
            <form method="GET" action="{{ route('admin.moadian.invoices.index') }}" class="my-filter">
                <select name="status" class="my-input my-input--sm">
                    <option value="">همهٔ وضعیت‌ها</option>
                    @foreach ($statusLabels as $key => $title)
                        <option value="{{ $key }}" @if (($statusFilter ?? '') === $key) selected @endif>{{ $title }}</option>
                    @endforeach
                </select>
                <select name="environment" class="my-input my-input--sm">
                    <option value="">همهٔ محیط‌ها</option>
                    <option value="sandbox" @if (($environmentFilter ?? '') === 'sandbox') selected @endif>سندباکس</option>
                    <option value="live" @if (($environmentFilter ?? '') === 'live') selected @endif>عملیاتی</option>
                </select>
                <input type="number" name="order_id" placeholder="شمارهٔ سفارش" class="my-input my-input--sm" value="{{ request('order_id') }}">
                <span class="my-date-range">
                    <input type="text" name="j_from" value="{{ $jFrom }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="از تاریخ">
                    <span class="my-date-sep">تا</span>
                    <input type="text" name="j_to" value="{{ $jTo }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="تا تاریخ">
                </span>
                <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-filter"></i> اعمال</button>
            </form>

            {{-- جدول صورتحساب‌ها + ارسال دسته‌جمعی --}}
            <div class="my-card">
                @if ($invoices->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> صورتحسابی یافت نشد — با پرداخت سفارش (یا ثبت دستی) پیش‌نویس ساخته می‌شود.</div>
                @else
                    {{-- بار دسته‌جمعی — فرم مستقل (جدول خارج از فرم است تا فرم‌های ردیف‌ها
                         تو در تو نشوند؛ چک‌باکس‌ها با form="my-batch-form" به این فرم وصله‌اند) --}}
                    <form method="POST" action="{{ route('admin.moadian.invoices.batch-send') }}" id="my-batch-form">
                        @csrf
                        <div class="my-inline-form" style="padding: 10px 14px; border-bottom: 1px solid var(--my-line, #e5e7eb);">
                            <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                                <input type="checkbox" data-batch-all aria-label="انتخاب همهٔ صورتحساب‌های صفحه">
                                <span style="font-size: 12.5px; font-weight: 700;">انتخاب همهٔ صفحه</span>
                            </label>
                            <button type="submit" class="my-btn my-btn--primary my-btn--sm" title="ارسال هم‌زمان صورتحساب‌های انتخاب‌شدهٔ واجد شرایط">
                                <i class="fas fa-paper-plane"></i> ارسال دسته‌جمعی انتخاب‌شده‌ها
                            </button>
                            <span style="font-size: 11.5px; color: var(--my-muted, #6b7280);">پیش‌نویس/اعتبارسنجی‌شده/در صف/رد‌شدهٔ محیط فعال و داخل مهلت ارسال می‌شوند</span>
                        </div>
                    </form>
                    <div class="my-table-wrap">
                            <table class="my-table">
                                <thead>
                                    <tr>
                                        <th style="width: 34px;"><input type="checkbox" data-batch-all form="my-batch-form" aria-label="انتخاب همه" title="انتخاب همه"></th>
                                        <th>ID</th><th>سفارش</th><th>نوع</th><th>موضوع</th><th>مجموع</th><th>وضعیت</th><th>محیط</th><th>مهلت</th><th>تاریخ</th><th>عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invoices as $row)
                                        <tr>
                                            <td>
                                                @if (in_array($row->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_QUEUED, MoadianInvoice::STATUS_FAILED], true) && $row->isWithinDeadline())
                                                    <input type="checkbox" name="ids[]" value="{{ $row->id }}" form="my-batch-form" data-batch-id aria-label="انتخاب صورتحساب {{ $row->id }} برای ارسال دسته‌جمعی">
                                                @endif
                                            </td>
                                            <td><a href="{{ route('admin.moadian.invoices.show', $row) }}" class="my-link">{{ $row->id }}</a></td>
                                            <td>
                                                @if ($row->order_id)
                                                    <a href="{{ Route::has('np.orders.show') && $row->order_id ? route('np.orders.show', $row->order_id) : '#' }}" target="_blank">#{{ $row->order_id }}</a>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ MoadianInvoice::INTY_LABELS[$row->inty] ?? $row->inty }}</td>
                                            <td>{{ MoadianInvoice::INS_LABELS[$row->ins] ?? $row->ins }}</td>
                                            <td>{{ number_format($row->tbill) }}</td>
                                            <td><span class="my-badge my-badge--{{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                                            <td><span class="my-badge {{ $row->environment === 'live' ? 'my-badge--ok' : 'my-badge--info' }}">{{ $row->environment === 'live' ? 'عملیاتی' : 'سندباکس' }}</span></td>
                                            <td>
                                                @php $myLevel = $row->deadlineLevel(); $myDays = $row->deadlineDaysLeft(); @endphp
                                                @if ($myLevel === 'danger')
                                                    <span class="my-badge my-badge--danger" title="مهلت قانونی ارسال گذشته — فوراً بررسی کنید">مهلت تمام</span>
                                                @elseif ($myLevel === 'warn')
                                                    <span class="my-badge my-badge--warn" title="نزدیک پایان مهلت">{{ JalaliDate::fa($myDays) }} روز</span>
                                                @elseif (in_array($row->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_FAILED], true) && $myDays !== null)
                                                    <span class="my-badge my-badge--muted">{{ JalaliDate::fa($myDays) }} روز</span>
                                                @else
                                                    —
                                                @endif
                                            </td>
                                            <td>{{ $row->created_at ? JalaliDate::dateTime($row->created_at) : '—' }}</td>
                                            <td>
                                                <div class="my-row-actions">
                                                    @php $myShowUrl = route('admin.moadian.invoices.show', $row); @endphp
                                                    <a href="{{ $myShowUrl }}" class="my-btn my-btn--ghost my-btn--xs" title="مشاهده"><i class="fas fa-eye"></i></a>

                                                    <form method="POST" action="{{ route('admin.moadian.invoices.validate', $row) }}" onsubmit="return confirm('اعتبارسنجی قواعد رسمی برای صورتحساب #{{ $row->id }} انجام شود؟')">
                                                        @csrf
                                                        <button type="submit" class="my-btn my-btn--ghost my-btn--xs" title="اعتبارسنجی"><i class="fas fa-clipboard-check"></i></button>
                                                    </form>

                                                    @if ($row->canSend())
                                                        <form method="POST" action="{{ route('admin.moadian.invoices.send', $row) }}" onsubmit="return confirm('صورتحساب #{{ $row->id }} به سامانه مودیان ارسال شود؟ این عملیات اثر مالیاتی دارد.')">
                                                            @csrf
                                                            <button type="submit" class="my-btn my-btn--primary my-btn--xs" title="ارسال"><i class="fas fa-paper-plane"></i></button>
                                                        </form>
                                                    @endif

                                                    @if ($row->status === MoadianInvoice::STATUS_PENDING)
                                                        <form method="POST" action="{{ route('admin.moadian.invoices.inquire', $row) }}" onsubmit="return confirm('وضعیت صورتحساب #{{ $row->id }} از سامانه استعلام شود؟')">
                                                            @csrf
                                                            <button type="submit" class="my-btn my-btn--ghost my-btn--xs" title="استعلام"><i class="fas fa-magnifying-glass"></i></button>
                                                        </form>
                                                    @endif

                                                    @if ($row->canCancel())
                                                        <form method="POST" action="{{ route('admin.moadian.invoices.cancel', $row) }}" onsubmit="return confirm('صورتحساب ابطالی برای #{{ $row->id }} صادر شود؟ این عملیات بازگشت‌پذیر نیست.')">
                                                            @csrf
                                                            <button type="submit" class="my-btn my-btn--danger my-btn--xs" title="ابطال"><i class="fas fa-ban"></i></button>
                                                        </form>
                                                    @endif

                                                    @if (in_array($row->status, [MoadianInvoice::STATUS_DRAFT, MoadianInvoice::STATUS_VALIDATED], true))
                                                        <form method="POST" action="{{ route('admin.moadian.invoices.queue', $row) }}" onsubmit="return confirm('صورتحساب #{{ $row->id }} به صف ارسال خودکار اضافه شود؟')">
                                                            @csrf
                                                            <button type="submit" class="my-btn my-btn--amber my-btn--xs" title="افزودن به صف"><i class="fas fa-list-check"></i></button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    <div class="my-paginate">{{ $invoices->links() }}</div>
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

        // انتخاب همهٔ چک‌باکس‌های دسته — دو کلید بالای جدول و سرستون
        scope.querySelectorAll('[data-batch-all]').forEach(function (master) {
            master.addEventListener('change', function () {
                scope.querySelectorAll('[data-batch-id]').forEach(function (cb) {
                    cb.checked = master.checked;
                });
                // هم‌گام‌سازی کلیدهای «انتخاب همه» با هم
                scope.querySelectorAll('[data-batch-all]').forEach(function (m) {
                    if (m !== master) m.checked = master.checked;
                });
            });
        });

        // ارسال دسته‌جمعی با تأیید
        var batchForm = document.getElementById('my-batch-form');

        if (batchForm) {
            batchForm.addEventListener('submit', function (e) {
                var picked = batchForm.querySelectorAll('[data-batch-id]:checked').length;

                if (picked === 0) {
                    e.preventDefault();
                    alert('ابتدا صورتحساب‌ها را با چک‌باکس انتخاب کنید.');
                    return;
                }

                if (!window.confirm('ارسال ' + picked + ' صورتحساب به سامانه مودیان؟ این عملیات اثر مالیاتی دارد.')) {
                    e.preventDefault();
                }
            });
        }
    })();
    </script>
@endpush
