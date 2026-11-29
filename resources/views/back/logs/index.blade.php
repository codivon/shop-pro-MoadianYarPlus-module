@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'گزارش اجراهای مودیان‌یار')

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
                    <span class="my-page-icon"><i class="fas fa-list-check"></i></span>
                    <div>
                        <h4 class="my-page-title">گزارش اجراها</h4>
                        <p class="my-page-desc">تمام عملیات پکیج — ارسال، استعلام، ابطال، ایمپورت و خطاهای سامانه مودیان</p>
                    </div>
                </div>
            </div>

            {{-- فیلترها --}}
            <form method="GET" action="{{ route('admin.moadian.logs.index') }}" class="my-filter">
                <select name="action" class="my-input my-input--sm">
                    <option value="">همهٔ عملیات</option>
                    @foreach ($actions as $key => $title)
                        <option value="{{ $key }}" @if (($actionFilter ?? '') === $key || (!$actionFilter && request('action') === $key)) selected @endif>{{ $title }}</option>
                    @endforeach
                </select>
                <select name="level" class="my-input my-input--sm">
                    <option value="">همهٔ سطوح</option>
                    <option value="info" @if (($levelFilter ?? '') === 'info') selected @endif>اطلاع</option>
                    <option value="success" @if (($levelFilter ?? '') === 'success') selected @endif>موفق</option>
                    <option value="warn" @if (($levelFilter ?? '') === 'warn') selected @endif>هشدار</option>
                    <option value="error" @if (($levelFilter ?? '') === 'error') selected @endif>خطا</option>
                </select>
                <span class="my-date-range">
                    <input type="text" name="j_from" value="{{ $jFrom }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="از تاریخ">
                    <span class="my-date-sep">تا</span>
                    <input type="text" name="j_to" value="{{ $jTo }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 110px;" placeholder="تا تاریخ">
                </span>
                <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-filter"></i> اعمال</button>
            </form>

            <div class="my-card">
                @if ($logs->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> گزارشی یافت نشد.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>ID</th><th>عملیات</th><th>سطح</th><th>محیط</th><th>پیام</th><th>سفارش / صورتحساب</th><th>جزئیات</th><th>زمان</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr>
                                        <td>{{ $log->id }}</td>
                                        <td><span class="my-badge my-badge--muted">{{ $log->action }}</span></td>
                                        <td><span class="my-badge my-badge--level-{{ $log->level }}">{{ ['info' => 'اطلاع', 'success' => 'موفق', 'warn' => 'هشدار', 'error' => 'خطا'][$log->level] ?? $log->level }}</span></td>
                                        <td>{{ $log->environment ?: '—' }}</td>
                                        <td class="my-table__error">{{ \Illuminate\Support\Str::limit($log->message, 80) ?: '—' }}</td>
                                        <td>
                                            @if ($log->order_id)
                                                <a href="{{ Route::has('np.orders.show') && $log->order_id ? route('np.orders.show', $log->order_id) : '#' }}" target="_blank">#{{ $log->order_id }}</a>
                                            @else
                                                —
                                            @endif
                                            @if ($log->moadian_yar_plus_invoice_id)
                                                / <a href="{{ route('admin.moadian.invoices.show', $log->moadian_yar_plus_invoice_id) }}" class="my-link">صورتحساب {{ JalaliDate::fa($log->moadian_yar_plus_invoice_id) }}</a>
                                            @endif
                                        </td>
                                        <td class="my-table__error">
                                            @if ($log->context)
                                                <details class="my-details">
                                                    <summary>نمایش context</summary>
                                                    <div class="my-details__body">
                                                        <pre class="my-pre">{{ json_encode($log->context, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    </div>
                                                </details>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>{{ $log->created_at ? JalaliDate::dateTime($log->created_at) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-paginate">{{ $logs->links() }}</div>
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
@endpush
