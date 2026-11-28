@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYar\Support\JalaliDate;
@endphp

@section('title', 'داشبورد مودیان‌یار پلاس')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYar', 'css/my-admin.css') }}?v=1.1.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            {{-- ═══════════ سربرگ صفحه ═══════════ --}}
            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                    <div>
                        <h4 class="my-page-title">مودیان‌یار پلاس</h4>
                        <p class="my-page-desc">صورتحساب الکترونیکی سامانه مودیان — صدور، اعتبارسنجی، ارسال، استعلام و ابطال</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.report') }}" class="my-btn my-btn--ghost"><i class="fas fa-chart-column"></i> گزارش مالیاتی</a>
                    <a href="{{ route('admin.moadian.invoices.index') }}" class="my-btn my-btn--ghost"><i class="fas fa-file-invoice"></i> صورتحساب‌ها</a>
                    <a href="{{ route('admin.moadian.goods.index') }}" class="my-btn my-btn--ghost"><i class="fas fa-boxes-stacked"></i> ماپینگ کالا</a>
                    <a href="{{ route('admin.moadian.settings.edit') }}" class="my-btn my-btn--ghost"><i class="fas fa-gear"></i> تنظیمات</a>
                    <a href="{{ route('admin.moadian.guide') }}" class="my-btn my-btn--primary"><i class="fas fa-graduation-cap"></i> راهنما و آموزش</a>
                </div>
            </div>

            {{-- ═══════════ هشدارها ═══════════ --}}
            @if (!$moadianOn)
                <div class="my-alert my-alert--warn"><i class="fas fa-triangle-exclamation"></i>
                    پکیج مودیان‌یار از تنظیمات <b>غیرفعال</b> است — هیچ صورتحسابی ساخته یا ارسال نمی‌شود.
                    <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">فعال‌سازی از تنظیمات</a>
                </div>
            @elseif (!$hasKeyCert)
                <div class="my-alert my-alert--warn"><i class="fas fa-key"></i>
                    احراز هویت ناقص است — کلید/گواهی/شناسه حافظه مالیاتی/کد اقتصادی را در تنظیمات وارد کنید.
                    <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">ورود به تنظیمات</a>
                </div>
            @endif

            @if ($moadianOn && $environment === 'sandbox')
                <div class="my-alert my-alert--info"><i class="fas fa-flask"></i>
                    محیط سندباکس — صورتحساب‌ها به سامانهٔ آزمایشی (sandboxrc.tax.gov.ir) ارسال می‌شوند و اثر مالیاتی ندارند.
                </div>
            @endif

            @if (!$aiAvailable)
                <div class="my-note"><i class="fas fa-robot"></i> دستیار هوش مصنوعی فعال نیست — پیشنهاد خودکار شناسه کالا و توضیح خطاها در دسترس نیست.</div>
            @endif

            {{-- ═══════════ کارت‌های آمار ═══════════ --}}
            {{-- ═══════════ هشدار مهلت ۷ روزه (فاز ۲) ═══════════ --}}
            @if ($urgent->isNotEmpty())
                <div class="my-alert {{ $urgent->contains(fn ($u) => $u->deadlineLevel() === 'danger') ? 'my-alert--danger' : 'my-alert--warn' }}">
                    <i class="fas fa-hourglass-half"></i>
                    <div>
                        <b>هشدار مهلت ارسال ({{ JalaliDate::fa($deadlineDays) }} روز از تاریخ صدور)</b>
                        <div style="margin-top: 6px;">
                            @foreach ($urgent as $u)
                                <div>
                                    <a href="{{ route('admin.moadian.invoices.show', $u) }}" class="my-link">صورتحساب #{{ $u->id }}</a>
                                    (سفارش #{{ $u->order_id ?: '—' }})
                                    —
                                    @if ($u->deadlineLevel() === 'danger')
                                        <span class="my-badge my-badge--danger">مهلت تمام — ارسال یا ابطال فوری</span>
                                    @else
                                        <span class="my-badge my-badge--warn">{{ JalaliDate::fa($u->deadlineDaysLeft()) }} روز باقی‌مانده</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <div class="my-stats">
                <div class="my-stat">
                    <span class="my-stat__icon"><i class="fas fa-file-invoice"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['total']) }}</span>
                        <span class="my-stat__label">کل صورتحساب‌ها</span>
                    </div>
                </div>
                <div class="my-stat my-stat--ok">
                    <span class="my-stat__icon"><i class="fas fa-circle-check"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['success']) }}</span>
                        <span class="my-stat__label">ثبت موفق</span>
                    </div>
                </div>
                <div class="my-stat my-stat--warn">
                    <span class="my-stat__icon"><i class="fas fa-hourglass-half"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['pending']) }}</span>
                        <span class="my-stat__label">در انتظار نتیجه</span>
                    </div>
                </div>
                <div class="my-stat my-stat--danger">
                    <span class="my-stat__icon"><i class="fas fa-circle-exclamation"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['failed']) }}</span>
                        <span class="my-stat__label">رد شده</span>
                    </div>
                </div>
                <div class="my-stat my-stat--muted">
                    <span class="my-stat__icon"><i class="fas fa-pencil"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['draft']) }}</span>
                        <span class="my-stat__label">پیش‌نویس</span>
                    </div>
                </div>
                <div class="my-stat my-stat--muted">
                    <span class="my-stat__icon"><i class="fas fa-ban"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['cancelled']) }}</span>
                        <span class="my-stat__label">ابطال شده</span>
                    </div>
                </div>
                <div class="my-stat">
                    <span class="my-stat__icon"><i class="fas fa-barcode"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['goods']) }}</span>
                        <span class="my-stat__label">شناسه کالا</span>
                    </div>
                </div>
                <div class="my-stat">
                    <span class="my-stat__icon"><i class="fas fa-link"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($stats['mappings']) }}</span>
                        <span class="my-stat__label">ماپینگ محصولات</span>
                    </div>
                </div>
            </div>

            {{-- ═══════════ وضعیت پکیج + روند ═══════════ --}}
            <div class="my-grid my-grid--2">
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-satellite-dish"></i></span>
                        <div>
                            <h5 class="my-card__title">وضعیت اتصال به سامانه مودیان</h5>
                            <p class="my-card__desc">سامانهٔ مقصد: {{ $environment === 'live' ? 'tp.tax.gov.ir (عملیاتی)' : 'sandboxrc.tax.gov.ir (آزمایشی)' }}</p>
                        </div>
                    </div>
                    <div class="my-kv">
                        <div class="my-kv__row"><span>پکیج مودیان‌یار</span><span class="my-badge {{ $moadianOn ? 'my-badge--ok' : 'my-badge--danger' }}">{{ $moadianOn ? 'فعال' : 'غیرفعال' }}</span></div>
                        <div class="my-kv__row"><span>پیش‌نویس خودکار با پرداخت سفارش</span><span class="my-badge {{ $autoDraftOn ? 'my-badge--ok' : 'my-badge--muted' }}">{{ $autoDraftOn ? 'روشن' : 'خاموش' }}</span></div>
                        <div class="my-kv__row"><span>ارسال خودکار (صف کرون)</span><span class="my-badge {{ $autoSendOn ? 'my-badge--ok' : 'my-badge--muted' }}">{{ $autoSendOn ? 'روشن' : 'خاموش' }}</span></div>
                        <div class="my-kv__row"><span>محیط ارسال</span><span class="my-badge {{ $environment === 'live' ? 'my-badge--ok' : 'my-badge--warn' }}">{{ $environment === 'live' ? 'عملیاتی' : 'سندباکس' }}</span></div>
                        <div class="my-kv__row"><span>کلید خصوصی و گواهی</span><span class="my-badge {{ $hasKeyCert ? 'my-badge--ok' : 'my-badge--warn' }}">{{ $hasKeyCert ? 'ذخیره شده' : 'ناقص' }}</span></div>
                        <div class="my-kv__row"><span>دستیار هوش مصنوعی</span><span class="my-badge {{ $aiAvailable ? 'my-badge--ok' : 'my-badge--muted' }}">{{ $aiAvailable ? 'فعال' : 'غیرفعال' }}</span></div>
                        <div class="my-kv__row"><span>مهلت قانونی ارسال</span><span class="my-badge my-badge--info">{{ JalaliDate::fa($deadlineDays) }} روز</span></div>
                        <div class="my-kv__row"><span>استعلام‌های باز / نیازمند بررسی</span><span class="my-badge {{ $unresolved > 0 ? 'my-badge--warn' : 'my-badge--muted' }}">{{ number_format($unresolved) }} مورد</span></div>
                        @if ($monthTotals)
                            <div class="my-kv__row"><span>ثبت‌موفق‌های این ماه شمسی</span><span><b>{{ JalaliDate::fa(number_format($monthTotals->invoices)) }}</b> فقره — {{ number_format($monthTotals->tbill) }} ریال</span></div>
                            <div class="my-kv__row"><span>مالیات ارزش افزودهٔ این ماه</span><span><b>{{ number_format($monthTotals->tvam) }}</b> ریال</span></div>
                        @endif
                    </div>
                    <div class="my-card__foot">
                        <a href="{{ route('admin.moadian.logs.index') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-list-check"></i> گزارش اجراها</a>
                        <a href="{{ route('admin.moadian.settings.edit') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-gear"></i> تنظیمات</a>
                    </div>
                </div>

                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-chart-simple"></i></span>
                        <div>
                            <h5 class="my-card__title">روند روزانهٔ ساخت صورتحساب</h5>
                            <p class="my-card__desc">تعداد صورتحساب‌های ساخته‌شده در هر روز (با نگه‌داشتن نشانگر، روز و تعداد دیده می‌شود)</p>
                        </div>
                    </div>
                    @if ($chart->isEmpty())
                        <div class="my-empty"><i class="fas fa-chart-line"></i> هنوز صورتحسابی ساخته نشده است.</div>
                    @else
                        <div class="my-bars">
                            @php $myChartMax = max(1, $chart->max('total')); @endphp
                            @foreach ($chart as $point)
                                <span class="my-bar" title="{{ $point['day'] }} — {{ $point['total'] }} صورتحساب"
                                      style="height: {{ max(6, (int) round($point['total'] / $myChartMax * 100)) }}%"></span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- ═══════════ آخرین صورتحساب‌ها ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-file-invoice"></i></span>
                    <div>
                        <h5 class="my-card__title">آخرین صورتحساب‌ها</h5>
                        <p class="my-card__desc">هشت صورتحساب اخیر ساخته‌شده در پکیج</p>
                    </div>
                </div>
                @if ($recent->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> هنوز صورتحسابی ساخته نشده است — با اولین پرداخت سفارش، پیش‌نویس اینجا دیده می‌شود.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>شناسه</th><th>سفارش</th><th>وضعیت</th><th>مجموع</th><th>تاریخ</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recent as $row)
                                    <tr>
                                        <td><a href="{{ route('admin.moadian.invoices.show', $row) }}" class="my-link">{{ $row->id }}</a></td>
                                        <td>
                                            @if ($row->order_id)
                                                <a href="{{ Route::has('np.orders.show') && $row->order_id ? route('np.orders.show', $row->order_id) : '#' }}" target="_blank">#{{ $row->order_id }}</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td><span class="my-badge my-badge--{{ $row->status }}">{{ $row->statusLabel() }}</span></td>
                                        <td>{{ number_format($row->tbill) }} ریال</td>
                                        <td>{{ $row->created_at ? JalaliDate::dateTime($row->created_at) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-card__foot">
                        <a href="{{ route('admin.moadian.invoices.index') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-arrow-left"></i> همهٔ صورتحساب‌ها</a>
                    </div>
                @endif
            </div>

            {{-- ═══════════ آخرین لاگ‌ها ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-list-check"></i></span>
                    <div>
                        <h5 class="my-card__title">آخرین رویدادهای اجرا</h5>
                        <p class="my-card__desc">ارسال، استعلام، ابطال و خطاهای سامانه</p>
                    </div>
                </div>
                @if ($recentLogs->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> رویدادی ثبت نشده است.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>عملیات</th><th>سطح</th><th>پیام</th><th>سفارش</th><th>زمان</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($recentLogs as $log)
                                    <tr>
                                        <td>{{ $log->action }}</td>
                                        <td><span class="my-badge my-badge--level-{{ $log->level }}">{{ ['info' => 'اطلاع', 'success' => 'موفق', 'warn' => 'هشدار', 'error' => 'خطا'][$log->level] ?? $log->level }}</span></td>
                                        <td class="my-table__error">{{ \Illuminate\Support\Str::limit($log->message, 70) ?: '—' }}</td>
                                        <td>{{ $log->order_id ? '#'.$log->order_id : '—' }}</td>
                                        <td>{{ $log->created_at ? JalaliDate::dateTime($log->created_at) : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-card__foot">
                        <a href="{{ route('admin.moadian.logs.index') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-arrow-left"></i> همهٔ گزارش‌ها</a>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
