<?php

/**
 * روت‌های ادمین پکیج مودیان‌یار پلاس — قرارداد ماژول‌ها
 * (الگوی DigiPay/CustomerClub/Logistics/Accounting): prefix + name +
 * middleware در همین فایل؛ RouteServiceProvider فقط فایل را با
 * middleware('web') لود می‌کند. 'Admin' میدل‌ور هسته است.
 */

use Illuminate\Support\Facades\Route;
use Modules\MoadianYarPlus\Http\Controllers\Back\DashboardController;
use Modules\MoadianYarPlus\Http\Controllers\Back\GoodsController;
use Modules\MoadianYarPlus\Http\Controllers\Back\GuideController;
use Modules\MoadianYarPlus\Http\Controllers\Back\InvoicesController;
use Modules\MoadianYarPlus\Http\Controllers\Back\LogsController;
use Modules\MoadianYarPlus\Http\Controllers\Back\ReportController;
use Modules\MoadianYarPlus\Http\Controllers\Back\SettingsController;
use Modules\MoadianYarPlus\Http\Controllers\Back\WizardController;

Route::prefix('admin/' . admin_route_prefix() . '/moadian-yar-plus')
    ->name('admin.moadian.')
    ->middleware(['Admin', 'moadian.license'])
    ->group(function () {

        // ===== داشبورد =====
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware(['can:moadian-yar-plus'])
            ->name('dashboard');

        // تحلیل وضعیت پکیج با هوش مصنوعی (یا خلاصهٔ قطعی) — AJAX داشبورد
        Route::post('health-analysis', [DashboardController::class, 'healthAnalysis'])
            ->middleware(['can:moadian-yar-plus'])
            ->name('dashboard.health-analysis');

        // ===== صورتحساب‌ها =====
        Route::get('invoices', [InvoicesController::class, 'index'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.index');

        // ⚠️ فرم صورتحساب دستی — باید قبل از روت invoices/{invoice} ثبت شود
        // (وگرنه واژهٔ «manual» پارامتر {invoice} می‌شود)
        Route::get('invoices/manual', [InvoicesController::class, 'createManual'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.manual');

        // ویزارد صدور گذشته‌نگر (فاز ۴) — فهرست + پیش‌بررسی + صدور گروهی
        // ⚠️ قبل از روت invoices/{invoice} — «wizard» نباید پارامتر شود
        Route::get('invoices/wizard', [WizardController::class, 'index'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.wizard');

        Route::post('invoices/wizard/precheck', [WizardController::class, 'precheck'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.wizard-precheck');

        Route::post('invoices/wizard/create', [WizardController::class, 'create'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.wizard-create');

        Route::get('invoices/{invoice}', [InvoicesController::class, 'show'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.show');

        // نسخهٔ چاپی صورتحساب — سند مستقل قابل پرینت
        Route::get('invoices/{invoice}/print', [InvoicesController::class, 'print'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.print');

        // ساخت پیش‌نویس دستی برای سفارش
        Route::post('invoices', [InvoicesController::class, 'store'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.store');

        // ⚠️ ذخیرهٔ صورتحساب دستی — قبل از ناحیهٔ روت‌های POST با {invoice}
        Route::post('invoices/manual', [InvoicesController::class, 'storeManual'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.store-manual');

        // ویرایش اطلاعات خریدار (کد اقتصادی/کد ملی/کد پستی)
        Route::put('invoices/{invoice}/buyer', [InvoicesController::class, 'updateBuyer'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.buyer');

        // اعتبارسنجی / ارسال / استعلام / ابطال / صف / استعلام انبوه
        Route::post('invoices/{invoice}/validate', [InvoicesController::class, 'validateInvoice'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.validate');

        Route::post('invoices/{invoice}/send', [InvoicesController::class, 'send'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.send');

        Route::post('invoices/{invoice}/inquire', [InvoicesController::class, 'inquire'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.inquire');

        Route::post('invoices/{invoice}/cancel', [InvoicesController::class, 'cancel'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.cancel');

        Route::post('invoices/{invoice}/queue', [InvoicesController::class, 'queue'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.queue');

        Route::post('invoices/poll', [InvoicesController::class, 'poll'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.poll');

        // ارسال دسته‌جمعی — چک‌باکس‌های لیست
        Route::post('invoices/batch-send', [InvoicesController::class, 'batchSend'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.batch-send');

        // برگشت از فروش (ins=4) — کامل یا جزئی
        Route::post('invoices/{invoice}/return', [InvoicesController::class, 'createReturn'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.return');

        // اصلاحیه (ins=2) — ساخت پیش‌نویس قابل ویرایش
        Route::post('invoices/{invoice}/correct', [InvoicesController::class, 'createCorrection'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.correct');

        // ویرایش ردیف‌های اصلاحیه + بازمحاسبهٔ رسمی
        Route::post('invoices/{invoice}/items', [InvoicesController::class, 'updateItems'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('invoices.items');

        // ===== ماپینگ کالا =====
        Route::get('goods', [GoodsController::class, 'index'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.index');

        Route::get('goods/search', [GoodsController::class, 'search'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.search');

        Route::get('goods/products', [GoodsController::class, 'products'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.products');

        Route::post('goods/import', [GoodsController::class, 'import'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.import');

        Route::post('goods/map', [GoodsController::class, 'map'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.map');

        Route::delete('goods/map', [GoodsController::class, 'unmap'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.unmap');

        Route::post('goods/ai-suggest', [GoodsController::class, 'aiSuggest'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.ai-suggest');

        // پیشنهاد دسته‌جمعی شناسهٔ کالا برای محصولات بدون ماپینگ
        Route::post('goods/ai-suggest-batch', [GoodsController::class, 'aiSuggestBatch'])
            ->middleware(['can:moadian-yar-plus.goods'])
            ->name('goods.ai-suggest-batch');

        // ===== لاگ‌ها =====
        Route::get('logs', [LogsController::class, 'index'])
            ->middleware(['can:moadian-yar-plus.logs'])
            ->name('logs.index');

        // ===== گزارش مالیاتی شمسی =====
        Route::get('report', [ReportController::class, 'index'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('report');

        Route::get('report/export', [ReportController::class, 'export'])
            ->middleware(['can:moadian-yar-plus.invoices'])
            ->name('report.export');

        // ===== تنظیمات =====
        Route::get('settings', [SettingsController::class, 'edit'])
            ->middleware(['can:moadian-yar-plus.settings'])
            ->name('settings.edit');

        Route::post('settings', [SettingsController::class, 'update'])
            ->middleware(['can:moadian-yar-plus.settings'])
            ->name('settings.update');

        // تست اتصال به سامانه (fiscal-information)
        Route::post('settings/test-connection', [SettingsController::class, 'testConnection'])
            ->middleware(['can:moadian-yar-plus.settings'])
            ->name('settings.test-connection');

        // ===== راهنما =====
        Route::get('guide', [GuideController::class, 'index'])
            ->middleware(['can:moadian-yar-plus'])
            ->name('guide');

        // سرو تصویر راهنما از پوشهٔ خود پکیج — پشتیبان وقتی انتشار به پوشهٔ
        // عمومی میزبان ممکن نیست (public فقط‌خواندنی). گارد مسیر در کنترلر.
        Route::get('guide-image/{slot}', [GuideController::class, 'image'])
            ->middleware(['can:moadian-yar-plus'])
            ->where('slot', '[a-z0-9\-]+')
            ->name('guide-image');
    });
