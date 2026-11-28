@extends(\App\Support\ActivePanel::layoutToExtend())

@section('title', 'راهنما و آموزش مودیان‌یار پلاس')

@push('styles')
    <link rel="stylesheet" href="{{ module_asset('MoadianYarPlus', 'css/my-admin.css') }}?v=1.1.0">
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
                        <p class="my-page-desc">ثبت‌نام در سامانه مودیان، راه‌اندازی پکیج و قواعد مهم صورتحساب الکترونیکی</p>
                    </div>
                </div>
                <div class="my-page-side">
                    <a href="{{ route('admin.moadian.settings.edit') }}" class="my-btn my-btn--ghost"><i class="fas fa-gear"></i> تنظیمات</a>
                </div>
            </div>

            {{-- ═══════════ گام‌به‌گام ثبت‌نام و راه‌اندازی ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-list-ol"></i></span>
                    <div>
                        <h5 class="my-card__title">راه‌اندازی گام‌به‌گام</h5>
                        <p class="my-page-desc" style="margin-top: 2px;">از ثبت‌نام در سامانه مودیان تا اولین ارسال موفق</p>
                    </div>
                </div>
                <ol class="my-steps">
                    <li>
                        <b>ثبت‌نام در سامانه مودیان</b> — وارد <span class="my-mono">my.tax.gov.ir</span> شوید، با کد ملی و رمز دوم مالیاتی وارد شده و در بخش «نظام سلامت مالیاتی» ثبت‌نام/ورود کنید.
                    </li>
                    <li>
                        <b>دریافت کلید و گواهی</b> — از ادارهٔ مالیات (استان مرکز) کلید خصوصی و گواهی امضای دیجیتال (کلید عمومی امضاکننده) را دریافت کنید. برای اشخاص حقوقی، گواهی از پنل سازمان صادر می‌شود.
                    </li>
                    <li>
                        <b>ورود به کارپوشه و ثبت کلید عمومی</b> — در کارپوشهٔ <span class="my-mono">tp.tax.gov.ir</span> با کلید خصوصی احراز هویت کنید، کلید عمومی را آپلود کنید و «شناسهٔ یکتای حافظهٔ مالیاتی» ۶ کاراکتری را دریافت کنید.
                    </li>
                    <li>
                        <b>ورود اطلاعات در تنظیمات پکیج</b> — کلید خصوصی، گواهی، شناسهٔ حافظهٔ مالیاتی و کد اقتصادی را در <a href="{{ route('admin.moadian.settings.edit') }}" class="my-link">تنظیمات</a> وارد و ذخیره کنید.
                    </li>
                    <li>
                        <b>تست اتصال</b> — با دکمهٔ «تست اتصال به سامانه» صحت احراز هویت و حافظهٔ مالیاتی را بررسی کنید؛ نتیجه در گزارش اجراها ثبت می‌شود.
                    </li>
                    <li>
                        <b>ایمپورت شناسه کالا</b> — فایل <span class="my-mono">StuffIDs.xml</span> را از <span class="my-mono">stuffid.tax.gov.ir</span> دانلود و از صفحهٔ ماپینگ کالا بارگذاری کنید.
                    </li>
                    <li>
                        <b>ماپینگ محصولات</b> — برای هر محصول فروشگاه، شناسهٔ رسمی کالا/خدمت و در صورت نیاز واحد اندازه‌گیری و نرخ مالیات اختصاصی را ثبت کنید.
                    </li>
                    <li>
                        <b>شروع با سندباکس سپس محیط عملیاتی</b> — اول چند صورتحساب را در محیط سندباکس بفرستید و چرخهٔ ارسال/استعلام را تأیید کنید؛ سپس در تنظیمات محیط را به «عملیاتی» تغییر دهید.
                    </li>
                </ol>
            </div>

            {{-- ═══════════ نکات مهم ═══════════ --}}
            <div class="my-grid my-grid--2">
                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip my-card__chip--amber"><i class="fas fa-hourglass-half"></i></span>
                        <div>
                            <h5 class="my-card__title">مهلت ۷ روزه و ابطال</h5>
                            <p class="my-card__desc">قواعدی که رعایتشان اجباری است</p>
                        </div>
                    </div>
                    <ul class="my-list">
                        <li><i class="fas fa-circle"></i> مهلت قانونی ارسال صورتحساب، <b>۷ روز</b> از تاریخ صدور است — پس از آن سامانه صورتحساب را رد می‌کند. مهلت در جدول صورتحساب‌ها با بج رنگی نمایش داده می‌شود.</li>
                        <li><i class="fas fa-circle"></i> حذف صورتحساب وجود ندارد — صورتحساب ثبت‌شده فقط با صدور صورتحساب <b>ابطالی</b> (موضوع ins = ۳) لغو می‌شود؛ دکمهٔ ابطال فقط برای صورتحساب‌های ثبت‌شدهٔ موفق فعال است.</li>
                        <li><i class="fas fa-circle"></i> شناسهٔ منحصربه‌فرد مالیاتی (taxid) پس از تولید هرگز بازتولید نمی‌شود — ارسال تکراری همان taxid با خطای یکتایی رد می‌شود.</li>
                        <li><i class="fas fa-circle"></i> مبالغ ریالی با قاعدهٔ «قطع کردن» (نه گرد کردن) محاسبه می‌شوند — قواعد R1 تا R14 دستورالعمل در اعتبارسنجی داخلی پکیج کنترل می‌شوند.</li>
                        <li><i class="fas fa-circle"></i> وضعیت هر ارسال با «استعلام» مشخص می‌شود؛ صورتحساب‌های «در انتظار نتیجه» به‌صورت خودکار با کرون استعلام می‌شوند.</li>
                    </ul>
                </div>

                <div class="my-card">
                    <div class="my-card__head">
                        <span class="my-card__chip"><i class="fas fa-robot"></i></span>
                        <div>
                            <h5 class="my-card__title">دستیار هوش مصنوعی</h5>
                            <p class="my-card__desc">وضعیت: <span class="my-badge {{ $aiAvailable ? 'my-badge--ok' : 'my-badge--muted' }}">{{ $aiAvailable ? 'فعال' : 'غیرفعال' }}</span></p>
                        </div>
                    </div>
                    <ul class="my-list">
                        <li><i class="fas fa-circle"></i> <b>پیشنهاد شناسه کالا</b> — با تحلیل نام و توضیحات محصول، شناسهٔ رسمی مناسب پیشنهاد می‌شود؛ در صفحهٔ ماپینگ محصولات قابل استفاده است.</li>
                        <li><i class="fas fa-circle"></i> <b>توضیح فارسی خطاهای سامانه</b> — کد خطای مودیان (مانند 0300101 یا 0204101) با راهکار عملی فارسی توضیح داده می‌شود؛ در صفحهٔ جزئیات صورتحساب نمایش داده می‌شود.</li>
                        @if ($aiAvailable)
                            <li><i class="fas fa-circle"></i> پیشنهادها فقط راهنمایند — مسئولیت تأیید نهایی شناسه با کاربر است؛ همیشه شرح شناسهٔ انتخابی را بازبینی کنید.</li>
                        @else
                            <li><i class="fas fa-circle"></i> برای فعال‌سازی، پکیج «هوش مصنوعی» را نصب/فعال کنید و کلید <span class="my-mono">ai_enabled</span> در تنظیمات روشن باشد.</li>
                        @endif
                    </ul>
                </div>
            </div>

            {{-- ═══════════ خطاهای رایج ═══════════ --}}
            <div class="my-card">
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

            {{-- ═══════════ صدور دستی و چاپ (فاز ۳) ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-pen-to-square"></i></span>
                    <div>
                        <h5 class="my-card__title">صدور دستی صورتحساب و چاپ</h5>
                        <p class="my-card__desc">برای فروش‌هایی که از سفارش فروشگاه عبور نمی‌کنند</p>
                    </div>
                </div>
                <ul class="my-list">
                    <li><i class="fas fa-circle"></i> <b>چه زمانی صدور دستی؟</b> برای فروش حضوری یا پایانهٔ فروشگاهی که در فروشگاه سفارش ثبت نشده — از صفحهٔ صورتحساب‌ها با دکمهٔ «صدور دستی». برای سفارش‌های فروشگاه نیازی به صدور دستی نیست؛ پیش‌نویس با پرداخت سفارش خودکار ساخته می‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>قواعد خریدار</b> — در «نوع اول»، «کد/شناسهٔ ملی» برای همهٔ خریداران الزامی است؛ برای خریدار <b>حقوقی</b>، «شمارهٔ اقتصادی» نیز الزامی است و برای خریدار <b>حقیقی</b>، «کد پستی» هم لازم است (قاعدهٔ سامانه مودیان). با انتخاب «نوع دوم» کادر خریدار و پرداخت مخفی می‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>جست‌وجوی شناسه کالا</b> — در هر ردیف با دکمهٔ «جست‌وجو» می‌توانید شناسهٔ رسمی را از فهرست ایمپورت‌شده پیدا کنید؛ با انتخاب نتیجه، شرح و نرخ رسمی ارزش افزوده به‌صورت خودکار پر می‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>قاعدهٔ محاسبه</b> — مبالغ ریالی با «قطع کردن اعشار» (نه گرد کردن) محاسبه می‌شوند؛ جمع هر ردیف و جمع کل صفحه در حین تایپ به‌روزرسانی می‌شود و نتیجهٔ نهایی در سرور با همان قاعده بازمحاسبه می‌گردد.</li>
                    <li><i class="fas fa-circle"></i> <b>چاپ صورتحساب</b> — در صفحهٔ جزئیات هر صورتحساب، دکمهٔ «چاپ صورتحساب» نسخهٔ چاپی را در پنجرهٔ جدید باز می‌کند؛ نسخهٔ چاپی شامل سرصورتحساب، ردیف‌ها، جمع‌بندی و پرداخت‌هاست.</li>
                </ul>
            </div>

            {{-- ═══════════ پل حسابداری و تحلیل هوشمند (فاز ۳) ═══════════ --}}
            <div class="my-card">
                <div class="my-card__head">
                    <span class="my-card__chip"><i class="fas fa-link"></i></span>
                    <div>
                        <h5 class="my-card__title">پل حسابداری و تحلیل هوشمند</h5>
                        <p class="my-card__desc">اتصال به پکیج حسابداری و ابزارهای کمکی تحلیل وضعیت</p>
                    </div>
                </div>
                <ul class="my-list">
                    <li><i class="fas fa-circle"></i> <b>پل حسابداری</b> — کلید «پل حسابداری» در تنظیمات؛ فقط در محیط <b>عملیاتی</b> و پس از ثبت موفق صورتحساب، سند فروش سفارش در پکیج حسابداری اطمینان‌پذیری می‌شود؛ سازوکار اطمینان‌پذیر است (سند تکراری نمی‌سازد) و هیچ‌گاه جریان صدور/ارسال صورتحساب را متوقف نمی‌کند.</li>
                    <li><i class="fas fa-circle"></i> <b>هشدار انقضای گواهی</b> — اگر گواهی امضای دیجیتال نزدیک انقضا باشد یا منقضی/غیرقابل خواندن شده باشد، داشبورد هشدار رنگی نمایش می‌دهد؛ گواهی جدید را پیش از انقضا در تنظیمات ثبت کنید تا ارسال صورتحساب قطع نشود.</li>
                    <li><i class="fas fa-circle"></i> <b>تحلیل هوشمند وضعیت</b> — دکمهٔ «تحلیل وضعیت» در داشبورد، خلاصهٔ وضعیت پکیج و پیشنهاد اقدام بعدی را می‌سازد؛ بدون پکیج هوش مصنوعی هم تحلیل پایهٔ قاعده‌محور کار می‌کند و با فعال‌بودن AI تحلیل عمیق‌تر ارائه می‌شود.</li>
                    <li><i class="fas fa-circle"></i> <b>نگاشت گروهی کالا</b> — در صفحهٔ «ماپینگ محصولات»، دکمهٔ «شروع نگاشت گروهی» محصولات بدون شناسه را پنج‌تا پنج‌تا با AI نگاشت می‌کند؛ نتیجهٔ هر محصول در گزارش زیر دکمه ثبت می‌شود و پس از پایان، فهرست را با «بازخوانی فهرست» تازه کنید.</li>
                </ul>
            </div>

        </div>
    </div>
</div>
@endsection
