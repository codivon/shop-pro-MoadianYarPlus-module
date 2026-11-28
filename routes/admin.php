<?php

/**
 * روت‌های ادمین پکیج مودیان‌یار پلاس — قرارداد ماژول‌ها
 * (الگوی DigiPay/CustomerClub/Logistics/Accounting): prefix + name +
 * middleware در همین فایل؛ RouteServiceProvider فقط فایل را با
 * middleware('web') لود می‌کند. 'Admin' میدل‌ور هسته است.
 */

use Illuminate\Support\Facades\Route;
use Modules\MoadianYar\Http\Controllers\Back\DashboardController;
use Modules\MoadianYar\Http\Controllers\Back\GoodsController;
use Modules\MoadianYar\Http\Controllers\Back\GuideController;
use Modules\MoadianYar\Http\Controllers\Back\InvoicesController;
use Modules\MoadianYar\Http\Controllers\Back\LogsController;
use Modules\MoadianYar\Http\Controllers\Back\SettingsController;

Route::prefix('admin/' . admin_route_prefix() . '/moadian-yar')
    ->name('admin.moadian.')
    ->middleware(['Admin', 'moadian.license'])
    ->group(function () {

        // ===== داشبورد =====
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware(['can:moadian-yar'])
            ->name('dashboard');

        // ===== صورتحساب‌ها =====
        Route::get('invoices', [InvoicesController::class, 'index'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.index');

        Route::get('invoices/{invoice}', [InvoicesController::class, 'show'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.show');

        // ساخت پیش‌نویس دستی برای سفارش
        Route::post('invoices', [InvoicesController::class, 'store'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.store');

        // ویرایش اطلاعات خریدار (کد اقتصادی/کد ملی/کد پستی)
        Route::put('invoices/{invoice}/buyer', [InvoicesController::class, 'updateBuyer'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.buyer');

        // اعتبارسنجی / ارسال / استعلام / ابطال / صف / استعلام انبوه
        Route::post('invoices/{invoice}/validate', [InvoicesController::class, 'validate'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.validate');

        Route::post('invoices/{invoice}/send', [InvoicesController::class, 'send'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.send');

        Route::post('invoices/{invoice}/inquire', [InvoicesController::class, 'inquire'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.inquire');

        Route::post('invoices/{invoice}/cancel', [InvoicesController::class, 'cancel'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.cancel');

        Route::post('invoices/{invoice}/queue', [InvoicesController::class, 'queue'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.queue');

        Route::post('invoices/poll', [InvoicesController::class, 'poll'])
            ->middleware(['can:moadian-yar.invoices'])
            ->name('invoices.poll');

        // ===== ماپینگ کالا =====
        Route::get('goods', [GoodsController::class, 'index'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.index');

        Route::get('goods/search', [GoodsController::class, 'search'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.search');

        Route::get('goods/products', [GoodsController::class, 'products'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.products');

        Route::post('goods/import', [GoodsController::class, 'import'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.import');

        Route::post('goods/map', [GoodsController::class, 'map'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.map');

        Route::delete('goods/map', [GoodsController::class, 'unmap'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.unmap');

        Route::post('goods/ai-suggest', [GoodsController::class, 'aiSuggest'])
            ->middleware(['can:moadian-yar.goods'])
            ->name('goods.ai-suggest');

        // ===== لاگ‌ها =====
        Route::get('logs', [LogsController::class, 'index'])
            ->middleware(['can:moadian-yar.logs'])
            ->name('logs.index');

        // ===== تنظیمات =====
        Route::get('settings', [SettingsController::class, 'edit'])
            ->middleware(['can:moadian-yar.settings'])
            ->name('settings.edit');

        Route::post('settings', [SettingsController::class, 'update'])
            ->middleware(['can:moadian-yar.settings'])
            ->name('settings.update');

        // تست اتصال به سامانه (fiscal-information)
        Route::post('settings/test-connection', [SettingsController::class, 'testConnection'])
            ->middleware(['can:moadian-yar.settings'])
            ->name('settings.test-connection');

        // ===== راهنما =====
        Route::get('guide', [GuideController::class, 'index'])
            ->middleware(['can:moadian-yar'])
            ->name('guide');
    });
