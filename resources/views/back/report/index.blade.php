@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
    use Modules\MoadianYarPlus\Models\MoadianInvoice;
@endphp

@section('title', 'گزارش مالیاتی شمسی')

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
                    <span class="my-page-icon"><i class="fas fa-chart-column"></i></span>
                    <div>
                        <h4 class="my-page-title">گزارش مالیاتی شمسی</h4>
                        <p class="my-page-desc">خلاصهٔ دوره برای اظهارنامه — مبدأ دوره تاریخ صدور صورتحساب (مبنای تهران)</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.report.export', $exportQuery ?: []) }}"
                       class="my-btn my-btn--ghost"
                       onclick="return confirm('خروجی CSV صورتحساب‌های ثبت‌موفق این دوره دانلود شود؟')">
                        <i class="fas fa-file-csv"></i> خروجی CSV
                    </a>
                </div>
            </div>

            @if (session('toast-success'))
                <div class="my-alert my-alert--success"><i class="fas fa-circle-check"></i>{{ session('toast-success') }}</div>
            @endif
            @if (session('toast-error'))
                <div class="my-alert my-alert--danger"><i class="fas fa-circle-xmark"></i>{{ session('toast-error') }}</div>
            @endif

            {{-- ═══════════ انتخاب دوره ═══════════ --}}
            <div class="my-card">
                <form method="GET" action="{{ route('admin.moadian.report') }}">
                    <div class="my-inline-form" style="padding: 4px 0; flex-wrap: wrap;">
                        <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                            <input type="radio" name="period_type" value="month" {{ ($periodType ?? 'month') !== 'range' ? 'checked' : '' }} onchange="document.getElementById('my-month-row').style.display='';document.getElementById('my-range-row').style.display='none';">
                            <span style="font-weight: 700; font-size: 13px;">ماه شمسی</span>
                        </label>
                        <label class="my-inline-form" style="gap: 6px; cursor: pointer;">
                            <input type="radio" name="period_type" value="range" {{ ($periodType ?? 'month') === 'range' ? 'checked' : '' }} onchange="document.getElementById('my-month-row').style.display='none';document.getElementById('my-range-row').style.display='';">
                            <span style="font-weight: 700; font-size: 13px;">بازهٔ دلخواه</span>
                        </label>
                    </div>

                    <div id="my-month-row" class="my-inline-form" style="padding: 4px 0; flex-wrap: wrap; {{ ($periodType ?? 'month') === 'range' ? 'display:none;' : '' }}">
                        <input type="text" name="j_month" id="my-j-month" value="{{ $jMonthDate }}" data-pdp dir="ltr"
                               class="my-input my-input--sm my-mono" style="width: 150px;"
                               placeholder="هر روزی از ماه — مثلاً {{ JalaliDate::date(now('Asia/Tehran')) }}"
                               title="هر روزی از ماه شمسی را انتخاب کنید — همان ماه گزارش می‌شود">
                        <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-chart-column"></i> نمایش گزارش ماه</button>
                    </div>

                    <div id="my-range-row" class="my-inline-form" style="padding: 4px 0; flex-wrap: wrap; {{ ($periodType ?? 'month') === 'range' ? '' : 'display:none;' }}">
                        <span class="my-date-range">
                            <input type="text" name="j_from" value="{{ $jFrom }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 120px;" placeholder="از تاریخ">
                            <span class="my-date-sep">تا</span>
                            <input type="text" name="j_to" value="{{ $jTo }}" data-pdp dir="ltr" class="my-input my-input--sm my-mono" style="width: 120px;" placeholder="تا تاریخ">
                        </span>
                        <button type="submit" class="my-btn my-btn--primary my-btn--sm"><i class="fas fa-chart-column"></i> نمایش گزارش بازه</button>
                    </div>
                </form>
            </div>

            {{-- ═══════════ عنوان دوره ═══════════ --}}
            <div class="my-alert my-alert--info" style="margin-top: 14px;">
                <i class="fas fa-calendar-day"></i>
                دورهٔ گزارش: <b>{{ $periodTitle }}</b> — محیط <b>{{ $environment === 'live' ? 'عملیاتی' : 'سندباکس' }}</b>
            </div>

            {{-- ═══════════ کارت‌های خلاصه ═══════════ --}}
            @php
                $mySuccessCount = (int) ($statusCounts[MoadianInvoice::STATUS_SUCCESS] ?? 0);
                $myPendingCount = (int) ($statusCounts[MoadianInvoice::STATUS_PENDING] ?? 0);
                $myFailedCount  = (int) ($statusCounts[MoadianInvoice::STATUS_FAILED] ?? 0);
                $myCancelledCount = (int) ($statusCounts[MoadianInvoice::STATUS_CANCELLED] ?? 0);
            @endphp
            <div class="my-grid my-grid--2" style="margin-top: 14px;">
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-coins"></i></span>
                        <div>
                            <h5 class="my-card__title">جمع‌بندی مالیاتی دوره (فقط ثبت‌موفق‌ها)</h5>
                            <p class="my-card__desc">ستون‌های سرصورتحساب طبق دستورالعمل — مبنای اظهارنامهٔ ارزش افزوده</p>
                        </div>
                    </div>
                    <div class="my-kv">
                        <div class="my-kv__row"><span>تعداد صورتحساب ثبت‌موفق</span><b>{{ JalaliDate::fa(number_format($totals->invoices ?? 0)) }}</b></div>
                        <div class="my-kv__row"><span>جمع بهای ناخالص (tprdis)</span><b>{{ number_format($totals->tprdis ?? 0) }} ریال</b></div>
                        <div class="my-kv__row"><span>جمع تخفیف (tdis)</span><b>{{ number_format($totals->tdis ?? 0) }} ریال</b></div>
                        <div class="my-kv__row"><span>جمع بهای پس از تخفیف (tadis)</span><b>{{ number_format($totals->tadis ?? 0) }} ریال</b></div>
                        <div class="my-kv__row"><span>جمع مالیات و عوارض ارزش افزوده (tvam)</span><b>{{ number_format($totals->tvam ?? 0) }} ریال</b></div>
                        <div class="my-kv__row"><span>سایر مالیات و عوارض (todam)</span><b>{{ number_format($totals->todam ?? 0) }} ریال</b></div>
                        <div class="my-kv__row"><span>مجموع صورتحساب‌های دوره (tbill)</span><b>{{ number_format($totals->tbill ?? 0) }} ریال</b></div>
                    </div>

                    {{-- مبالغ خالص اظهارنامه — برگشت‌ها از اصلی کسر می‌شوند --}}
                    @if (filled($net['tbill']) && (int) ($insCounts['4'] ?? 0) > 0)
                        <div class="my-kv" style="margin-top: 10px; border-top: 1px dashed var(--my-line, #e5e7eb); padding-top: 10px;">
                            <div class="my-kv__row"><span><b>مبلغ خالص فروش دوره</b> (اصلی − برگشت)</span><b>{{ number_format($net['tbill']) }} ریال</b></div>
                            <div class="my-kv__row"><span><b>مالیات خالص دوره</b> (اصلی − برگشت)</span><b>{{ number_format($net['tvam']) }} ریال</b></div>
                            <div class="my-kv__row"><span><b>بهای خالص پس از تخفیف</b></span><b>{{ number_format($net['tadis']) }} ریال</b></div>
                            <div class="my-kv__row"><span>توضیح برای اظهارنامه</span><span style="font-size: 12px;">برگشت‌های فروش ({{ JalaliDate::fa($insCounts['4'] ?? 0) }} فقره) در سامانه مودیان به‌صورت منفی به مرجع اعمال می‌شوند؛ جمع‌بندی خالص بالا معادل همان اثر است</span></div>
                        </div>
                    @endif

                    {{-- تفکیک بر پایهٔ موضوع --}}
                    @if ($insCounts->isNotEmpty())
                        <div class="my-kv" style="margin-top: 10px; border-top: 1px dashed var(--my-line, #e5e7eb); padding-top: 10px;">
                            @foreach (['1' => 'اصلی', '2' => 'اصلاحی', '3' => 'ابطالی', '4' => 'برگشت از فروش'] as $myInsKey => $myInsTitle)
                                @if ($insCounts->has($myInsKey))
                                    <div class="my-kv__row">
                                        <span>صورتحساب {{ $myInsTitle }}</span>
                                        <b>{{ JalaliDate::fa($insCounts[$myInsKey]) }} فقره @if (filled($byIns[$myInsKey] ?? null) && $myInsKey !== '3') — {{ number_format($byIns[$myInsKey]) }} ریال @endif</b>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-percent"></i></span>
                        <div>
                            <h5 class="my-card__title">تفکیک بر پایهٔ نرخ مالیات ردیف‌ها</h5>
                            <p class="my-card__desc">مشمول (۱۰٪) / معاف (۰٪) / سایر نرخ‌های رسمی شناسهٔ کالا</p>
                        </div>
                    </div>
                    @if ($vatBreakdown->isEmpty())
                        <div class="my-empty"><i class="fas fa-inbox"></i> در این دوره صورتحساب ثبت‌موفقی نیست.</div>
                    @else
                        <div class="my-table-wrap">
                            <table class="my-table">
                                <thead>
                                    <tr><th>نرخ ٪</th><th>تعداد ردیف</th><th>جمع پس از تخفیف (adis)</th><th>جمع مالیات (vam)</th><th>جمع ردیف‌ها (tsstam)</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($vatBreakdown as $myVat)
                                        <tr>
                                            <td>
                                                @if ((float) $myVat->vra === 0.0)
                                                    <span class="my-badge my-badge--muted">معاف — ۰٪</span>
                                                @else
                                                    <span class="my-badge my-badge--ok">{{ JalaliDate::fa(rtrim(rtrim(number_format((float) $myVat->vra, 2, '.', ''), '0'), '.')) }}٪</span>
                                                @endif
                                            </td>
                                            <td>{{ JalaliDate::fa(number_format($myVat->line_count)) }}</td>
                                            <td>{{ number_format($myVat->tadis) }}</td>
                                            <td>{{ number_format($myVat->vam) }}</td>
                                            <td>{{ number_format($myVat->tsstam) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    <div class="my-kv" style="margin-top: 12px;">
                        <div class="my-kv__row"><span>وضعیت‌های دیگر دوره</span>
                            <b>
                                {{ JalaliDate::fa($myPendingCount) }} در انتظار نتیجه ·
                                {{ JalaliDate::fa($myFailedCount) }} رد‌شده ·
                                {{ JalaliDate::fa($myCancelledCount) }} ابطالی
                            </b>
                        </div>
                        <div class="my-kv__row"><span>توضیح</span><span style="font-size: 12px;">مبلغ فقط از ثبت‌موفق‌ها در جمع‌بندی آمده؛ ابطالی مبلغ ندارد و برگشت‌ها مثبت ثبت و در سامانه منفی اعمال می‌شوند</span></div>
                    </div>
                </div>
            </div>

            {{-- ═══════════ فهرست صورتحساب‌های دوره ═══════════ --}}
            <div class="my-card" style="margin-top: 14px;">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-table-list"></i></span>
                    <div>
                        <h5 class="my-card__title">صورتحساب‌های ثبت‌موفق دوره</h5>
                        <p class="my-card__desc">حداکثر ۳۰۰ رکورد — خروجی کامل در CSV</p>
                    </div>
                </div>
                @if ($invoices->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> صورتحساب ثبت‌موفقی در این دوره یافت نشد.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>ID</th><th>taxid</th><th>موضوع</th><th>خریدار</th><th>تاریخ صدور</th><th>مجموع</th><th>مالیات</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($invoices as $myRow)
                                    <tr>
                                        <td><a href="{{ route('admin.moadian.invoices.show', $myRow) }}" class="my-link">{{ $myRow->id }}</a></td>
                                        <td class="my-mono">{{ \Illuminate\Support\Str::limit($myRow->taxid, 24) }}</td>
                                        <td>{{ $myRow->insLabel() }}</td>
                                        <td>{{ $myRow->buyerLabel() }}</td>
                                        <td>{{ $myRow->created_at ? JalaliDate::date($myRow->created_at->copy()->timezone('Asia/Tehran'), true) : '—' }}</td>
                                        <td>{{ number_format($myRow->tbill) }}</td>
                                        <td>{{ number_format($myRow->tvam) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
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
