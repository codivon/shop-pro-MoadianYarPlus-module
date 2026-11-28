@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'داشبورد مودیان‌یار پلاس')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.4.0">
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

            {{-- ═══════════ هشدار گواهی امضای دیجیتال (فاز ۳) ═══════════ --}}
            @if (! empty($cert) && ($cert['has'] ?? false))
                @if (($cert['level'] ?? 'none') === 'danger')
                    {{-- danger = منقضی یا کمتر از ۱۰ روز مانده — واژهٔ دقیق بر اساس daysLeft --}}
                    <div class="my-alert my-alert--danger"><i class="fas fa-triangle-exclamation"></i>
                        @if (($cert['daysLeft'] ?? 0) <= 0)
                            گواهی امضای دیجیتال منقضی شده است — تا زمان تمدید، ارسال صورتحساب به سامانه شکست می‌خورد.
                        @else
                            گواهی امضای دیجیتال حداکثر {{ $cert['daysLeft'] }} روز اعتبار دارد — تمدید و ثبت گواهی جدید را به تعویق نیندازید.
                        @endif
                        <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">ثبت گواهی جدید در تنظیمات</a>
                    </div>
                @elseif (($cert['level'] ?? 'none') === 'warn')
                    <div class="my-alert my-alert--warn"><i class="fas fa-hourglass-half"></i>
                        گواهی امضای دیجیتال تا {{ $cert['daysLeft'] }} روز دیگر منقضی می‌شود — پیش از انقضا تمدید و گواهی جدید را در تنظیمات ثبت کنید.
                        <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">ورود به تنظیمات</a>
                    </div>
                @elseif (($cert['level'] ?? 'none') === 'invalid')
                    <div class="my-alert my-alert--warn"><i class="fas fa-triangle-exclamation"></i>
                        گواهی ثبت‌شده قابل خواندن نیست — صحت PEM گواهی را بررسی کنید.
                        <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">ورود به تنظیمات</a>
                    </div>
                @endif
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

            {{-- ═══════════ پوشش نگاشت + خطاهای پرتکرار (فاز ۳) ═══════════ --}}
            @php $myCoverage = max(0, min(100, (float) ($mappingCoverage ?? 0))); @endphp
            <div class="my-card" style="display: flex; gap: 20px; flex-wrap: wrap; align-items: stretch;">
                <div style="flex: 1; min-width: 280px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 8px;">
                        <span style="font-size: 13px; font-weight: 800;"><i class="fas fa-link"></i> پوشش نگاشت کالا: {{ $mappingCoverage }}٪</span>
                        <span class="my-badge {{ $myCoverage >= 80 ? 'my-badge--ok' : 'my-badge--warn' }}">{{ $myCoverage >= 80 ? 'مطلوب' : 'نیازمند تکمیل' }}</span>
                    </div>
                    <div style="height: 8px; background: #f1f5f9; border-radius: 999px; overflow: hidden;">
                        <div style="height: 100%; width: {{ $myCoverage }}%; border-radius: 999px; background: {{ $myCoverage >= 80 ? 'linear-gradient(90deg, var(--my-green-600, #059669), var(--my-green-700, #047857))' : 'linear-gradient(90deg, var(--my-amber-600, #d97706), var(--my-amber-700, #b45309))' }};"></div>
                    </div>
                    <div style="margin-top: 8px; font-size: 11.5px; color: var(--my-muted, #6b7280);">
                        سهم محصولات دارای شناسهٔ رسمی ثبت‌شده از کل محصولات — تکمیل ماپینگ از <a href="{{ route('admin.moadian.goods.products') }}" class="my-link">ماپینگ محصولات</a>
                    </div>
                </div>
                <div style="flex: 1; min-width: 280px; border-inline-start: 1px dashed var(--my-line, #e5e7eb); padding-inline-start: 20px;">
                    <div style="font-size: 13px; font-weight: 800; margin-bottom: 8px;"><i class="fas fa-triangle-exclamation"></i> خطاهای پرتکرار</div>
                    @if (($topErrors ?? collect())->isEmpty())
                        <div style="font-size: 12.5px; color: var(--my-muted, #6b7280);">کد خطای پرتکراری ثبت نشده است.</div>
                    @else
                        <div class="my-kv">
                            @foreach ($topErrors as $myErr)
                                <div class="my-kv__row">
                                    <span><span class="my-mono">{{ $myErr['code'] ?? '—' }}</span> {{ $myErr['title'] ?? '' }}</span>
                                    <span class="my-badge my-badge--danger">{{ number_format($myErr['count'] ?? 0) }} بار</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div style="margin-top: 10px;">
                        <a href="{{ route('admin.moadian.logs.index') }}" class="my-btn my-btn--ghost my-btn--sm"><i class="fas fa-list-check"></i> گزارش اجراها</a>
                    </div>
                </div>
            </div>

            {{-- ═══════════ تحلیل هوشمند وضعیت (فاز ۳) ═══════════ --}}
            <div class="my-card" data-health-card>
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-wand-magic-sparkles"></i></span>
                    <div>
                        <h5 class="my-card__title">تحلیل هوشمند وضعیت
                            <span class="my-badge my-badge--violet" data-health-ai style="display: none;">با هوش مصنوعی</span>
                        </h5>
                        <p class="my-card__desc">بررسی کلی وضعیت پکیج، مهلت‌ها، خطاهای اخیر و پیشنهاد اقدام بعدی</p>
                    </div>
                </div>
                @csrf
                <div class="my-row-actions">
                    <button type="button" class="my-btn my-btn--primary my-btn--sm" data-health-run><i class="fas fa-stethoscope"></i> تحلیل وضعیت</button>
                    <span data-health-busy hidden style="font-size: 12.5px; color: var(--my-muted, #6b7280);"><i class="fas fa-spinner fa-spin"></i> در حال تحلیل…</span>
                </div>
                <div data-health-result hidden style="margin-top: 12px; background: #fafafa; border: 1px solid var(--my-line, #e5e7eb); border-radius: 12px; padding: 12px 14px; font-size: 13px; line-height: 2; white-space: pre-line;"></div>
                @if (!$aiAvailable)
                    <div class="my-note" style="margin-top: 10px;"><i class="fas fa-robot"></i> برای تحلیل عمیق‌تر، پکیج هوش مصنوعی را فعال کنید — تحلیل پایه بدون AI هم کار می‌کند.</div>
                @endif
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

@push('scripts')

    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
    <script>
    (function () {
        'use strict';

        var card = document.querySelector('[data-health-card]');

        if (!card) { return; }

        var runBtn = card.querySelector('[data-health-run]');
        var busy = card.querySelector('[data-health-busy]');
        var result = card.querySelector('[data-health-result]');
        var aiBadge = card.querySelector('[data-health-ai]');

        function csrfToken() {
            var meta = document.querySelector('meta[name="csrf-token"]');

            if (meta && meta.getAttribute('content')) {
                return meta.getAttribute('content');
            }

            var hidden = card.querySelector('input[name="_token"]');

            return hidden ? hidden.value : '';
        }

        if (runBtn) {
            runBtn.addEventListener('click', function () {
                runBtn.disabled = true;

                if (busy) { busy.hidden = false; }
                if (result) { result.hidden = true; result.textContent = ''; }
                if (aiBadge) { aiBadge.style.display = 'none'; }

                fetch('{{ route("admin.moadian.dashboard.health-analysis") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (busy) { busy.hidden = true; }
                    if (runBtn) { runBtn.disabled = false; }

                    if (!result) { return; }

                    if (data && data.ok) {
                        result.textContent = String(data.text || '');
                        if (aiBadge && data.ai) { aiBadge.style.display = ''; }
                    } else {
                        result.textContent = String((data && data.message) || 'تحلیل انجام نشد — بعداً تلاش کنید.');
                    }

                    result.hidden = false;
                })
                .catch(function () {
                    if (busy) { busy.hidden = true; }
                    if (runBtn) { runBtn.disabled = false; }

                    if (result) {
                        result.textContent = 'خطا در ارتباط با سرور — دوباره تلاش کنید.';
                        result.hidden = false;
                    }
                });
            });
        }
    })();
    </script>
@endpush
