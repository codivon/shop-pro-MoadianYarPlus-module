<?php

namespace Modules\MoadianYarPlus\Providers;

use Modules\MoadianYarPlus\Listeners\CreateDraftOnOrderPaid;
use App\Events\OrderPaid;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * شنونده‌های رویداد پکیج مودیان‌یار پلاس.
 *
 * پیش‌نویس صورتحساب الکترونیکی با رویداد پرداخت سفارش — idempotent و
 * نشت‌ناپذیر (خطای مودیان هرگز فلوی سفارش را نمی‌شکند).
 */
class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPaid::class => [
            CreateDraftOnOrderPaid::class,
        ],
    ];
}
