<?php

namespace Modules\MoadianYarPlus\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;
use Modules\MoadianYarPlus\Http\Middlewares\JsonResponses;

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
        // JsonResponses: همهٔ درخواست‌های با Accept: application/json پاسخ JSON می‌گیرند
        // (تبدیل back()->with('toast-…') به پاسخ یکسان) — فرانت‌اند با fetch کار می‌کند.
        Route::middleware(['web', JsonResponses::class])
            ->group(module_path($this->name, '/routes/admin.php'));
    }
}
