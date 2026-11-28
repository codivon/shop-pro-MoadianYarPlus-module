@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'تنظیمات مودیان‌یار پلاس')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.4.0">
    <link rel="stylesheet" href="{{ asset('back/assets/css/settings-tabs.css') }}?v=1.0.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-gear"></i></span>
                    <div>
                        <h4 class="my-page-title">تنظیمات مودیان‌یار پلاس</h4>
                        <p class="my-page-desc">کلیدهای فعال/غیرفعال، احراز هویت سامانه مودیان، پیش‌فرض‌های صورتحساب و زمان‌بندی کرون</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.guide') }}" class="my-btn my-btn--ghost"><i class="fas fa-graduation-cap"></i> راهنما و آموزش</a>
                </div>
            </div>

            @if (session('toast-success'))
                <div class="my-alert my-alert--success"><i class="fas fa-circle-check"></i>{{ session('toast-success') }}</div>
            @endif
            @if (session('toast-error'))
                <div class="my-alert my-alert--danger"><i class="fas fa-circle-xmark"></i>{{ session('toast-error') }}</div>
            @endif

            {{-- نوار تب‌ها (الگوی مشترک تنظیمات) --}}
            <nav class="stab-tabs" role="tablist" aria-label="بخش‌های تنظیمات مودیان‌یار" style="--stab-accent:#047857; --stab-accent-soft:rgba(4,120,87,.09);">
                <button type="button" class="stab-tab is-active" data-stab="general" role="tab" aria-selected="true"><i class="fas fa-sliders"></i> کلی و پیش‌فرض‌ها</button>
                <button type="button" class="stab-tab" data-stab="auth" role="tab" aria-selected="false"><i class="fas fa-key"></i> اتصال و احراز هویت</button>
                <button type="button" class="stab-tab" data-stab="cron" role="tab" aria-selected="false"><i class="fas fa-clock"></i> زمان‌بندی و سقف‌ها</button>
            </nav>

            <form method="POST" action="{{ route('admin.moadian.settings.update') }}">
            @csrf

            {{-- ═══════════ تب ۱: کلی و پیش‌فرض‌ها ═══════════ --}}
            <section class="stab-pane is-active" data-stab-pane="general" role="tabpanel">
            <div class="my-grid">
                {{-- کلیدهای فعال/غیرفعال --}}
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-toggle-on"></i></span>
                        <div>
                            <h5 class="my-card__title">فعال/غیرفعال هر امکان</h5>
                            <p class="my-card__desc">خاموش کردن کلید اصلی، کل موتور پکیج و منو را متوقف می‌کند — هیچ صورتحسابی ساخته یا ارسال نمی‌شود.</p>
                        </div>
                    </div>

                    <label class="my-toggle my-toggle--lead">
                        <input type="checkbox" name="moadian_yar_plus_enabled" value="1" @if ($settings['moadian_yar_plus_enabled'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>پکیج مودیان‌یار</b><small>کلید اصلی — خاموشی یعنی هیچ صورتحسابی ساخته، ارسال یا استعلام نمی‌شود</small></span>
                    </label>

                    <label class="my-toggle">
                        <input type="checkbox" name="auto_draft_enabled" value="1" @if ($settings['auto_draft_enabled'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>پیش‌نویس خودکار</b><small>با پرداخت سفارش، پیش‌نویس صورتحساب ساخته می‌شود (بدون ارسال)</small></span>
                    </label>

                    <label class="my-toggle">
                        <input type="checkbox" name="auto_send_enabled" value="1" @if ($settings['auto_send_enabled'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>ارسال خودکار</b><small>زنجیرهٔ کامل: پیش‌نویس‌های سفارش‌محور خودکار اعتبارسنجی و داخل مهلت ارسال می‌شوند (کرون). پیش‌نویس‌های دستی/ویزارد همیشه دستی تأیید می‌شوند — ارسال دادهٔ مالیاتی تصمیم آگاهانهٔ شماست</small></span>
                    </label>

                    <label class="my-toggle">
                        <input type="checkbox" name="ai_enabled" value="1" @if ($settings['ai_enabled'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>دستیار هوش مصنوعی</b><small>پیشنهاد شناسه کالا برای محصولات و توضیح فارسی خطاهای سامانه (نیازمند پکیج هوش مصنوعی)</small></span>
                    </label>

                    <label class="my-toggle"
                           @unless ($accountingAvailable ?? false) style="opacity: .55;" title="پکیج حسابداری نصب یا فعال نیست" @endunless>
                        <input type="checkbox" name="accounting_bridge_enabled" value="1"
                               @if (($settings['accounting_bridge_enabled'] ?? '0') === '1') checked @endif
                               @unless ($accountingAvailable ?? false) disabled @endunless>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>پل حسابداری</b><small>با ثبت موفق صورتحساب در سامانه مودیان (محیط عملیاتی)، سند فروش سفارش در پکیج حسابداری هم اطمینان‌پذیری می‌شود (idempotent — سند تکراری نمی‌سازد).</small>
                            @unless ($accountingAvailable ?? false)
                                <small style="color: var(--my-warn, #b45309);">پکیج حسابداری نصب یا فعال نیست.</small>
                            @endunless
                        </span>
                    </label>

                    <label class="my-toggle">
                        <input type="checkbox" name="debug_log_enabled" value="1" @if ($settings['debug_log_enabled'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>لاگ اشکال‌زدایی</b><small>ثبت کامل درخواست/پاسخ مودیان در گزارش اجراها (بدون کلید و گواهی) — برای عیب‌یابی</small></span>
                    </label>

                    <label class="my-toggle">
                        <input type="checkbox" name="verify_ssl" value="1" @if ($settings['verify_ssl'] === '1') checked @endif>
                        <span class="my-toggle__track"></span>
                        <span class="my-toggle__text"><b>اعتبارسنجی SSL</b><small>بررسی گواهی SSL سامانه مودیان — فقط اگر هاست شما خطای SSL داشت و سرور بازار تأیید کرد، خاموش کنید</small></span>
                    </label>
                </div>

                {{-- محیط و سرصفحهٔ صورتحساب --}}
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-satellite-dish"></i></span>
                        <div>
                            <h5 class="my-card__title">محیط و نوع صورتحساب</h5>
                            <p class="my-card__desc">همهٔ ارسال‌ها به محیط انتخابی می‌روند — تا اتمام تست‌ها روی سندباکس بمانید</p>
                        </div>
                    </div>

                    <div class="my-field">
                        <label for="my-environment">محیط ارسال</label>
                        <select name="environment" id="my-environment" class="my-input" data-environment-select>
                            <option value="sandbox" @if ($settings['environment'] === 'sandbox') selected @endif>سندباکس — سامانهٔ آزمایشی</option>
                            <option value="live" @if ($settings['environment'] === 'live') selected @endif>عملیاتی — سامانهٔ اصلی مودیان</option>
                        </select>
                        <small class="my-field__hint my-sandbox-warn {{ $settings['environment'] === 'sandbox' ? 'is-visible' : '' }}" data-sandbox-warn>
                            <i class="fas fa-flask"></i> در محیط سندباکس صورتحساب‌ها اثر مالیاتی ندارند — پس از تأیید کامل جریان، محیط را به «عملیاتی» تغییر دهید.
                        </small>
                    </div>

                    <div class="my-field">
                        <label for="my-inty">نوع پیش‌فرض صورتحساب (inty)</label>
                        <select name="inty_default" id="my-inty" class="my-input">
                            <option value="1" @if ($settings['inty_default'] === '1') selected @endif>نوع اول — با خریدار کامل (اعتبار مالیاتی خریدار ثبت می‌شود)</option>
                            <option value="2" @if ($settings['inty_default'] === '2') selected @endif>نوع دوم — بدون الزام اطلاعات کامل خریدار</option>
                        </select>
                    </div>

                    <div class="my-field">
                        <label for="my-inp">الگوی صورتحساب (inp)</label>
                        <select name="inp_default" id="my-inp" class="my-input">
                            <option value="1" @if ($settings['inp_default'] === '1') selected @endif>الگوی ۱ — فروش (تنها الگوی پشتیبانی‌شدهٔ فروشگاه)</option>
                        </select>
                    </div>

                    <div class="my-field">
                        <label for="my-payment">روش پرداخت پیش‌فرض (pmt)</label>
                        <select name="payment_method_default" id="my-payment" class="my-input">
                            <option value="1" @if ($settings['payment_method_default'] === '1') selected @endif>۱ — نقدی</option>
                            <option value="2" @if ($settings['payment_method_default'] === '2') selected @endif>۲ — بانکداری الکترونیکی (شبا/پایا/ساتنا)</option>
                            <option value="3" @if ($settings['payment_method_default'] === '3') selected @endif>۳ — کارت بانکی</option>
                            <option value="4" @if ($settings['payment_method_default'] === '4') selected @endif>۴ — پایانهٔ فروشگاهی (POS)</option>
                            <option value="5" @if ($settings['payment_method_default'] === '5') selected @endif>۵ — درگاه اینترنتی</option>
                            <option value="6" @if ($settings['payment_method_default'] === '6') selected @endif>۶ — موبایل‌پای (اپلیکیشن پرداخت)</option>
                            <option value="7" @if ($settings['payment_method_default'] === '7') selected @endif>۷ — کیف پول الکترونیکی</option>
                        </select>
                    </div>

                    <div class="my-field">
                        <label for="my-setm">روش تسویهٔ پیش‌فرض (setm)</label>
                        <select name="settlement_method_default" id="my-setm" class="my-input">
                            <option value="1" @if ($settings['settlement_method_default'] === '1') selected @endif>۱ — نقدی</option>
                            <option value="2" @if ($settings['settlement_method_default'] === '2') selected @endif>۲ — نسیه</option>
                            <option value="3" disabled title="در این نسخه پشتیبانی نمی‌شود — نیازمند cap/insp سامانه مودیان است">۳ — ترکیبی (در نسخهٔ بعد)</option>
                        </select>
                    </div>

                    <div class="my-field">
                        <label for="my-vat-mode">حالت قیمت‌های فروشگاه</label>
                        <select name="vat_mode" id="my-vat-mode" class="my-input">
                            <option value="inclusive" @if ($settings['vat_mode'] === 'inclusive') selected @endif>شامل مالیات — مالیات از داخل قیمت استخراج می‌شود (رایج‌ترین حالت)</option>
                            <option value="exclusive" @if ($settings['vat_mode'] === 'exclusive') selected @endif>بدون مالیات — مالیات روی قیمت‌ها محاسبه می‌شود</option>
                        </select>
                    </div>

                    <div class="my-field">
                        <label for="my-vat">نرخ پیش‌فرض مالیات بر ارزش افزوده (٪)</label>
                        <input type="number" name="vat_default" id="my-vat" min="0" max="100" step="0.5" value="{{ $settings['vat_default'] }}" class="my-input" dir="ltr">
                        <small class="my-field__hint">از ابتدای ۱۴۰۳ نرخ رسمی ۱۰ درصد است — برای شناسه‌های دارای نرخ رسمی، نرخ همان شناسه ملاک است</small>
                    </div>

                    <div class="my-field">
                        <label for="my-currency">واحد پول فروشگاه</label>
                        <select name="currency_unit" id="my-currency" class="my-input">
                            <option value="rial" @if ($settings['currency_unit'] === 'rial') selected @endif>ریال</option>
                            <option value="toman" @if ($settings['currency_unit'] === 'toman') selected @endif>تومان — مبالغ در صورتحساب در ۱۰ ضرب می‌شوند</option>
                        </select>
                    </div>
                </div>
            </div>
            </section>

            {{-- ═══════════ تب ۲: اتصال و احراز هویت ═══════════ --}}
            <section class="stab-pane" data-stab-pane="auth" role="tabpanel">
            <div class="my-grid">
                {{-- آدرس‌ها و شناسه‌ها --}}
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-link"></i></span>
                        <div>
                            <h5 class="my-card__title">آدرس API و شناسه‌های فروشنده</h5>
                            <p class="my-card__desc">آدرس‌های پیش‌فرض رسمی را تغییر ندهید مگر اینکه سامانه آدرس جدیدی اعلام کند</p>
                        </div>
                    </div>

                    <div class="my-field">
                        <label for="my-live-url">آدرس پایهٔ محیط عملیاتی</label>
                        <input type="url" name="live_base_url" id="my-live-url" value="{{ $settings['live_base_url'] }}" class="my-input" dir="ltr" autocomplete="off">
                    </div>

                    <div class="my-field">
                        <label for="my-sandbox-url">آدرس پایهٔ محیط سندباکس</label>
                        <input type="url" name="sandbox_base_url" id="my-sandbox-url" value="{{ $settings['sandbox_base_url'] }}" class="my-input" dir="ltr" autocomplete="off">
                    </div>

                    <div class="my-field">
                        <label for="my-fmid">شناسهٔ یکتای حافظهٔ مالیاتی (fiscal_memory_id)</label>
                        <input type="text" name="fiscal_memory_id" id="my-fmid" value="{{ $settings['fiscal_memory_id'] }}" class="my-input my-mono" dir="ltr" maxlength="10" autocomplete="off">
                        <small class="my-field__hint">کد ۶ کاراکتری که از کارپوشهٔ <span class="my-mono">tp.tax.gov.ir</span> می‌گیرید — بدون آن ارسال با خطای حافظهٔ مالیاتی رد می‌شود</small>
                    </div>

                    <div class="my-field">
                        <label for="my-tins">کد اقتصادی فروشنده (tins)</label>
                        <input type="text" name="seller_tins" id="my-tins" value="{{ $settings['seller_tins'] }}" class="my-input my-mono" dir="ltr" maxlength="30" autocomplete="off">
                        <small class="my-field__hint">شناسهٔ ۱۲ رقمی اقتصادی فروشنده — فیلد tins سرصورتحساب</small>
                    </div>

                    <div class="my-field">
                        <label for="my-mu">کد واحد اندازه‌گیری پیش‌فرض (mu)</label>
                        <input type="text" name="measurement_unit_default" id="my-mu" value="{{ $settings['measurement_unit_default'] }}" class="my-input my-mono" dir="ltr" maxlength="10">
                        <small class="my-field__hint">برای ردیف‌هایی که ماپینگ بدون واحد دارند — ۱ = عدد</small>
                    </div>

                    <div class="my-field">
                        <label for="my-fallback">شناسهٔ کالای جایگزین (fallback_goods_id)</label>
                        <input type="text" name="fallback_goods_id" id="my-fallback" value="{{ $settings['fallback_goods_id'] }}" class="my-input my-mono" dir="ltr" maxlength="20">
                        <small class="my-field__hint">برای محصولات بدون ماپینگ — کد نمونهٔ رسمی دستورالعمل است؛ کد درست را جایگزین کنید</small>
                    </div>

                    <div class="my-field">
                        <label for="my-shipping">شناسهٔ خدمت حمل‌ونقل (shipping_goods_id)</label>
                        <input type="text" name="shipping_goods_id" id="my-shipping" value="{{ $settings['shipping_goods_id'] }}" class="my-input my-mono" dir="ltr" maxlength="20">
                        <small class="my-field__hint">برای ردیف هزینهٔ ارسال صورتحساب</small>
                    </div>
                </div>

                {{-- احراز هویت --}}
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip my-card__chip--amber"><i class="fas fa-key"></i></span>
                        <div>
                            <h5 class="my-card__title">احراز هویت — کلید خصوصی و گواهی</h5>
                            <p class="my-card__desc">از ادارهٔ مالیات دریافت می‌شوند؛ مقادیر رمزنگاری‌شده ذخیره می‌شوند و هرگز نمایش داده نمی‌شوند</p>
                        </div>
                    </div>

                    <div class="my-kv">
                        <div class="my-kv__row">
                            <span>کلید خصوصی (PEM)</span>
                            <span class="my-badge {{ $hasPrivateKey ? 'my-badge--ok' : 'my-badge--warn' }}">{{ $hasPrivateKey ? 'کلید خصوصی ذخیره شده' : 'ثبت نشده' }}</span>
                        </div>
                        <div class="my-kv__row">
                            <span>گواهی امضای دیجیتال</span>
                            <span class="my-badge {{ $hasCertificate ? 'my-badge--ok' : 'my-badge--warn' }}">{{ $hasCertificate ? 'گواهی ذخیره شده' : 'ثبت نشده' }}</span>
                        </div>
                    </div>

                    {{-- ═══════════ وضعیت گواهی ثبت‌شده (فاز ۳) ═══════════ --}}
                    @php $myCert = $cert ?? ['has' => false, 'level' => 'none', 'subject' => null, 'validTo' => null, 'daysLeft' => null]; @endphp
                    @if ($myCert['has'])
                        <div class="my-kv" style="margin-top: 12px;">
                            <div class="my-kv__row">
                                <span>گواهی</span>
                                <span style="max-width: 60%; text-align: left;" title="موضوع گواهی">{{ $myCert['subject'] ?: '—' }}</span>
                            </div>
                            <div class="my-kv__row">
                                <span>اعتبار تا</span>
                                <span>
                                    @if ($myCert['validTo'])
                                        <span class="my-mono" dir="ltr">{{ $myCert['validTo'] }}</span>
                                        @if (JalaliDate::format($myCert['validTo']) !== '')
                                            <small style="color: var(--my-muted, #6b7280);">({{ JalaliDate::format($myCert['validTo']) }})</small>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </span>
                            </div>
                            <div class="my-kv__row">
                                <span>وضعیت اعتبار</span>
                                <span>
                                    @if (($myCert['level'] ?? 'none') === 'danger')
                                        {{-- danger = منقضی یا کمتر از ۱۰ روز مانده — واژهٔ دقیق بر اساس daysLeft --}}
                                        <span class="my-badge my-badge--danger">{{ (($myCert['daysLeft'] ?? 0) <= 0) ? 'منقضی شده' : ($myCert['daysLeft'].' روز تا انقضا') }}</span>
                                    @elseif (($myCert['level'] ?? 'none') === 'invalid')
                                        <span class="my-badge my-badge--danger">خواندن ناموفق</span>
                                    @elseif (($myCert['level'] ?? 'none') === 'warn')
                                        <span class="my-badge my-badge--warn">{{ $myCert['daysLeft'] }} روز باقی‌مانده — به‌زودی منقضی می‌شود</span>
                                    @else
                                        <span class="my-badge my-badge--ok">{{ $myCert['daysLeft'] !== null ? $myCert['daysLeft'].' روز باقی‌مانده' : 'معتبر' }}</span>
                                    @endif
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="my-note" style="margin-top: 12px;"><i class="fas fa-circle-info"></i> گواهی ثبت نشده است.</div>
                    @endif

                    <div class="my-field" style="margin-top: 14px;">
                        <label for="my-private-key">کلید خصوصی جدید (اختیاری)</label>
                        <textarea name="private_key" id="my-private-key" class="my-input" rows="6" placeholder="محتوای کامل فایل کلید خصوصی (PEM) را اینجا بچسبانید" autocomplete="off"></textarea>
                    </div>

                    <div class="my-field">
                        <label for="my-certificate">گواهی جدید (اختیاری)</label>
                        <textarea name="certificate" id="my-certificate" class="my-input" rows="6" placeholder="محتوای کامل فایل گواهی امضای دیجیتال (PEM) را اینجا بچسبانید" autocomplete="off"></textarea>
                    </div>

                    @if ($privateKeyHint)
                        <div class="my-note"><i class="fas fa-circle-info"></i> {{ $privateKeyHint }}</div>
                    @endif
                    <div class="my-note"><i class="fas fa-shield-halved"></i> در صورت پر کردن، مقدار قبلی بازنویسی می‌شود؛ مقادیر رمزنگاری‌شده ذخیره می‌شوند و نمایش داده نمی‌شوند — فیلدها همیشه خالی بازمی‌گردند.</div>
                </div>
            </div>
            </section>

            {{-- ═══════════ تب ۳: زمان‌بندی و سقف‌ها ═══════════ --}}
            <section class="stab-pane" data-stab-pane="cron" role="tabpanel">
            <div class="my-grid">
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-clock"></i></span>
                        <div>
                            <h5 class="my-card__title">مهلت قانونی و استعلام خودکار</h5>
                            <p class="my-card__desc">ارسال صورتحساب پس از مهلت قانونی توسط سامانه رد می‌شود — استعلام با کرون هر فاصلهٔ تنظیم‌شده اجرا می‌شود</p>
                        </div>
                    </div>

                    <div class="my-field">
                        <label for="my-deadline">مهلت قانونی ارسال (روز)</label>
                        <input type="number" name="send_deadline_days" id="my-deadline" min="1" max="45" value="{{ $settings['send_deadline_days'] }}" class="my-input" dir="ltr">
                        <small class="my-field__hint">دستورالعمل فنی سامانه مودیان: ۷ روز از تاریخ صدور</small>
                    </div>

                    <div class="my-field">
                        <label for="my-poll-interval">فاصلهٔ استعلام خودکار (دقیقه)</label>
                        <input type="number" name="poll_interval_minutes" id="my-poll-interval" min="5" value="{{ $settings['poll_interval_minutes'] }}" class="my-input" dir="ltr">
                        <small class="my-field__hint">حداقل ۵ دقیقه — کمتر از آن نادیده گرفته می‌شود</small>
                    </div>

                    <div class="my-field">
                        <label for="my-poll-batch">سقف استعلام/ارسال در هر اجرای کرون</label>
                        <input type="number" name="poll_batch_size" id="my-poll-batch" min="1" max="100" value="{{ $settings['poll_batch_size'] }}" class="my-input" dir="ltr">
                    </div>

                    <div class="my-field">
                        <label for="my-poll-after">شروع استعلام پس از چند دقیقه از ارسال</label>
                        <input type="number" name="poll_after_minutes" id="my-poll-after" min="1" value="{{ $settings['poll_after_minutes'] }}" class="my-input" dir="ltr">
                    </div>
                </div>

                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-rotate"></i></span>
                        <div>
                            <h5 class="my-card__title">سقف تلاش ارسال</h5>
                            <p class="my-card__desc">پس از رسیدن به سقف، تلاش خودکار برای آن صورتحساب متوقف می‌شود و باید دستی بررسی شود</p>
                        </div>
                    </div>

                    <div class="my-field">
                        <label for="my-attempts">حداکثر تلاش ارسال برای هر صورتحساب</label>
                        <input type="number" name="max_send_attempts" id="my-attempts" min="1" max="20" value="{{ $settings['max_send_attempts'] }}" class="my-input" dir="ltr">
                    </div>

                    <div class="my-field">
                        <label for="my-batch-size">سقف ارسال دسته‌جمعی در هر اجرا</label>
                        <input type="number" name="batch_send_size" id="my-batch-size" min="1" max="50" value="{{ $settings['batch_send_size'] }}" class="my-input" dir="ltr">
                        <small class="my-field__hint">حداکثر تعداد صورتحسابی که با هر کلیک «ارسال دسته‌جمعی» در صفحهٔ صورتحساب‌ها ارسال می‌شود</small>
                    </div>

                    <div class="my-note"><i class="fas fa-circle-info"></i> کرون پکیج هر ۱۰ دقیقه فراخوانی می‌شود ولی با فاصلهٔ واقعیِ همین تنظیمات گارد می‌شود؛ فراخوانی مکرر هیچ بار اضافه‌ای به سامانه مودیان ندارد.</div>
                </div>
            </div>
            </section>

            {{-- ذخیره (بیرون از تب‌ها — همیشه نمایان) --}}
            <div class="my-card my-card--actions">
                <button type="submit" class="my-btn my-btn--primary"><i class="fas fa-floppy-disk"></i> ذخیرهٔ تنظیمات</button>
            </div>

            </form>

            {{-- ═══════════ تست اتصال (فرم جدا — بدون تداخل با فرم اصلی) ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-plug-circle-check"></i></span>
                    <div>
                        <h5 class="my-card__title">تست اتصال به سامانه مودیان</h5>
                        <p class="my-card__desc">احراز هویت و حافظهٔ مالیاتی را پیش از اولین ارسال واقعی بررسی می‌کند — نتیجه در گزارش اجراها ثبت می‌شود</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.moadian.settings.test-connection') }}" class="my-inline-form">
                    @csrf
                    <button type="submit" class="my-btn my-btn--amber my-btn--sm"><i class="fas fa-satellite-dish"></i> تست اتصال به سامانه</button>
                </form>
                <small class="my-field__hint" style="margin-top: 8px;">ابتدا تنظیمات را ذخیره کنید، سپس تست اتصال را بزنید — نتیجه در «گزارش اجراها» با عملیات <span class="my-mono">server-info</span> هم ثبت می‌شود.</small>
            </div>

            @push('scripts')

                <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.4.0"></script>
                <script src="{{ asset('back/assets/js/settings-tabs.js') }}?v=1.0.0"></script>
            @endpush

            @push('scripts')
                <script>
                    (function () {
                        var envSelect = document.querySelector('[data-environment-select]');
                        var sandboxWarn = document.querySelector('[data-sandbox-warn]');

                        if (envSelect && sandboxWarn) {
                            envSelect.addEventListener('change', function () {
                                sandboxWarn.classList.toggle('is-visible', envSelect.value === 'sandbox');
                            });
                        }
                    })();
                </script>
            @endpush

        </div>
    </div>
</div>
@endsection
