<?php

namespace Modules\MoadianYarPlus\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Modules\MoadianYarPlus\Console\Commands\ImportGoodsCommand;
use Modules\MoadianYarPlus\Console\Commands\InstallPermissionsCommand;
use Modules\MoadianYarPlus\Console\Commands\PollInquiriesCommand;
use Modules\MoadianYarPlus\Http\Middlewares\CheckModuleLicense;
use Modules\MoadianYarPlus\Lib\PhpSecLibLoader;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Permissions\ModulesPermissions;
use Modules\MoadianYarPlus\Services\LicenseGuard;
use Modules\MoadianYarPlus\Services\InquiryService;
use Modules\MoadianYarPlus\Services\InvoiceMapper;
use Modules\MoadianYarPlus\Services\InvoiceService;
use Modules\MoadianYarPlus\Services\InvoiceValidator;
use Modules\MoadianYarPlus\Services\GoodsMapperService;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Support\GuideImagePublisher;
use App\Services\ModuleMenuRegistry;

/**
 * پروایدر پکیج مودیان‌یار پلاس — الگوی پروایدر پکیج حسابداری.
 *
 * درس فاز ۹۰ (رعایت‌شده): register() نه singleton() — singletonِ خالی باعث
 * می‌شد Listenerهای OrderPaid هرگز روی Dispatcher ننشینند.
 *
 * ⚠️ گارد fail-closed بوت: پکیج بسته ⇒ هیچ‌چیز (منو/Schedule/self-heal)
 * ثبت نمی‌شود؛ نصب/نگهداشت هسته در کنسول باز می‌ماند.
 */
class MoadianYarPlusServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // لودر phpseclib3 همراه‌پکیج — پیش از هر استفاده از JWE
        PhpSecLibLoader::register();

        $this->app->register(RouteServiceProvider::class);

        $this->app->register(EventServiceProvider::class);

        // سرویس‌ها — bind (نه singleton) تا state کامل تازه بماند
        $this->app->bind(InvoiceService::class);
        $this->app->bind(InquiryService::class);
        $this->app->bind(InvoiceMapper::class);
        $this->app->bind(InvoiceValidator::class);
        $this->app->bind(GoodsMapperService::class);
        $this->app->bind(AiAssistantService::class);

        $this->commands([
            InstallPermissionsCommand::class,
            PollInquiriesCommand::class,
            ImportGoodsCommand::class,
        ]);

        $this->app->booted(function () {
            $router = $this->app->make(Router::class);
            $router->aliasMiddleware('moadian.license', CheckModuleLicense::class);
        });
    }

    public function boot(): void
    {
        /* سخت‌سازی امنیتی — گیت fail-closed: پکیج بسته ⇒ هیچ‌چیز ثبت نشود
         * (منو، Schedule، self-heal پرمیژن‌ها و …). حذف/خرابی هستهٔ گارد
         * هم بسته‌شدن می‌دهد؛ کامندهای نصب باز می‌مانند. */
        try {
            $packageGuardOk = class_exists(LicenseGuard::class)
                ? ! LicenseGuard::isClosed('moadian-yar-plus')
                : false;
        } catch (\Throwable $packageGuardError) {
            $packageGuardOk = false;
        }

        if (! $packageGuardOk) {
            return;
        }

        $this->registerConfig();
        $this->registerViews();

        // انتشار خودکار تصاویر اسکرین‌شات راهنما (فقط فایل مفقود — ارزان و
        // idempotent). خطا بی‌صدا: روت پشتیبان admin.moadian.guide-image جبران می‌کند.
        try {
            GuideImagePublisher::publishShipped();
        } catch (\Throwable $e) {
            // پوشهٔ public میزبان قابل نوشتن نیست — اسکن چندمحلی جبران می‌کند
        }

        // کرون استعلام + صف ارسال — ثبت داخل خود پکیج (الگوی Accounting).
        // کامند هر ۱۰ دقیقه فراخوانی می‌شود ولی فاصلهٔ واقعی با کلید
        // poll_interval_minutes خود کامند گارد می‌شود (pollDue) پس فراخوانی
        // مکرر هیچ بار اضافه‌ای به سامانهٔ مودیان ندارد.
        $this->app->booted(function () {
            $schedule = $this->app->make(Schedule::class);

            $schedule->command('moadian-yar-plus:poll-inquiries')
                ->everyTenMinutes()
                ->withoutOverlapping()
                ->runInBackground()
                ->name('moadian-yar-plus-inquiry-poll')
                ->description('استعلام وضعیت صورتحساب‌های مودیان + صف ارسال خودکار');
        });

        // self-heal پرمیژن‌ها — پشت گیت مارکر فایل (الگوی PackageSelfHeal فاز ۹۷)
        if (\App\Support\PackageSelfHeal::shouldRun('moadian-yar-plus')) {
            try {
                ModulesPermissions::ensureInDatabase();
            } catch (\Throwable $e) {
                // جدول permissions هنوز migrate نشده — کامند نصب بعداً انجام می‌دهد
            }

            \App\Support\PackageSelfHeal::markDone('moadian-yar-plus');
        }

        // منو فقط با لایسنس معتبر (الگوی CustomerClub/Logistics — چک بوت
        // سبک بدون شبکه؛ صفحات را Middleware گارد می‌کند).
        if (LicenseGuard::isClosed('moadian-yar-plus')) {
            return;
        }

        $this->registerMenu();
    }

    protected function registerMenu(): void
    {
        // منوی پنل ادمین (دو-پنلی) — مودیان‌یار منوی مشتری ندارد
        ModuleMenuRegistry::add('moadianyarplus::back.partials.menu', 88);
    }

    protected function registerConfig(): void
    {
        $this->mergeConfigFrom(
            module_path('MoadianYarPlus', 'config/config.php'),
            'moadian-yar-plus'
        );
    }

    protected function registerViews(): void
    {
        $sourcePath = module_path('MoadianYarPlus', 'resources/views');
        $viewPath   = resource_path('views/modules/moadianyarplus');

        $this->publishes([
            $sourcePath => $viewPath,
        ], ['views', 'moadianyarplus-module-views']);

        $paths = array_merge([$sourcePath], $this->getPublishableViewPaths());
        $this->loadViewsFrom($paths, 'moadianyarplus');
    }

    private function getPublishableViewPaths(): array
    {
        $paths = [];
        foreach (config('view.paths') as $path) {
            if (is_dir($path . '/modules/moadianyarplus')) {
                $paths[] = $path . '/modules/moadianyarplus';
            }
        }

        return $paths;
    }
}
