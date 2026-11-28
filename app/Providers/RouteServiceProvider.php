<?php

namespace Modules\MoadianYarPlus\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

/**
 * روت‌های پکیج مودیان‌یار پلاس.
 *
 * تصمیم طراحی (مطابق پکیج حسابداری): مودیان‌یار روت فرانت/منوی مشتری ندارد —
 * امکانات همه ادمین‌رو است؛ فقط routes/admin.php لود می‌شود و فایل
 * routes/web.php عمداً وجود ندارد.
 */
class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'MoadianYarPlus';

    public function boot(): void
    {
        parent::boot();
    }

    public function map(): void
    {
        $this->mapAdminRoutes();
    }

    /** روت‌های ادمین — الگوی DigiPay/CustomerClub/Logistics/Accounting */
    protected function mapAdminRoutes(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/admin.php'));
    }
}
