@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'ماپینگ شناسه کالا و خدمات')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.4.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-boxes-stacked"></i></span>
                    <div>
                        <h4 class="my-page-title">ماپینگ شناسه کالا و خدمات</h4>
                        <p class="my-page-desc">اتصال محصولات فروشگاه به شناسهٔ رسمی سامانه مودیان — هر ردیف صورتحساب به شناسهٔ رسمی نیاز دارد</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.goods.products') }}" class="my-btn my-btn--primary"><i class="fas fa-store"></i> ماپینگ محصولات</a>
                </div>
            </div>

            @if (session('toast-success'))
                <div class="my-alert my-alert--success"><i class="fas fa-circle-check"></i>{{ session('toast-success') }}</div>
            @endif
            @if (session('toast-error'))
                <div class="my-alert my-alert--danger"><i class="fas fa-circle-xmark"></i>{{ session('toast-error') }}</div>
            @endif
            @if (session('toast-info'))
                <div class="my-alert my-alert--info"><i class="fas fa-circle-info"></i>{{ session('toast-info') }}</div>
            @endif

            {{-- ═══════════ کارت آمار ═══════════ --}}
            <div class="my-stats">
                <div class="my-stat">
                    <span class="my-stat__icon"><i class="fas fa-barcode"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($goodsCount) }}</span>
                        <span class="my-stat__label">شناسهٔ کالا در فهرست رسمی</span>
                    </div>
                </div>
                <div class="my-stat my-stat--ok">
                    <span class="my-stat__icon"><i class="fas fa-percent"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($taxableCount) }}</span>
                        <span class="my-stat__label">شناسهٔ مشمول مالیات</span>
                    </div>
                </div>
                <div class="my-stat">
                    <span class="my-stat__icon"><i class="fas fa-store"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($productsCount) }}</span>
                        <span class="my-stat__label">محصولات فروشگاه</span>
                    </div>
                </div>
                <div class="my-stat {{ $mappings->total() < $productsCount ? 'my-stat--warn' : 'my-stat--ok' }}">
                    <span class="my-stat__icon"><i class="fas fa-link"></i></span>
                    <div>
                        <span class="my-stat__num">{{ number_format($mappings->total()) }}</span>
                        <span class="my-stat__label">ماپینگ‌های ثبت‌شده</span>
                    </div>
                </div>
            </div>

            {{-- ═══════════ ایمپورت XML ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip my-card__chip--amber"><i class="fas fa-file-import"></i></span>
                    <div>
                        <h5 class="my-card__title">ایمپورت فهرست رسمی شناسه کالا (XML)</h5>
                        <p class="my-card__desc">
                            فایل StuffIDs.xml را از <span class="my-mono">stuffid.tax.gov.ir</span> دریافت کنید و اینجا بارگذاری کنید.
                            @if ($latestImport)
                                آخرین ایمپورت: {{ JalaliDate::dateTime($latestImport) }}
                            @else
                                هنوز فهرست شناسه‌ها ایمپورت نشده است — بدون آن، جست‌وجوی شناسه کار نمی‌کند.
                            @endif
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.moadian.goods.import') }}" enctype="multipart/form-data" class="my-inline-form">
                    @csrf
                    <input type="file" name="xml" accept=".xml" required class="my-input my-input--sm my-file-input">
                    <button type="submit" class="my-btn my-btn--amber my-btn--sm"><i class="fas fa-upload"></i> بارگذاری و ایمپورت</button>
                </form>
                <small class="my-field__hint" style="margin-top: 8px;">آدرس رسمی: <span class="my-mono">https://stuffid.tax.gov.ir</span> — فایل ممکن است چند ده مگابایت باشد؛ ایمپورت تا چند دقیقه طول می‌کشد.</small>
            </div>

            {{-- ═══════════ جدول ماپینگ‌ها ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-link"></i></span>
                    <div>
                        <h5 class="my-card__title">ماپینگ‌های ثبت‌شده</h5>
                        <p class="my-card__desc">محصول، شناسهٔ رسمی، واحد اندازه‌گیری و نرخ مالیات اختصاصی</p>
                    </div>
                </div>
                @if ($mappings->isEmpty())
                    <div class="my-empty"><i class="fas fa-inbox"></i> ماپینگی ثبت نشده است — از صفحهٔ «ماپینگ محصولات» اولین ماپینگ را بسازید.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>محصول</th><th>شناسهٔ رسمی (sstid)</th><th>واحد (mu)</th><th>نرخ ٪ (vra)</th><th>منشأ</th><th>تاریخ</th><th>عملیات</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($mappings as $mapping)
                                    <tr>
                                        <td>{{ $mappingTitles[$mapping->product_id] ?? ('محصول #'.$mapping->product_id) }}</td>
                                        <td class="my-mono">{{ $mapping->sstid }}</td>
                                        <td>{{ $mapping->mu ?: 'پیش‌فرض' }}</td>
                                        <td>{{ $mapping->vra !== null ? rtrim(rtrim(number_format((float) $mapping->vra, 2, '.', ''), '0'), '.').'٪' : 'نرخ رسمی شناسه' }}</td>
                                        <td><span class="my-badge {{ $mapping->source === 'ai' ? 'my-badge--violet' : 'my-badge--muted' }}">{{ $mapping->source === 'ai' ? 'پیشنهاد AI' : 'دستی' }}</span></td>
                                        <td>{{ $mapping->created_at ? JalaliDate::dateTime($mapping->created_at) : '—' }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.moadian.goods.unmap') }}" onsubmit="return confirm('ماپینگ محصول «{{ $mappingTitles[$mapping->product_id] ?? $mapping->product_id }}» حذف شود؟')">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="mapping_id" value="{{ $mapping->id }}">
                                                <input type="hidden" name="product_id" value="{{ $mapping->product_id }}">
                                                @if ($mapping->variant_id)
                                                    <input type="hidden" name="variant_id" value="{{ $mapping->variant_id }}">
                                                @endif
                                                <button type="submit" class="my-btn my-btn--danger my-btn--xs" title="حذف ماپینگ"><i class="fas fa-trash"></i> حذف</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="my-paginate">{{ $mappings->links() }}</div>
                @endif
            </div>

            @if (!$aiAvailable)
                <div class="my-note"><i class="fas fa-robot"></i> دستیار هوش مصنوعی فعال نیست — پیشنهاد خودکار شناسه کالا در دسترس نیست؛ ماپینگ را دستی انجام دهید.</div>
            @endif

        </div>
    </div>
</div>
@push('scripts')
    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
@endpush

@endsection
