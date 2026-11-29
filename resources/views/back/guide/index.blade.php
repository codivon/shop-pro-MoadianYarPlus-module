@extends(\App\Support\ActivePanel::layoutToExtend())

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
@endphp

@section('title', 'راهنما و آموزش مودیان‌یار پلاس')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=2.0.0">
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-guide.css') }}?v=2.0.0">
@endpush

@section('content')
<div class="app-content content">
    <div class="content-wrapper">
        <div class="content-body my-scope">

            <div class="my-page-head">
                <div class="my-page-head-main">
                    <span class="my-page-icon"><i class="fas fa-graduation-cap"></i></span>
                    <div>
                        <h4 class="my-page-title">راهنما و آموزش</h4>
                        <p class="my-page-desc">از ثبت‌نام در سامانه مودیان تا اولین صورتحساب ثبت‌موفق — کامل، ساده و گام‌به‌گام</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.settings.edit') }}" class="my-btn my-btn--ghost"><i class="fas fa-gear"></i> تنظیمات</a>
                </div>
            </div>

            {{-- ═══════════ پرش سریع ═══════════ --}}
            <div class="my-card">
                <div class="my-guide-nav">
                    <a href="#g-intro"><i class="fas fa-circle-info"></i> مقدمه</a>
                    <a href="#g-sites"><i class="fas fa-link"></i> سایت‌های مرجع</a>
                    <a href="#g-steps"><i class="fas fa-list-ol"></i> راه‌اندازی گام‌به‌گام</a>
                    <a href="#g-cycle"><i class="fas fa-rotate"></i> چرخهٔ صورتحساب</a>
                    <a href="#g-rules"><i class="fas fa-shield-halved"></i> قواعد طلایی</a>
                    <a href="#g-tools"><i class="fas fa-toolbox"></i> امکانات پکیج</a>
                    <a href="#g-ai"><i class="fas fa-wand-magic-sparkles"></i> دستیار هوشمند</a>
                    <a href="#g-errors"><i class="fas fa-triangle-exclamation"></i> خطاهای رایج</a>
                    <a href="#g-faq"><i class="fas fa-comments"></i> پرسش‌های متداول</a>
                </div>
            </div>

            {{-- ═══════════ مقدمه ═══════════ --}}
            <div class="my-card" id="g-intro">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-circle-info"></i></span>
                    <div>
                        <h5 class="my-card__title">این پکیج چه کاری می‌کند؟</h5>
                        <p class="my-card__desc">سه جملهٔ ساده — قبل از شروع بدانید چه می‌شود</p>
                    </div>
                </div>
                <ul class="my-list">
                    <li><i class="fas fa-circle"></i> طبق قانون، فروشندگان باید هر صورتحساب فروش را به‌صورت <b>الکترونیکی و امضاشده</b> به سامانهٔ «مودیان» سازمان امور مالیاتی بفرستند (مهلت ارسال: <b>۷ روز</b> از تاریخ صدور).</li>
                    <li><i class="fas fa-circle"></i> این پکیج، <b>خودکار</b> با هر پرداخت سفارش یک پیش‌نویس صورتحساب الکترونیکی می‌سازد، مبالغ و شناسهٔ منحصربه‌فرد مالیاتی را طبق دستورالعمل رسمی محاسبه می‌کند و ارسال/استعلام را از پنل مدیریت می‌کند.</li>
                    <li><i class="fas fa-circle"></i> شما فقط یک‌بار پیکربندی می‌کنید (ثبت‌نام، کلید و شناسهٔ حافظهٔ مالیاتی) و بعد از آن، ارسال فقط با چند کلیک یا خودکار انجام می‌شود.</li>
                </ul>

                <div class="my-guide-flow">
                    <svg viewBox="0 0 760 150" role="img" aria-label="جریان کلی: فروشگاه به پکیج به سامانه مودیان">
                        <defs>
                            <marker id="myArrow" class="my-flow-arrow" markerWidth="9" markerHeight="9" refX="7" refY="4.5" orient="auto">
                                <path d="M0,0 L9,4.5 L0,9 z"></path>
                            </marker>
                        </defs>
                        <rect x="20" y="35" width="200" height="80" rx="14" class="my-flow-box"></rect>
                        <text x="120" y="68" text-anchor="middle" font-size="15" font-weight="700" class="my-flow-text my-flow-ink">فروشگاه شما</text>
                        <text x="120" y="92" text-anchor="middle" font-size="11.5" class="my-flow-sub my-flow-ink--sub">ثبت سفارش و پرداخت</text>
                        <line x1="228" y1="75" x2="272" y2="75" class="my-flow-line" stroke-width="2.5" marker-end="url(#myArrow)"></line>
                        <rect x="280" y="35" width="200" height="80" rx="14" class="my-flow-box--amber"></rect>
                        <text x="380" y="68" text-anchor="middle" font-size="15" font-weight="700" class="my-flow-text my-flow-ink--warn">پکیج مودیان‌یار پلاس</text>
                        <text x="380" y="92" text-anchor="middle" font-size="11.5" class="my-flow-sub my-flow-ink--warn">ساخت، امضا، رمزنگاری و ارسال</text>
                        <line x1="488" y1="75" x2="532" y2="75" class="my-flow-line" stroke-width="2.5" marker-end="url(#myArrow)"></line>
                        <rect x="540" y="35" width="200" height="80" rx="14" class="my-flow-box--violet"></rect>
                        <text x="640" y="68" text-anchor="middle" font-size="15" font-weight="700" class="my-flow-text my-flow-ink--violet">سامانهٔ مودیان</text>
                        <text x="640" y="92" text-anchor="middle" font-size="11.5" class="my-flow-sub my-flow-ink--violet2">سازمان امور مالیاتی</text>
                    </svg>
                    <p class="my-guide-flow__cap">جریان کلی: سفارشِ پرداخت‌شده در فروشگاه → صورتحساب الکترونیکی امضاشده → ثبت در سامانهٔ مودیان</p>
                </div>
            </div>

            {{-- ═══════════ سایت‌های مرجع ═══════════ --}}
            <div class="my-card" id="g-sites">
                <div class="my-card__head">
                    <span class="my-card__chip my-card__chip--amber"><i class="fas fa-link"></i></span>
                    <div>
                        <h5 class="my-card__title">سایت‌های مرجع — همه در یک‌جا</h5>
                        <p class="my-card__desc">لینک رسمی هر سایت + اینکه در هر کدام دقیقاً چه کاری انجام می‌دهید</p>
                    </div>
                </div>
                <div class="my-guide-links">
                    <a class="my-guide-link" href="https://my.tax.gov.ir" target="_blank" rel="noopener">
                        <span class="my-guide-link__icon"><i class="fas fa-id-card"></i></span>
                        <span class="my-guide-link__body">
                            <b>my.tax.gov.ir</b>
                            <small>سامانه ملی مالیات — ثبت‌نام شخص حقیقی/حقوقی، ورود با کد ملی و رمز دوم مالیاتی، دیدن اطلاعات ثبت‌نامی و اظهارنامهٔ ارزش افزوده</small>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                    <a class="my-guide-link" href="https://tp.tax.gov.ir" target="_blank" rel="noopener">
                        <span class="my-guide-link__icon"><i class="fas fa-briefcase"></i></span>
                        <span class="my-guide-link__body">
                            <b>tp.tax.gov.ir</b>
                            <small>کارپوشهٔ مودیان — پنل فنی مودی: گواهی امضای دیجیتال، شناسهٔ یکتای حافظهٔ مالیاتی، پیگیری صورتحساب‌های ارسالی</small>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                    <a class="my-guide-link" href="https://tp.tax.gov.ir/docs/docs/2.0/intro" target="_blank" rel="noopener">
                        <span class="my-guide-link__icon"><i class="fas fa-book"></i></span>
                        <span class="my-guide-link__body">
                            <b>مستندات رسمی نسخهٔ ۲ (tp.tax.gov.ir/docs)</b>
                            <small>مرجع فنی پروتکل اتصال — دقیقاً همان مستندی که این پکیج بر اساس آن ساخته شده (سرویس‌های nonce، server-information، invoice و استعلام)</small>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                    <a class="my-guide-link" href="https://stuffid.tax.gov.ir" target="_blank" rel="noopener">
                        <span class="my-guide-link__icon"><i class="fas fa-boxes-stacked"></i></span>
                        <span class="my-guide-link__body">
                            <b>stuffid.tax.gov.ir</b>
                            <small>فهرست رسمی شناسهٔ کالا/خدمت — دانلود فایل XML برای ایمپورت در ماپینگ کالای پکیج</small>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                    <a class="my-guide-link" href="https://intamedia.ir" target="_blank" rel="noopener">
                        <span class="my-guide-link__icon"><i class="fas fa-bullhorn"></i></span>
                        <span class="my-guide-link__body">
                            <b>intamedia.ir</b>
                            <small>پنل اطلاع‌رسانی مودیان — اطلاعیه‌های رسمی، تغییرات پروتکل و SDKهای مرجع</small>
                        </span>
                        <i class="fas fa-arrow-up-right-from-square"></i>
                    </a>
                </div>
                <div class="my-alert my-alert--info" style="margin-top: 14px;">
                    <i class="fas fa-lightbulb"></i>
                    <span>هیچ‌کدام از این سایت‌ها از پکیج دیده نمی‌شوند — پکیج فقط با API سامانه (نسخهٔ ۲) صحبت می‌کند؛ این لینک‌ها برای کارهای دستی خودِ شماست.</span>
                </div>
            </div>

            {{-- ═══════════ گام‌به‌گام کامل ═══════════ --}}
            <div class="my-card" id="g-steps">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-list-ol"></i></span>
                    <div>
                        <h5 class="my-card__title">راه‌اندازی گام‌به‌گام — از صفر تا اولین صورتحساب</h5>
                        <p class="my-card__desc">هر گام را باز کنید؛ داخلش کامل نوشته‌ام که چه چیزی لازم است، کجا بروید، چه چیزی می‌گیرید و کجا واردش کنید</p>
                    </div>
                </div>

                <div class="my-guide-steps">

                    {{-- ───── گام ۰ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۰ — پیش‌نیازها (۲ دقیقه)</b></summary>
                        <div class="my-details__body">
                            <ul class="my-list">
                                <li><i class="fas fa-circle"></i> <b>کد ملی</b> مالک فروشگاه (و برای اشخاص حقوقی: شناسهٔ ملی و شمارهٔ اقتصادی).</li>
                                <li><i class="fas fa-circle"></i> <b>رمز دوم مالیاتی</b> — اگر ندارید، از سامانهٔ my.tax.gov.ir یا ادارهٔ مالیاتی محل خود دریافت کنید (گام ۱ توضیح داده‌ام).</li>
                                <li><i class="fas fa-circle"></i> <b>کد اقتصادی</b> فروشگاه — همان شمارهٔ اقتصادی که روی صورت‌حساب‌های فعلی شماست؛ در پکیج به‌عنوان «فروشنده» ثبت می‌شود.</li>
                                <li><i class="fas fa-circle"></i> حساب فعال در فروشگاه با پکیج نصب‌شده (همین پکیج) و دسترسی ادمین.</li>
                            </ul>
                            <div class="my-alert my-alert--info" style="margin-top: 12px;">
                                <i class="fas fa-lightbulb"></i>
                                <span>همهٔ گام‌های بعدی یک‌بار برای همیشه انجام می‌شود؛ تغییرات بعدی فقط تعویض گواهی هنگام انقضاست.</span>
                            </div>
                        </div>
                    </details>

                    {{-- ───── گام ۱ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۱ — ثبت‌نام در سامانه ملی مالیات (my.tax.gov.ir)</b></summary>
                        <div class="my-details__body">
                            <ol class="my-steps">
                                <li>به <a href="https://my.tax.gov.ir" target="_blank" rel="noopener" class="my-link">my.tax.gov.ir</a> بروید و روی «ورود به سامانه» کلیک کنید.</li>
                                <li><b>کد ملی</b> خود را وارد کنید. اگر تا حالا ثبت‌نام نکرده‌اید، گزینهٔ «ثبت‌نام اشخاص» را انتخاب کنید و اطلاعات هویتی را کامل کنید (نام، شمارهٔ موبایل، آدرس و نوع فعالیت).</li>
                                <li><b>رمز دوم مالیاتی</b> را وارد کنید. اگر رمز دوم ندارید: بعد از ورود، از بخش رمز دوم مالیاتی درخواست صدور بدهید یا از ادارهٔ مالیاتی منطقه‌ای که کد پستی فروشگاه به آن تعلق دارد دریافتش کنید — این رمز از سال ۱۴۰۰ برای همهٔ مودیان الزامی است.</li>
                                <li>پس از ورود، مطمئن شوید <b>نوع فعالیت</b> و <b>نشانی</b> فروشگاه درست ثبت شده‌اند (در گزارش‌های مالیاتی مبنای محاسبه هستند).</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step1-my-tax-login', 'title' => 'صفحهٔ ورود سامانه ملی مالیات', 'guideImages' => $guideImages])
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step1-tax-password', 'title' => 'دریافت/تعریف رمز دوم مالیاتی', 'guideImages' => $guideImages])
                            <div class="my-alert my-alert--warn" style="margin-top: 12px;">
                                <i class="fas fa-triangle-exclamation"></i>
                                <span>«رمز دوم مالیاتی» با رمز دوم بانکی فرق دارد — این رمز مخصوص سامانه‌های مالیاتی است و از ادارهٔ مالیاتی صادر می‌شود.</span>
                            </div>
                        </div>
                    </details>

                    {{-- ───── گام ۲ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۲ — کلید امضای دیجیتال و گواهی (مهم‌ترین گام فنی)</b></summary>
                        <div class="my-details__body">
                            <p style="font-size: 13px; line-height: 2; margin: 0 0 12px;">
                                سامانهٔ مودیان همهٔ صورتحساب‌ها را با <b>امضای دیجیتال RSA</b> می‌پذیرد. سه چیز لازم دارید:
                            </p>
                            <ul class="my-list">
                                <li><i class="fas fa-circle"></i> <b>کلید خصوصی</b> (Private Key) — فقط پیش شما می‌ماند و هرگز به هیچ‌جا داده نمی‌شود؛ پکیج با آن امضا می‌کند.</li>
                                <li><i class="fas fa-circle"></i> <b>گواهی امضای دیجیتال</b> (Certificate) — نسخهٔ «عمومی» کلید که توسط سازمان مالیاتی امضا شده و همراه هر امضا فرستاده می‌شود.</li>
                                <li><i class="fas fa-circle"></i> <b>شناسهٔ یکتای حافظهٔ مالیاتی</b> — ۶ کاراکتر، که در گام ۳ می‌گیرید.</li>
                            </ul>

                            <ol class="my-steps" style="margin-top: 12px;">
                                <li>وارد <a href="https://tp.tax.gov.ir" target="_blank" rel="noopener" class="my-link">کارپوشهٔ مودیان (tp.tax.gov.ir)</a> شوید و با اطلاعات ثبت‌نامی وارد شوید.</li>
                                <li>از بخش مربوط به <b>گواهی امضای دیجیتال</b>، درخواست صدور گواهی بدهید. سامانه (یا ابزار رسمی همراه) یک جفت کلید می‌سازد یا کلید خودتان را ثبت می‌کند؛ خروجی معمولاً یک فایل <span class="my-mono">.p12 / .pfx</span> یا گواهی امضاشده است.</li>
                                <li>اگر خروجی فایل <span class="my-mono">.p12</span> بود، کلید خصوصی و گواهی را با دو دستور OpenSSL جدا کنید (روی کامپیوتر خودتان، نه سرور):</li>
                            </ol>

                            <div class="my-guide-code">
                                <b>استخراج کلید خصوصی:</b>
                                <code>openssl pkcs12 -in gwc.p12 -nocerts -nodes -out private_key.pem</code>
                                <b>استخراج گواهی:</b>
                                <code>openssl pkcs12 -in gwc.p12 -clcerts -nokeys -out cert.pem</code>
                                <b>گواهی به‌صورت base64 بدون هدر (همان چیزی که در تنظیمات می‌گذارید):</b>
                                <code>openssl x509 -in cert.pem -outform DER | base64 -w 0</code>
                            </div>
                            <ul class="my-list" style="margin-top: 12px;">
                                <li><i class="fas fa-circle"></i> پکیج هر دو قالب را می‌پذیرد: کلید خصوصی <span class="my-mono">PEM</span> (متن کامل با هدر) و گواهی به‌صورت base64 خام بدون هدر.</li>
                                <li><i class="fas fa-circle"></i> کلید خصوصی هنگام ذخیره در تنظیمات <b>رمزنگاری می‌شود</b> و هرگز در پاسخ فرم‌ها، لاگ‌ها یا گزارش‌ها برنمی‌گردد.</li>
                                <li><i class="fas fa-circle"></i> تاریخ انقضای گواهی را یادداشت کنید — داشبورد پکیج چند هفته قبل از انقضا هشدار می‌دهد تا پیش از قطع شدن، گواهی جدید بگذارید.</li>
                            </ul>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step2-karpooshe-login', 'title' => 'ورود به کارپوشهٔ مودیان', 'guideImages' => $guideImages])
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step2-certificate', 'title' => 'بخش گواهی امضای دیجیتال در کارپوشه', 'guideImages' => $guideImages])
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step2-openssl-export', 'title' => 'استخراج کلید و گواهی از فایل p12', 'guideImages' => $guideImages])
                        </div>
                    </details>

                    {{-- ───── گام ۳ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۳ — شناسهٔ یکتای حافظهٔ مالیاتی (۶ کاراکتر)</b></summary>
                        <div class="my-details__body">
                            <ol class="my-steps">
                                <li>در کارپوشهٔ <a href="https://tp.tax.gov.ir" target="_blank" rel="noopener" class="my-link">tp.tax.gov.ir</a>، بعد از ثبت گواهی، از بخش اطلاعات حافظهٔ مالیاتی <b>شناسهٔ یکتای حافظهٔ مالیاتی</b> را بردارید — رشتهٔ ۶ کاراکتری (حرف/عدد) مانند <span class="my-mono">A1B2C3</span>.</li>
                                <li>این شناسه در همهٔ صورتحساب‌ها نقش <b>«شناسهٔ فروشنده»</b> دارد و بخش اولیهٔ شناسهٔ منحصربه‌فرد هر صورتحساب (taxid) از همین ساخته می‌شود.</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step3-fiscal-id', 'title' => 'شناسهٔ یکتای حافظهٔ مالیاتی در کارپوشه', 'guideImages' => $guideImages])
                        </div>
                    </details>

                    {{-- ───── گام ۴ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۴ — واردکردن اطلاعات در تنظیمات پکیج و تست اتصال</b></summary>
                        <div class="my-details__body">
                            <ol class="my-steps">
                                <li>به <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">تنظیمات مودیان‌یار پلاس</a> بروید.</li>
                                <li>فیلدهای اصلی را همین‌طور که گرفتید پر کنید:
                                    <b>کلید خصوصی</b> (متن PEM کامل) — <b>گواهی</b> (base64 بدون هدر) — <b>شناسهٔ حافظهٔ مالیاتی</b> (۶ کاراکتر) — <b>کد اقتصادی فروشنده</b>.</li>
                                <li>بقیهٔ کلیدها پیش‌فرض درست‌اند: محیط روی <b>سندباکس</b> بماند، نوع صورتحساب «نوع اول»، روش پرداخت «درگاه اینترنتی» و تسویه «نقدی».</li>
                                <li>ذخیره کنید و روی دکمهٔ <b>«تست اتصال به سامانه»</b> بزنید — پکیج به سرویس <span class="my-mono">fiscal-information</span> وصل می‌شود و نتیجه را همین‌جا و در گزارش اجراها نشان می‌دهد.</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step4-package-settings', 'title' => 'صفحهٔ تنظیمات پکیج', 'guideImages' => $guideImages])
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step4-test-connection', 'title' => 'نتیجهٔ تست اتصال به سامانه', 'guideImages' => $guideImages])
                            <div class="my-alert my-alert--info" style="margin-top: 12px;">
                                <i class="fas fa-lightbulb"></i>
                                <span>تا وقتی تست اتصال در سندباکس سبز نشده، سراغ گام‌های بعد نروید — ۹۰٪ خطاهای ارسال از همین تنظیمات ناقص می‌آید.</span>
                            </div>
                        </div>
                    </details>

                    {{-- ───── گام ۵ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۵ — ایمپورت شناسه کالا و ماپینگ محصولات</b></summary>
                        <div class="my-details__body">
                            <ol class="my-steps">
                                <li>از <a href="https://stuffid.tax.gov.ir" target="_blank" rel="noopener" class="my-link">stuffid.tax.gov.ir</a> فایل رسمی <span class="my-mono">StuffIDs.xml</span> را دانلود کنید (فایل هر چند وقت یک‌بار به‌روز می‌شود؛ آخرین نسخه را بگیرید).</li>
                                <li>در پکیج به صفحهٔ <b>«ماپینگ کالا»</b> بروید، فایل XML را بارگذاری کنید و چند لحظه صبر کنید تا فهرست ایمپورت شود (هزاران ردیف است — فقط بار اول).</li>
                                <li>به <b>«ماپینگ محصولات»</b> بروید و برای هر محصول فروشگاه، شناسهٔ کالا/خدمت را از جست‌وجو انتخاب کنید — شرح رسمی و نرخ ارزش افزودهٔ آن شناسه به‌طور خودکار پر می‌شود.</li>
                                <li>اگر پکیج «هوش مصنوعی» فعال باشد، دکمهٔ <b>«پیشنهاد هوشمند»</b> (تکی و گروهی) نام محصول را تحلیل می‌کند و شناسهٔ مناسب را پیشنهاد می‌دهد؛ انتخاب نهایی همیشه با شماست.</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step5-stuffid-download', 'title' => 'دانلود StuffIDs.xml از سایت شناسهٔ کالا', 'guideImages' => $guideImages])
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step5-goods-mapping', 'title' => 'صفحهٔ ماپینگ کالا/محصولات پکیج', 'guideImages' => $guideImages])
                            <div class="my-alert my-alert--warn" style="margin-top: 12px;">
                                <i class="fas fa-triangle-exclamation"></i>
                                <span>صورتحسابی که ردیفش شناسهٔ کالا نداشته باشد، در اعتبارسنجیِ پکیج توقف می‌کند و به سامانه نمی‌رود — این محافظتی است که از رد شدن در سامانه جلوگیری می‌کند.</span>
                            </div>
                        </div>
                    </details>

                    {{-- ───── گام ۶ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۶ — اولین صورتحساب در سندباکس</b></summary>
                        <div class="my-details__body">
                            <p style="font-size: 13px; line-height: 2; margin: 0 0 12px;">
                                محیط <b>سندباکس</b> همان سامانهٔ واقعی است ولی «تستی» — هیچ مالیاتی روی آن حساب نمی‌شود. اول اینجا تمرین کنید:
                            </p>
                            <ol class="my-steps">
                                <li>یک سفارش آزمایشی در فروشگاه بزنید و پرداخت کنید — پکیج خودش یک <b>پیش‌نویس</b> می‌سازد (یا از «ویزارد فروش گذشته» برای سفارش‌های قبلی بسازید).</li>
                                <li>در لیست صورتحساب‌ها، پیش‌نویس را <b>اعتبارسنجی</b> کنید — پکیج همهٔ قواعد ریاضی و ساختاری دستورالعمل را اینجا چک می‌کند.</li>
                                <li><b>ارسال</b> بزنید — صورتحساب امضا و رمزنگاری شده و به سامانه می‌رود؛ وضعیت به «در انتظار نتیجه» تغییر می‌کند.</li>
                                <li><b>استعلام</b> بزنید (یا صبر کنید تا کرونِ هر ۱۰ دقیقه خودش استعلام کند) — اگر سامانه SUCCESS داد، وضعیت «ثبت موفق» می‌شود.</li>
                                <li>در جزئیات صورتحساب، شناسهٔ منحصربه‌فرد مالیاتی (taxid) را ببینید — این شناسه از این به بعد ثابت است و در اظهارنامه استفاده می‌شود.</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step6-invoice-send', 'title' => 'ارسال و استعلام از لیست صورتحساب‌ها', 'guideImages' => $guideImages])
                            <div class="my-alert my-alert--danger" style="margin-top: 12px;">
                                <i class="fas fa-hourglass-half"></i>
                                <span>مهلت ارسال ۷ روز است — پیش‌نویس‌هایی که نزدیک مهلت‌اند در داشبورد و لیست با بج قرمز/زرد هشدار می‌دهند. ارسال را عقب نیندازید.</span>
                            </div>
                        </div>
                    </details>

                    {{-- ───── گام ۷ ───── --}}
                    <details class="my-details my-guide-step">
                        <summary><b>گام ۷ — رفتن به محیط عملیاتی و اظهارنامه</b></summary>
                        <div class="my-details__body">
                            <ol class="my-steps">
                                <li>وقتی در سندباکس چند صورتحساب کامل (ارسال + استعلام موفق) گرفتید، در تنظیمات محیط را به <b>«عملیاتی»</b> تغییر دهید و ذخیره کنید — از این لحظه همهٔ صورتحساب‌ها واقعی ثبت می‌شوند.</li>
                                <li>برای اظهارنامهٔ دوره‌ای، از صفحهٔ <b>«گزارش مالیاتی»</b> خلاصهٔ هر ماه شمسی را ببینید: مجموع فروش، تخفیف، مالیات ارزش افزوده و نرخ‌ها — و با <b>«خروجی CSV»</b> برای حسابدار/اظهارنامه بفرستید.</li>
                                <li>گزارش فقط صورتحساب‌های «ثبت موفق» را مبالغ‌گیری می‌کند و برگشت‌ها را از فروش کسر می‌کند — یعنی همان عددی که سامانه می‌داند.</li>
                            </ol>
                            @include('moadianyarplus::back.partials.guide-shot', ['slot' => 'step7-report-tax', 'title' => 'گزارش مالیاتی شمسی و خروجی CSV', 'guideImages' => $guideImages])
                            <div class="my-alert my-alert--info" style="margin-top: 12px;">
                                <i class="fas fa-lightbulb"></i>
                                <span>تعویض محیط روی صورتحساب‌های قبلی اثری ندارد — هر صورتحساب محیطِ خودش را در رکوردش نگه می‌دارد و گزارش‌ها بر اساس محیط فعال جدا می‌شوند.</span>
                            </div>
                        </div>
                    </details>

                </div>

                <div class="my-alert my-alert--success" style="margin-top: 16px;">
                    <i class="fas fa-flag-checkered"></i>
                    <span>کار تمام شد! از این به بعد پکیج خودش با هر پرداخت پیش‌نویس می‌سازد و شما فقط اعتبارسنجی/ارسال را تأیید می‌کنید (یا ارسال خودکار را در تنظیمات روشن کنید).</span>
                </div>
            </div>

            {{-- ═══════════ چرخهٔ وضعیت + taxid ═══════════ --}}
            <div class="my-card" id="g-cycle">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-rotate"></i></span>
                    <div>
                        <h5 class="my-card__title">چرخهٔ وضعیت صورتحساب و ساختار taxid</h5>
                        <p class="my-card__desc">دو شکل ساده که معنای هر وضعیت و اجزای شناسهٔ مالیاتی را نشان می‌دهند</p>
                    </div>
                </div>

                <div class="my-guide-flow">
                    <svg viewBox="0 0 780 170" role="img" aria-label="چرخهٔ وضعیت صورتحساب">
                        <defs>
                            <marker id="myArrow2" class="my-flow-arrow" markerWidth="9" markerHeight="9" refX="7" refY="4.5" orient="auto">
                                <path d="M0,0 L9,4.5 L0,9 z"></path>
                            </marker>
                        </defs>
                        <rect x="12" y="30" width="120" height="44" rx="10" class="my-flow-box--muted"></rect>
                        <text x="72" y="57" text-anchor="middle" font-size="13" font-weight="700" class="my-flow-text my-flow-ink--muted">پیش‌نویس</text>
                        <line x1="134" y1="52" x2="160" y2="52" class="my-flow-line" stroke-width="2" marker-end="url(#myArrow2)"></line>
                        <rect x="162" y="30" width="130" height="44" rx="10" class="my-flow-box--violet"></rect>
                        <text x="227" y="57" text-anchor="middle" font-size="13" font-weight="700" class="my-flow-text my-flow-ink--violet">اعتبارسنجی‌شده</text>
                        <line x1="294" y1="52" x2="320" y2="52" class="my-flow-line" stroke-width="2" marker-end="url(#myArrow2)"></line>
                        <rect x="322" y="30" width="120" height="44" rx="10" class="my-flow-box--amber"></rect>
                        <text x="382" y="57" text-anchor="middle" font-size="13" font-weight="700" class="my-flow-text my-flow-ink--warn">ارسال به سامانه</text>
                        <line x1="444" y1="52" x2="470" y2="52" class="my-flow-line" stroke-width="2" marker-end="url(#myArrow2)"></line>
                        <rect x="472" y="30" width="120" height="44" rx="10" class="my-flow-box--amber"></rect>
                        <text x="532" y="57" text-anchor="middle" font-size="13" font-weight="700" class="my-flow-text my-flow-ink--warn">در انتظار نتیجه</text>
                        <line x1="594" y1="52" x2="620" y2="52" class="my-flow-line" stroke-width="2" marker-end="url(#myArrow2)"></line>
                        <rect x="622" y="12" width="145" height="40" rx="10" class="my-flow-box"></rect>
                        <text x="694" y="37" text-anchor="middle" font-size="13" font-weight="800" class="my-flow-text my-flow-ink">ثبت موفق ✓</text>
                        <rect x="622" y="62" width="145" height="40" rx="10" class="my-flow-box--danger"></rect>
                        <text x="694" y="87" text-anchor="middle" font-size="13" font-weight="700" class="my-flow-text my-flow-ink--danger">رد شده (قابل تلاش مجدد)</text>
                        <text x="390" y="140" text-anchor="middle" font-size="11.5" class="my-flow-note">اگر رد شد: پیام خطا با کد رسمی و راه‌حل فارسی در جزئیات صورتحساب — بعد از اصلاح، دوباره ارسال کنید</text>
                    </svg>
                </div>

                <div class="my-guide-flow" style="margin-top: 8px;">
                    <svg viewBox="0 0 780 130" role="img" aria-label="ساختار شناسه منحصربه‌فرد مالیاتی">
                        <rect x="12" y="30" width="180" height="52" rx="10" class="my-flow-box"></rect>
                        <text x="102" y="52" text-anchor="middle" font-size="12.5" font-weight="800" class="my-flow-text my-flow-ink">clientId</text>
                        <text x="102" y="72" text-anchor="middle" font-size="11" class="my-flow-sub my-flow-ink--sub">شناسهٔ حافظهٔ مالیاتی (۶)</text>
                        <rect x="196" y="30" width="150" height="52" rx="10" class="my-flow-box--amber"></rect>
                        <text x="271" y="52" text-anchor="middle" font-size="12.5" font-weight="800" class="my-flow-text my-flow-ink--warn">تاریخ صدور</text>
                        <text x="271" y="72" text-anchor="middle" font-size="11" class="my-flow-sub my-flow-ink--warn">hex روزِ epoch (۵)</text>
                        <rect x="350" y="30" width="180" height="52" rx="10" class="my-flow-box--violet"></rect>
                        <text x="440" y="52" text-anchor="middle" font-size="12.5" font-weight="800" class="my-flow-text my-flow-ink--violet">شمارهٔ داخلی</text>
                        <text x="440" y="72" text-anchor="middle" font-size="11" class="my-flow-sub my-flow-ink--violet2">hex سریال صورتحساب (۱۰)</text>
                        <rect x="534" y="30" width="140" height="52" rx="10" class="my-flow-box--danger"></rect>
                        <text x="604" y="52" text-anchor="middle" font-size="12.5" font-weight="800" class="my-flow-text my-flow-ink--danger">رقم کنترل</text>
                        <text x="604" y="72" text-anchor="middle" font-size="11" class="my-flow-sub my-flow-ink--danger">الگوریتم Verhoeff (۱)</text>
                        <text x="390" y="115" text-anchor="middle" font-size="11.5" class="my-flow-note">taxid = clientId + تاریخ + سریال + رقم کنترل — پس از تولید اولین‌بار هرگز بازتولید نمی‌شود</text>
                    </svg>
                </div>
            </div>

            {{-- ═══════════ قواعد طلایی ═══════════ --}}
            <div class="my-card" id="g-rules">
                <div class="my-card__head">
                    <span class="my-card__chip my-card__chip--amber"><i class="fas fa-shield-halved"></i></span>
                    <div>
                        <h5 class="my-card__title">قواعد طلایی — چیزهایی که باید بدانید</h5>
                        <p class="my-card__desc">خلاصهٔ دستورالعمل رسمی به زبان آدمیزاد</p>
                    </div>
                </div>
                <ul class="my-list">
                    <li><i class="fas fa-circle"></i> <b>مهلت ۷ روز</b> — صورتحساب باید تا ۷ روز از تاریخ صدور به سامانه رسیده باشد؛ بعد از آن سامانه رد می‌کند.</li>
                    <li><i class="fas fa-circle"></i> <b>چهار موضوع صورتحساب</b> — اصلی (۱) / اصلاحیهٔ (۲) / ابطال (۳) / برگشت از فروش (۴) — سه مورد آخر به شناسهٔ صورتحساب مرجع (irtaxid) نیاز دارند و پکیج همین را کنترل می‌کند.</li>
                    <li><i class="fas fa-circle"></i> <b>حذف وجود ندارد</b> — صورتحساب ثبت‌شده در سامانه فقط با «ابطال» لغو می‌شود؛ حتی اشتباهات هم سابقه دارند.</li>
                    <li><i class="fas fa-circle"></i> <b>قطع کردن، نه گرد کردن</b> — همهٔ مبالغ ریالی با قاعدهٔ قطع اعشار (truncation) محاسبه می‌شوند؛ پکیج در اعتبارسنجی داخلی همان قواعد R4 تا R11 دستورالعمل را کنترل می‌کند تا هیچ صورتحسابی که سامانه رد می‌کند به شبکه نرود.</li>
                    <li><i class="fas fa-circle"></i> <b>نوع اول و نوع دوم</b> — نوع اول (خریدار کامل): کد ملی همهٔ خریداران اجباری، برای حقوقی شمارهٔ اقتصادی و برای حقیقی کد پستی هم لازم است. نوع دوم: بدون الزام خریدار — مبالغ نقدی تلقی می‌شوند و setm ارسال نمی‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>تسویهٔ ترکیبی نداریم</b> — روش تسویه فقط نقدی (۱) یا نسیه (۲)؛ ترکیبی (۳) در سامانه بدون فیلدهای cap/insp/vop رد می‌شود (خطای 00029/00030) و در این نسخه پشتیبانی نمی‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>امنیت کلید</b> — کلید خصوصی با کلید رمزنگاری لاراول (APP_KEY) در دیتابیس رمز می‌شود؛ در فرم‌ها/لاگ‌ها/گزارش‌ها هرگز نمایش داده نمی‌شود و از سرور خارج نمی‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>خطای شبکه ≠ رد قطعی</b> — اگر وسط ارسال قطع شد، وضعیت «در انتظار نتیجه» می‌ماند و استعلام بعدی قطعیت می‌دهد؛ چیزی گم نمی‌شود.</li>
                </ul>
            </div>

            {{-- ═══════════ امکانات پکیج ═══════════ --}}
            <div class="my-card" id="g-tools">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-toolbox"></i></span>
                    <div>
                        <h5 class="my-card__title">امکانات پکیج — هر قابلیت کجا و برای چی</h5>
                        <p class="my-card__desc">صدور دستی، ویزارد، گزارش‌ها و هوش مصنوعی</p>
                    </div>
                </div>
                <ul class="my-list">
                    <li><i class="fas fa-circle"></i> <b>پیش‌نویس خودکار</b> — با پرداختِ هر سفارش، یک پیش‌نویس صورتحساب ساخته می‌شود (تکراری نمی‌شود — همان سفارش دوباره ساخته نمی‌شود). ارسال بعد از تأیید شماست؛ در تنظیمات می‌توانید «ارسال خودکار» را هم روشن کنید.</li>
                    <li><i class="fas fa-circle"></i> <b>ویزارد فروش گذشته</b> — برای سفارش‌های پرداخت‌شدهٔ قبل از نصب پکیج: فهرست، پیش‌بررسی (پرچم‌های کیفیت داده + مشاورهٔ AI)، صدور گروهی پیش‌نویس با تاریخ صدورِ امروز (چون مهلت ۷ روزهٔ گذشته را نمی‌شود جبران کرد، تاریخِ امروز مبناست).</li>
                    <li><i class="fas fa-circle"></i> <b>صدور دستی</b> — برای فروش حضوری/پایانه که در فروشگاه سفارش نشده؛ با همان قواعد خریدار و محاسبهٔ زندهٔ ردیف‌ها.</li>
                    <li><i class="fas fa-circle"></i> <b>ارسال دسته‌جمعی</b> — تیک‌بخورید و یک‌جا اعتبارسنجی/ارسال کنید؛ نتایج هر ردیف جدا ثبت می‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>گزارش مالیاتی شمسی</b> — خلاصهٔ ماه/بازهٔ دلخواه + تفکیک نرخ‌ها + خروجی CSV سازگار با Excel فارسی.</li>
                    <li><i class="fas fa-circle"></i> <b>گزارش اجراها</b> — همهٔ اتفاق‌ها با زمان و سطح (موفق/خطا)؛ اولین‌جا برای عیب‌یابی همین‌جاست.</li>
                    <li><i class="fas fa-circle"></i> <b>هوش مصنوعی</b> (در صورت نصب پکیج AI) — پیشنهاد شناسهٔ کالا (تکی/گروهی)، توضیح فارسی کد خطاهای سامانه و تحلیل وضعیت داشبورد؛ همهٔ پیشنهادها فقط راهنمایند و تأیید نهایی با شماست.</li>
                    <li><i class="fas fa-circle"></i> <b>پل حسابداری</b> — فقط در محیط عملیاتی و فقط برای صورتحساب‌های ثبت‌موفق، سند فروش در پکیج حسابداری اطمینان‌پذیر می‌شود (بدون سند تکراری و بدون توقف جریان صورتحساب).</li>
                    <li><i class="fas fa-circle"></i> <b>هشدار انقضای گواهی</b> — داشبورد قبل از انقضای گواهی هشدار می‌دهد تا ارسال قطع نشود.</li>
                </ul>
            </div>

            {{-- ═══════════ دستیار هوشمند ═══════════ --}}
            <div class="my-card" id="g-ai">
                <div class="my-card__head">
                    <span class="my-card__chip my-card__chip--amber"><i class="fas fa-wand-magic-sparkles"></i></span>
                    <div>
                        <h5 class="my-card__title">دستیار هوشمند — قابلیت اختیاری</h5>
                        <p class="my-card__desc">فقط در صورت نصب و فعال‌بودن پکیج هوش مصنوعی فروشگاه</p>
                    </div>
                    <div class="my-page-side">
                        @if (!empty($aiAvailable))
                            <span class="my-badge my-badge--ok"><i class="fas fa-circle-check"></i> فعال است</span>
                        @else
                            <span class="my-badge my-badge--muted"><i class="fas fa-circle-pause"></i> نصب نشده</span>
                        @endif
                    </div>
                </div>

                @if (!empty($aiAvailable))
                    <div class="my-guide-ai">
                        <span class="my-guide-ai__icon"><i class="fas fa-wand-magic-sparkles"></i></span>
                        <div class="my-guide-ai__body">
                            <b>دستیار هوشمند آمادهٔ کمک است</b>
                            <p>
                                پیشنهاد خودکار شناسهٔ کالا (تکی و گروهی) در ماپینگ محصولات · توضیح فارسی و راهکار عملی برای کد خطاهای سامانه در جزئیات صورتحساب · تحلیل وضعیت در داشبورد.
                                همهٔ پیشنهادها فقط «پیشنهاد» هستند — انتخاب نهایی و ارسال همیشه با شماست و هیچ داده‌ای بدون تأیید شما جایی فرستاده نمی‌شود.
                            </p>
                        </div>
                    </div>
                @else
                    <div class="my-note" style="align-items: flex-start;">
                        <i class="fas fa-circle-info" style="margin-top: 4px;"></i>
                        <span>پکیج هوش مصنوعی فروشگاه روی این نصب فعال نیست — بقیهٔ امکانات پکیج کاملاً بدون آن کار می‌کنند. اگر فعال شود، این بخش پیشنهاد شناسهٔ کالا، ترجمهٔ خطاها و تحلیل داشبورد را اضافه می‌کند.</span>
                    </div>
                @endif
            </div>

            {{-- ═══════════ خطاهای رایج ═══════════ --}}
            <div class="my-card" id="g-errors">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-triangle-exclamation"></i></span>
                    <div>
                        <h5 class="my-card__title">خطاهای رایج سامانه مودیان</h5>
                        <p class="my-card__desc">فهرست کدهای پرتکرار و راه‌حل آن‌ها — توضیح تکمیلی هر خطا در صفحهٔ صورتحساب دیده می‌شود</p>
                    </div>
                </div>
                @if (empty($errorCatalog))
                    <div class="my-empty"><i class="fas fa-inbox"></i> فهرست خطاها خالی است.</div>
                @else
                    <div class="my-table-wrap">
                        <table class="my-table">
                            <thead>
                                <tr><th>کد</th><th>عنوان</th><th>راه‌حل / توضیح</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($errorCatalog as $code => $info)
                                    <tr>
                                        <td><span class="my-badge my-badge--muted my-mono">{{ $code }}</span></td>
                                        <td>{{ $info['title'] ?? '' }}</td>
                                        <td class="my-table__error">{{ $info['hint'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- ═══════════ پرسش‌های متداول ═══════════ --}}
            <div class="my-card" id="g-faq">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-comments"></i></span>
                    <div>
                        <h5 class="my-card__title">پرسش‌های متداول</h5>
                        <p class="my-card__desc">سؤال‌هایی که بیشتر از همه پرسیده می‌شود</p>
                    </div>
                </div>
                <div class="my-guide-faq">
                    @foreach ([
                        ['اگر فروشگاهم محصولات معاف از مالیات دارد چه کنم؟', 'در ماپینگ محصولات، شناسهٔ رسمی کالای معاف را انتخاب کنید — نرخ ارزش افزودهٔ آن شناسه به‌طور خودکار صفر می‌شود و صورتحساب با نرخ ۰٪ ارسال می‌شود. تفکیک نرخ‌ها در گزارش مالیاتی هم رعایت می‌شود.'],
                        ['صورتحساب را اشتباه فرستادم؛ چه کنم؟', 'حذف در سامانه وجود ندارد. برای لغو، از جزئیات همان صورتحساب دکمهٔ «ابطال» را بزنید (موضوع ۳) — پکیج صورتحساب ابطالی مرتبط می‌سازد و بعد از استعلام موفق، وضعیت اصلی را «ابطال شده» می‌کند. اگر فقط مبلغی اشتباه بود، گزینهٔ «اصلاحیه» (موضوع ۲) یا «برگشت از فروش» (موضوع ۴) مناسب‌تر است.'],
                        ['مشتری خرید را پس گرفت — چه چیزی ارسال کنم؟', '«برگشت از فروش» (موضوع ۴) از جزئیات همان صورتحساب اصلی؛ کامل یا با مبلغ جزئی. اثر مالی آن منفی است و در گزارش مالیاتی از فروش کسر می‌شود.'],
                        ['مهلت ۷ روزه برای سفارش‌های قدیمی گذشته — الان چه کنم؟', 'سامانه صورتحسابِ دیرهنگام را رد می‌کند، بنابراین ویزارد فروش گذشته تاریخ صدور را «امروز» می‌گذارد تا صورتحساب در مهلت بماند و قابل پذیرش باشد.'],
                        ['گواهی امضا منقضی شد یا می‌شود — چیزی از دست می‌رود؟', 'نه. فقط ارسال موقتاً قطع می‌شود؛ داشبورد پیش از انقضا هشدار می‌دهد. گواهی جدید را در کارپوشه بگیرید، در تنظیمات پکیج جایگزین کنید و ادامه دهید — صورتحساب‌های قبلی دست‌نخورده می‌مانند.'],
                        ['کلید خصوصی من کجا نگه داشته می‌شود؟', 'فقط در دیتابیس فروشگاه شما و به‌صورت رمزنگاری‌شده با APP_KEY لاراول. در پاسخ فرم تنظیمات، لاگ‌ها و خروجی‌ها هرگز برنمی‌گردد و هیچ‌وقت به سامانهٔ مودیان هم داده نمی‌شود (فقط گواهی عمومی ارسال می‌شود).'],
                        ['دادهٔ فروش واقعی را به سندباکس بفرستم اشکالی دارد؟', 'سندباکس برای تمرین است و داده‌هایش بی‌اثرند، ولی بهتر است همیشه با دادهٔ آزمایشی کار کنید؛ محیط «عملیاتی» فقط بعد از تمرین موفق فعال شود.'],
                        ['برای هر سفارش چند صورتحساب ساخته می‌شود؟', 'هر سفارش پرداخت‌شده دقیقاً یک صورتحساب (idempotent). اگر سفارشی را دستی هم صادر کنید، سفارش‌محورِ خودکار برای همان دوباره نمی‌سازد.'],
                        ['اظهارنامهٔ ارزش افزوده را کجا بدهم؟', 'اظهارنامه در سامانهٔ my.tax.gov.ir داده می‌شود؛ «گزارش مالیاتی» پکیج همان جمع‌بندی دوره‌ای را آماده می‌کند (مبالغ سرصورتحساب + تفکیک نرخ + CSV) تا حسابدار مستقیم در اظهارنامه بنویسد.'],
                        ['خطای سامانه گرفتم — کجا معنی‌اش را ببینم؟', 'در جزئیات همان صورتحساب: کد خطا با توضیح فارسی نمایش داده می‌شود (و اگر AI فعال باشد راهکار عملی هم می‌دهد). فهرست کامل کدها در بخش «خطاهای رایج» همین صفحه و رخدادهای فنی در «گزارش اجراها» است.'],
                    ] as $myQa)
                        <details class="my-details">
                            <summary>{{ $myQa[0] }}</summary>
                            <div class="my-details__body">
                                <p style="margin: 0; font-size: 13px; line-height: 2.1;">{{ $myQa[1] }}</p>
                            </div>
                        </details>
                    @endforeach
                </div>
            </div>

            {{-- ═══════════ مستندات فنی رسمی ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-code"></i></span>
                    <div>
                        <h5 class="my-card__title">برای توسعه‌دهندگان و حسابداران حساس</h5>
                        <p class="my-card__desc">سطح فنیِ پیاده‌سازی — مطابق مستندات رسمی نسخهٔ ۲</p>
                    </div>
                </div>
                <div class="my-kv">
                    <div class="my-kv__row"><span>احراز هویت</span><b class="my-mono" style="font-size: 12px;">GET /nonce → JWS RS256 ({nonce, clientId}) → Bearer</b></div>
                    <div class="my-kv__row"><span>کلید رمزنگاری سامانه</span><b class="my-mono" style="font-size: 12px;">GET /server-information (کش ۱ ساعت)</b></div>
                    <div class="my-kv__row"><span>ارسال صورتحساب</span><b class="my-mono" style="font-size: 12px;">JWS({header, body, payments}) → JWE RSA-OAEP-256/A256GCM → POST /invoice</b></div>
                    <div class="my-kv__row"><span>استعلام</span><b class="my-mono" style="font-size: 12px;">GET /inquiry-by-uid | /inquiry-by-reference-id</b></div>
                    <div class="my-kv__row"><span>سرصفحهٔ درخواست</span><b class="my-mono" style="font-size: 12px;">requestTraceId (GUID v4) + fiscalId</b></div>
                    <div class="my-kv__row">
                        <span>مستند رسمی کامل</span>
                        <a class="my-link" href="https://tp.tax.gov.ir/docs/docs/2.0/intro" target="_blank" rel="noopener">tp.tax.gov.ir/docs/docs/2.0/intro <i class="fas fa-arrow-up-right-from-square" style="font-size: 10px;"></i></a>
                    </div>
                </div>
                <div class="my-alert my-alert--info" style="margin-top: 14px;">
                    <i class="fas fa-check-double"></i>
                    <span>پیاده‌سازی پکیج با همین مستندات تطبیق داده شده است: هدر JWS با sigT تازه در هر امضا، x5c کامل، JWE با kid کلید سامانه، قواعد ریاضی قطعی و ساختار taxid با Verhoeff.</span>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ module_asset('MoadianYarPlus', 'js/my-admin.js') }}?v=1.6.0"></script>
@endpush
