<div dir="rtl">

# DEVELOPER.md — سند تحویل و ادامه‌دهی توسعهٔ «مودیان‌یار پلاس»

> **هدف این سند**: هر توسعه‌دهنده یا ایجنت هوشمندی که این پکیج را تحویل بگیرد، بدون پرسیدن سؤال بتواند ادامه‌اش را پیش ببرد: معماری، قراردادها، محیط تست، تله‌های شناخته‌شده و فرآیند انتشار.
>
> آخرین به‌روزرسانی: نسخهٔ **1.8.0**

---

## ۱) شناسنامهٔ پکیج

| مورد | مقدار |
|---|---|
| نام فنی (کلاس ماژول) | `MoadianYarPlus` |
| slug / alias | `moadian-yar-plus` |
| namespace | `Modules\MoadianYarPlus\` |
| view namespace | `moadianyarplus::` |
| نام composer | `modules/moadian-yar-plus` (type: `laravel-module`) |
| ریپو | `https://github.com/codivon/shop-pro-MoadianYarPlus-module` (branch `main`) |
| پکیج میزبان | فروشگاه‌ساز **shop-pro** (Laravel 13 + سیستم ماژول codivon) — ریپوی میزبان: `codivon/shop-pro-laravel-13` |
| PHP | `^8.2` (هدف واقعی استقرار: PHP 8.4 **بدون intl** روی هاست اشتراکی ایران) |
| وابستگی composer | `guzzlehttp/guzzle ^7.5` ، `phpseclib/phpseclib ^3.0` |
| نکتهٔ phpseclib | کتابخانه‌ها **همراه پکیج** در `lib/phpseclib3` و `lib/paragonie` کپی شده‌اند و با `app/Lib/PhpSecLibLoader.php` لود می‌شوند — روی هاستِ میزبان **هیچ `composer install` لازم نیست** |
| پرمیژن‌ها | `moadian-yar-plus` و زیرمجموعه‌ها: `invoices` ، `goods` ، `logs` ، `settings` (تعریف در `app/Permissions/ModulesPermissions.php`) |
| لایسنس | پاکت امضاشدهٔ «بازار پکیج‌ها» — `LicenseGuard` + میدل‌ور `CheckModuleLicense` (tag `moadian.license`) — **fail-closed با دورهٔ مهلت ۲۴ ساعته**؛ چک فقط هنگام باز شدن صفحات پکیج |

---

## ۲) فضای کاری و چرخهٔ توسعه (مهم!)

دو ریپو و یک قانون سینک:

```
/home/z/my-project/_work/modules/shop-pro-MoadianYarPlus-module   ← ریپوی مستقل ماژول (اینجا ویرایش کن)
/home/z/my-project/_work/shop-pro-laravel-13                       ← ریپوی میزبان shop-pro
/home/z/my-project/_work/shop-pro-laravel-13/Modules/MoadianYarPlus ← کپیِ سینک‌شدهٔ ماژول داخل میزبان (فقط با cp — هرگز ویرایش نکن)
/home/z/my-project/_work/shop-pro-laravel-13/public/modules/moadianyarplus ← assetهای منتشرشده (css/js/img)
```

چرخهٔ هر تغییر:

1. ویرایش در ریپوی ماژول.
2. سینک به میزبان: `cp -r` فایل‌های تغییرکرده از ریپوی ماژول به `Modules/MoadianYarPlus`.
3. اگر asset عمومی تغییر کرد: کپی به `public/modules/moadianyarplus/` + **بامپ کش** (بند ۸).
4. تست (بند ۹)، سپس commit در ریپوی ماژول و push.

قرارداد پیام کامیت: `release(vX.Y.Z): خلاصهٔ فارسی` یا `fix(vX.Y.Z): ...` با بولت‌های `- scope: توضیح`. پیام‌ها فارسی نوشته می‌شوند.

Push: ریموت `origin` با توکن داخل URL تنظیم است (`https://codivon:<token>@github.com/...`). اگر توکن عوض شد: `git remote set-url origin ...`.

---

## ۳) معماری کلی

### ۳-۱) Providers

| کلاس | نقش |
|---|---|
| `MoadianYarPlusServiceProvider` | منو با `ModuleMenuRegistry::add('moadianyarplus::back.partials.menu', 88)` ، mergeConfig با کلید `moadian-yar-plus` ، loadViewsFrom با namespace `moadianyarplus` ، ثبت Schedule (بند ۳-۴). **گارد fail-closed بوت**: اگر پکیج/لایسنس بسته باشد هیچ‌چیز (منو/Schedule) رجیستر نمی‌شود |
| `RouteServiceProvider` | فقط فایل `routes/admin.php` را با میدل‌ور `web` لود می‌کند (الگوی سایر ماژول‌های codivon) |
| `EventServiceProvider` | `App\Events\OrderPaid` → `Listeners/CreateDraftOnOrderPaid` |

### ۳-۲) روت‌ها و کنترلرها

پیشوند همهٔ روت‌ها: `admin/{admin_route_prefix()}/moadian-yar-plus` ، نام‌گذاری `admin.moadian.*` ، میدل‌ورها `['Admin', 'moadian.license']` + `can:moadian-yar-plus...`. فایل: `routes/admin.php`.

| کنترلر (`app/Http/Controllers/Back/`) | اکشن‌ها |
|---|---|
| `DashboardController` | `index` داشبورد سلامت + `healthAnalysis` (AJAX — تحلیل AI وضعیت) |
| `InvoicesController` | `index` , `show` , `print` , `store` , `storeManual` (صدور حضوری) , `validateInvoice` , `send` , `inquire` , `cancel` , `queue` , `poll` , `batchSend` , `createReturn` (ins=4) , `createCorrection` (ins=2) , `updateItems` , `buyer` |
| `WizardController` | ویزارد صدور گذشته‌نگر: `index` , `precheck` (POST) , `create` (POST — صدور گروهی پیش‌نویس، سقف ۵۰) |
| `GoodsController` | ماپینگ کالا: `index` , `search` , `products` , `import` (XML رسمی) , `map` , `aiSuggest` , `aiSuggestBatch` |
| `LogsController` | `index` گزارش اجراها |
| `ReportController` | گزارش مالیاتی شمسی: `index` , `export` (CSV) |
| `SettingsController` | `edit` , `update` , `testConnection` — کلید خصوصی/گواهی با `Crypt::encryptString` ذخیره و هرگز برنمی‌گردند |
| `GuideController` | صفحهٔ راهنما؛ شامل `const GUIDE_SLOTS` (۱۲ اسلات) و `static guideImages()` (بند ۷) |

⚠️ **نام متد اعتبارسنجی `validateInvoice` است نه `validate`** — `validate` با `ValidatesRequests::validate()` والد تداخل امضا داشت (FatalError نسخهٔ 1.4.1). عوضش نکنید.

### ۳-۳) میدل‌ورها

| کلاس | نقش |
|---|---|
| `JsonResponses` | همهٔ POSTهای پنل AJAX هستند؛ این میدل‌ور پاسخ‌های redirect+session (`back()->with('toast-...')`) را به JSON یکسان `{ok, level, message, redirect}` تبدیل می‌کند و خطای ۴۲۲ را با فیلدهای خطادار می‌فرستد (فرانتِ `my-admin.js` فیلدها را علامت می‌زند و توست مدرن با صف sessionStorage نشان می‌دهد) |
| `CheckModuleLicense` | tag `moadian.license` — صفحهٔ `errors/license_invalid.blade.php` روی لایسنس نامعتبر |

### ۳-۴) Listener و زمان‌بندی

- `CreateDraftOnOrderPaid` — **عمداً synchronous** (بدون ShouldQueue): ساخت پیش‌نویس فقط INSERT است و هاست‌های اشتراکی ایران معمولاً queue worker ندارند؛ هیچ تماس شبکه‌ای در آن انجام نمی‌شود و استثنای آن هرگز فلوی پرداخت را نمی‌شکند. این طراحی را تغییر ندهید.
- Schedule (در ServiceProvider): `moadian-yar-plus:poll-inquiries` — استعلام دوره‌ای با فاصلهٔ `poll_interval_minutes` و بچ `poll_batch_size`.

### ۳-۵) دستورهای Artisan

| signature | کار |
|---|---|
| `moadian-yar-plus:install-permissions {--remove}` | نصب/حذف پرمیژن‌ها |
| `moadian-yar-plus:poll-inquiries {--force}` | استعلام + قطعیت‌سازی (بدون گارد فاصله با --force) |
| `moadian-yar-plus:import-goods {path}` | ایمپورت `StuffIDs.xml` رسمی شناسه کالا |

### ۳-۶) سرویس‌ها (`app/Services/`)

| سرویس | نقش |
|---|---|
| `Crypto/JwsService` | امضای JWS **RS256** با هدر `x5c` (گواهی در هدر) |
| `Crypto/JweService` | رمزنگاری بدنهٔ فاکتور: **JWE(RSA-OAEP-256 + A256GCM) درون JWS RS256** |
| `Crypto/TaxIdService` | تولید TAXID نسخهٔ ۲ (بند ۶) — با وکتورهای تست SDKهای رسمی تطبیق داده شده |
| `Crypto/VerhoeffService` | رقم کنترل Verhoeff |
| `Crypto/Base64UrlService` | base64url استاندارد |
| `MoadianClient` | HTTP Guzzle به `requestsmanager/api/v2`؛ دریافت nonce → توکن JWS → Bearer با کش؛ toggle `verify_ssl` برای هاست‌های با CA قدیمی (پیش‌فرض روشن) |
| `InvoiceService` | چرخهٔ فاکتور: `createDraftForOrder` (idempotent)، اعتبارسنجی خودکار پیش‌نویس‌های `origin='auto'`، صف ارسال با اولویت مهلت قانونی و سقف تلاش `max_send_attempts` |
| `InvoiceMapper` | نگاشت سفارش → header/items؛ دو حالت `vat_mode` (inclusive/exclusive)؛ قاعدهٔ **قطع کردن نه گرد کردن**؛ تخفیف/ارسال/بازگشت وجه طبق دستورالعمل |
| `InvoiceValidator` | قواعد ریاضی جدول ۱ دستورالعمل + اجباری‌ها — هیچ فاکتوری که سامانه رد می‌کند به شبکه نمی‌رود |
| `InquiryService` | استعلام وضعیت و قطعیت‌سازی؛ خطای شبکه هرگز «رد قطعی» فرض نمی‌شود |
| `ErrorCatalog` | ترجمهٔ فارسی کدهای خطای سامانه |
| `CertificateInspector` | خواندن تاریخ انقضای گواهی از خود گواهی → هشدار داشبورد |
| `GoodsMapperService` | ایمپورت/جست‌وجوی شناسه کالا و خدمات |
| `WizardService` | ویزارد گذشته‌نگر: سفارش‌های پرداخت‌شدهٔ بدون صورتحساب، پرچم‌های کیفیت داده، صدور گروهی پیش‌نویس (تاریخ صدور = امروز، بدون ارسال خودکار، idempotent) |
| `AccountingBridgeService` | پل به پکیج حسابداری: `class_exists(\Modules\Accounting\Services\SyncService::class)` → `createInvoiceForOrder($order, true)` پس از قطعیت در محیط عملیاتی؛ اختیاری و پیش‌فرض خاموش (`accounting_bridge_enabled`) |
| `AiAssistantService` | دستیار AI (بند ۱۰) |
| `LicenseGuard` | اعتبارسنجی پاکت امضاشدهٔ بازار |
| استثناها | `MoadianConfigurationException` , `MoadianRejectionException` , `MoadianTransportException` |

### ۳-۷) مدل‌ها و دیتابیس

جداول (پیشوند یکسان `moadian_yar_plus_`):

| جدول | نکات کلیدی |
|---|---|
| `_settings` | KV با مدل `MoadianSetting::get/set/enabled` — زنجیرهٔ خواندن: DB → `config('moadian-yar-plus.defaults.KEY')` → پیش‌فرض پارامتر؛ کش استاتیک per-request؛ قبل از migrate هم کار می‌کند |
| `_invoices` | وضعیت‌ها: `draft → validated → queued → sending → pending → success` + `failed` + `cancelled`. ستون‌های کلیدی: `inty`(1/2/3) `ins`(1/2/3/4) `inp` `taxid`(unique) `inno` `irtaxid` `tob/tinb/bid/bpc` `tprdis/tdis/tadis/tvam/todam/tbill` `setm` `uid` `reference_number` `error_code/error_message` `attempts` `sent_at/accepted_at/cancelled_at` `meta`(JSON — اسنپ‌شات تاریخی payload) و ایندکس‌های `(status,environment)` و `(environment,created_at)` |
| `_invoice_items` | ردیف‌ها با `sstid/sstt/am` و مبالغ `exrts/ssrv/tsstam/adis/vam/vra` و `moadian_yar_plus_invoice_id` |
| `_goods` و `_product_mappings` | کاتالوگ شناسهٔ رسمی کالا + نگاشت محصول فروشگاه → `sstid` |
| `_logs` | لاگ هر عملیات با کانتکست (بدون کلید/گواهی) |

مایگریشن‌ها: `database/migrations/2026_11_01_0000{01..05}_*.php`. ⚠️ روی ستون‌های TEXT ایندکس نسازید (خطای 1170 MySQL — سابقهٔ نسخهٔ 1.4.0).

---

## ۴) تنظیمات (`config/config.php` — کلید `moadian-yar-plus.defaults`)

همهٔ کلیدها (مقدار پیش‌فرض):

```
moadian_yar_plus_enabled=1        auto_draft_enabled=1            auto_send_enabled=0
environment=sandbox               live_base_url=https://tp.tax.gov.ir/requestsmanager/api/v2
sandbox_base_url=https://sandboxrc.tax.gov.ir/requestsmanager/api/v2
fiscal_memory_id=''               seller_tins=''                  private_key='' (رمزنگاری‌شده)
certificate='' (رمزنگاری‌شده)     inty_default=1                  inp_default=1
payment_method_default=5          settlement_method_default=1     measurement_unit_default=1627
fallback_goods_id=2720000166053   shipping_goods_id=2720000166053 vat_default=10
vat_mode=inclusive                currency_unit=rial              send_deadline_days=7
poll_interval_minutes=10          poll_batch_size=20              poll_after_minutes=5
max_send_attempts=5               batch_send_size=15              ai_enabled=1
accounting_bridge_enabled=0       debug_log_enabled=0             verify_ssl=1
```

## ۵) پروتکل مودیان نسخهٔ ۲ — برگهٔ تقلب

- **Endpoints**: عملیاتی `https://tp.tax.gov.ir/requestsmanager/api/v2` — سندباکس `https://sandboxrc.tax.gov.ir/requestsmanager/api/v2` (قابل ویرایش در تنظیمات؛ قبل از تست با مستندات شرکت نرم‌افزاری تطبیق داده شود).
- **احراز هویت**: nonce → امضای JWS **RS256** با هدر `x5c` → توکن Bearer (با کش تا انقضا).
- **ارسال فاکتور**: بدنه = **JWE (RSA-OAEP-256 + A256GCM) درون JWS RS256** → `POST /invoice` با `{requestTraceId, fiscalId}`.
- **TAXID v2**: `clientId` + hex۵(روز epoch) + hex۱۰(شمارهٔ سریال فاکتور) + رقم کنترل **Verhoeff** — یک‌بار تولید و برای همیشه ثابت (ضد خطای `0300101`).
- **انواع (ins)**: `1` اصلی، `2` اصلاحی، `3` ابطالی، `4` برگشت از فروش — **2/3/4 الزاماً با `irtaxid`** (taxid فاکتور مرجع).
- **سایر کدها**: `inty` 1/2/3 (نوع اول/دوم/سوم)، `setm` 1 نقدی / 2 نسیه (ترکیبی=3 پشتیبانی نمی‌شود)، `inp=1`، `trn` فقط رقم تا ۱۴ نویسه، `tob` 1 حقیقی/2 حقوقی/3 مشارکت/4 غیرایرانی.
- **مهلت ارسال**: ۷ روز از تاریخ صدور (`send_deadline_days`).
- **قاعدهٔ مبالغ**: قطع کردن نه گرد کردن؛ حالت `inclusive` یعنی مالیات از داخل قیمت استخراج می‌شود (رایج فروشگاه ایران) — اختلاف ۱-۲ ریالی با مبلغ پرداخت ذاتیِ قاعده است.
- **ابطال**: حذف فاکتور ثبت‌شده وجود ندارد؛ فقط صورتحساب ابطالی + استعلام موفق → ثبت ابطال قطعی.
- مبنا: دستورالعمل رسمی RC_IITP.IS و دستورالعمل فنی اتصال نسخهٔ ۲ (`tp.tax.gov.ir/docs/docs/2.0/intro`).

---

## ۶) سیستم راهنما و اسلات‌های تصویر

- `GuideController::GUIDE_SLOTS` — ۱۲ اسلات نام‌گذاری‌شده:
  `step1-my-tax-login` , `step1-tax-password` , `step2-karpooshe-login` , `step2-certificate` , `step2-openssl-export` , `step3-fiscal-id` , `step4-package-settings` , `step4-test-connection` , `step5-stuffid-download` , `step5-goods-mapping` , `step6-invoice-send` , `step7-report-tax`
- **همهٔ ۱۲ اسلات تصویر دارند** (از نسخهٔ 1.8.1) و **از نسخهٔ 1.8.2 پکیج کاملاً خودکفاست** — تصویرِ همراه پکیج بدون هیچ دستور اضافه‌ای نمایش داده می‌شود. ترکیب تصاویر: اسکرین‌شات‌های واقعی پرتال‌های رسمی (my.tax.gov.ir، پرتال جامع/کارپوشه، مرکز صدور گواهی، سامانهٔ دریافت شناسهٔ کالا) + اسکرین‌شات‌های واقعی صفحات خود پکیج (گرفته‌شده از اجرای واقعی ماژول) + نمای ترمینال دستورهای OpenSSL.
- **زنجیرهٔ خودکفایی (رفع باگ «تصویر هست ولی نمایش داده نمی‌شود» در 1.8.2)** — کلاس `app/Support/GuideImagePublisher.php`:
  1. `publishShipped()` — در بوت پروایدر و همچنین بارگذاری صفحهٔ راهنما، هر تصویرِ همراه پکیج (`Modules/MoadianYarPlus/public/img/guide/`) که در پوشهٔ عمومی میزبان نیست کپی می‌شود به `public/modules/moadianyarplus/img/guide/` — فقط فایل مفقود؛ **تصویر جایگزین‌شدهٔ کاربر هرگز بازنویسی نمی‌شود**؛ خطا (public فقط‌خواندنی) بی‌صدا رد می‌شود.
  2. `scan()` — اسکن چندمحلی با اولویت: دو واریانت پوشهٔ عمومی میزبان (`moadianyarplus` سپس `moadian-yar-plus`) و در نهایت پوشهٔ خود پکیج (پشتیبان). خروجی: «نام اسلات ⇒ `{file, url, source}`» — URL آمادهٔ نمایش.
  3. **روت پشتیبان** `GET guide-image/{slot}` → `GuideController@image` (`admin.moadian.guide-image`): تصویر را مستقیم از پوشهٔ پکیج سرو می‌کند؛ برای هاست‌هایی که public فقط‌خواندنی است. گارد نام اسلات با رجکس `[a-z0-9\-]+` + فیلتر پسوند.
- جایگزینی تصویر توسط کاربر: فایل واقعی را با همان نام اسلات در `public/modules/moadianyarplus/img/guide/` بگذارید — اسکن میزبانی، نسخهٔ میزبان را بر می‌گرداند (اولویت با کاربر).
- پارشیال `resources/views/back/partials/guide-shot.blade.php`: **فقط وقتی تصویر موجود باشد رندر می‌شود — بدون تصویر هیچ‌چیز نمایش داده نمی‌شود (بدون قاب placeholder)**. تصویر → `<img src="{{ $myShot['url'] }}">`.
- helper `module_asset()` میزبان (در `bootstrap/helpers.php`): نام پوشه را بین `moadian-yar-plus` (kebab) و `moadianyarplus` (lowercase) از دیسک چک می‌کند — URLهای تصاویر راهنما مستقیماً از خروجی `scan()` می‌آیند (بدون اتکا به حدس helper).
- تصویر شاخص پکیج: `docs/assets/featured.png` در ریپو + نسخهٔ سروِشده در `public/modules/moadianyarplus/img/featured.png`.
- صفحهٔ معرفی آمادهٔ CKEditor: `docs/landing.html` (بند ۱۱).

## ۷) قراردادهای UI پنل (الزامی برای همهٔ ویوهای جدید)

- همهٔ صفحات داخل ریشهٔ کلاس `.my-scope`؛ استایل‌ها در `resources/assets/css/my-admin.css` (کلاس‌های `my-card`, `my-steps`, `my-list`, `my-btn`, `my-badge`, `my-alert`, `my-empty`, `my-toggle`, `my-kv`, `my-grid`, `my-date`, `my-inline`, `my-guide-shot`, `my-mono`, `my-toast`).
- **تم تیرهٔ پنل کلاس‌محور است**: `html.dark .my-scope { ... متغیرها }` — هر استایل جدید باید در همان بلوک هم بازتعریف شود. معماری CSS «متغیرمحور» است؛ رنگ خام ننویسید، از متغیرها استفاده کنید.
- تاریخ: `Modules\MoadianYarPlus\Support\JalaliDate` (بند ۹-۲) + JSهای `my-pickers.js` و `my-datepicker.css`.
- آیکون‌ها: Font Awesome (از خود پنل میزبان).
- **بامپ کش**: در همهٔ ویوها assetها با `?v=x.y.z` صدا زده می‌شوند؛ با هر تغییر CSS/JS این عدد را در **همهٔ** صفحات بامپ کنید (الان `v=2.0.0`).

## ۸) تست محلی — دستورالعمل دقیق

### ۸-۱) هارنس گزارش (الگوی موجود)

- فایل هارنس: `/home/z/my-project/_work/moadian-report-test.php` — کرنل را بوت می‌کند، ادمین + ۴ فاکتور نمونه (شامل ins=4) می‌سازد، `ReportController@index/export` را مستقیم صدا می‌زند و Blade واقعی را رندر می‌کند.
- PHP محلی ثابت: `/tmp/php` (باینری استاتیک 8.4.23 از static-php.dev — **بدون intl**، عیناً شبیه‌ساز هاست اشتراکی برای تست مسیر فالبک `JalaliDate`؛ pdo_sqlite/mbstring/openssl/dom/gd/zip دارد). اگر پس از پاک‌شدن /tmp نبود: `curl -sL -o /tmp/php84.tar.gz "https://dl.static-php.dev/static-php-cli/common/php-8.4.23-cli-linux-x86_64.tar.gz" && tar xzf /tmp/php84.tar.gz -C /tmp`
- همیشه با `env -u DATABASE_URL` اجرا کنید؛ `.env` میزبان تست به sqlite (`database/local-test.sqlite`) اشاره دارد؛ مارکر نصب `storage/installed`؛ `modules_statuses.json` شامل `{"MoadianYarPlus": true}`؛ حلقهٔ مایگریشن با اسکریپت `/tmp/migloop.sh`.

### ۸-۲) درس حیاتی: هارنس SQLite خطاهای MySQL را نمی‌گیرد

سابقهٔ نسخهٔ 1.7.0: alias رزرو MySQL (`COUNT(*) as lines`) در SQLite بدون خطا کار می‌کرد ولی روی سرور واقعی **MySQL 1064** می‌داد. پس:

1. بعد از هر تغییر raw SQL (`selectRaw/groupBy/orderBy`)، **دستی** همهٔ aliasها را بازرسی کنید.
2. alias فقط underscore-safe: `line_count`, `stat_day`, `lines_count`, ...
3. واژه‌های رزرو چک‌لیست: `lines` , `rank` , `groups` , `system` , `order` , `condition` , `usage` , `day` و هر نام جدول‌بندی MySQL.
4. ستون‌های queryهای join را کامل‌نام کنید (`moadian_yar_plus_invoices.created_at`) — سابقهٔ خطای 1052 ambiguous `created_at` (نسخهٔ 1.6.0).

## ۹) نکات محیطی ایران (دلایل طراحی — عوض نکنید)

- PHP بدون intl → `JalaliDate` مسیر اصلی `IntlDateFormatter(persian)` و فالبک الگوریتم حسابی ۳۳ ساله دارد.
- بدون queue worker → Listener همگام؛ صف ارسال با کرون اجرا می‌شود نه queue.
- CAهای قدیمی هاست‌ها → toggle `verify_ssl`.
- ارقام فارسی در نمایش تاریخ شمسی (درخواست محصولی).

## ۱۰) یکپارچگی با پکیج‌های دیگر اکوسیستم

| پکیج | نوع وابستگی | نقطهٔ اتصال |
|---|---|---|
| هستهٔ فروشگاه‌ساز shop-pro | **الزامی** | سیستم ماژول (`module_path`, `module_asset`, `ModuleMenuRegistry`, `admin_route_prefix`)، رویداد `App\Events\OrderPaid`، پرمیژن‌ها، لایسنس بازار |
| پکیج هوش مصنوعی (`Modules\ArtificialIntelligence`) | اختیاری — با `class_exists` گارد شده | `AiProviderRegistry` برای اجرای پرامپت‌ها + `AiSetting::enabled('ai_enabled')`؛ `AiAssistantService::suggestGoodsMapping` , `analyzeHealth` , `analyzeWizardBatch` — فقط «پیشنهاد» می‌دهد، تأیید با ادمین؛ UI با `@if($aiAvailable)` شرطی است |
| پکیج حسابداری (`Modules\Accounting`) | اختیاری — با `class_exists` گارد شده | `SyncService::createInvoiceForOrder($order, true)` پس از قطعیت در محیط عملیاتی؛ idempotent؛ پیش‌فرض خاموش |

**قانون طلایی**: هر وابستگی به پکیج دیگر باید با `class_exists` گارد شود تا نبودِ آن هرگز FatalError ندهد.

## ۱۱) خروجی‌های مستندات این ریپو

| فایل | کاربرد |
|---|---|
| `README.md` | معرفی محصولی + جدول تاریخچهٔ نسخه‌ها (CHANGELOG واقعی همین‌جاست) |
| `docs/DEVELOPER.md` | همین سند — تحویل به توسعه‌دهنده/ایجنت |
| `docs/landing.html` | صفحهٔ معرفی آمادهٔ جای‌گذاری در CKEditor (استایل‌های inline — بدون وابستگی) |
| `docs/assets/featured.png` | تصویر شاخص پکیج (کپی سروِشده: `public/modules/moadianyarplus/img/featured.png`) |

## ۱۲) چک‌لیست انتشار نسخهٔ جدید

1. `module.json`: بامپ `version` + به‌روزرسانی `description` (توضیح بلند فارسی).
2. `composer.json`: بامپ `version`.
3. `README.md`: افزودن ردیف جدید به جدول «تاریخچهٔ نسخه‌ها».
4. اگر CSS/JS تغییر کرد: بامپ `?v=` در **همهٔ** ویوها.
5. سینک `cp -r` به `Modules/MoadianYarPlus` میزبان + assetهای عمومی به `public/modules/moadianyarplus/`.
6. اجرای هارنس محلی (بند ۸) + بازرسی دستی raw SQLها (بند ۸-۲).
7. کامیت فارسی با الگوی `release(vX.Y.Z): ...` و push به `origin main`.

## ۱۳) بک‌لاگ و ایده‌های شناخته‌شده

- تسویهٔ ترکیبی `setm=3` (نیازمند `cap/insp` سامانه).
- گسترش دستیار AI (پیش‌بینی رد شدن فاکتور پیش از ارسال).
- صفحهٔ تنظیمات پیشرفتهٔ سندباکس/عملیاتی جداگانه.
- افزودن اسکرین‌شات‌های واقعی به اسلات‌های راهنما — **انجام شد در 1.8.1** (۱۲ اسلات کامل؛ پرتال‌های رسمی + صفحات خود پکیج + ترمینال OpenSSL).
- تگ انتشار (`git tag vX.Y.Z`) پس از هر ریلیز.

</div>
