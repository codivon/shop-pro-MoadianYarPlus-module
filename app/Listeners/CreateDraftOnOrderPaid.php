<?php

namespace Modules\MoadianYarPlus\Listeners;

use App\Events\OrderPaid;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\InvoiceService;

/**
 * ساخت پیش‌نویس صورتحساب مودیان با پرداخت سفارش.
 *
 * ⚠️ عمداً synchronous (بدون ShouldQueue): ساخت پیش‌نویس فقط یک INSERT است —
 * هاست‌های اشتراکی هدف (ایران) معمولاً queue worker ندارند و Listener صف‌شده
 * هرگز اجرا نمی‌شد. هیچ تماس شبکه‌ای اینجا انجام نمی‌شود.
 *
 * ایمنی تضمینی: خطای مودیان هرگز فلوی پرداخت سفارش را نمی‌شکند (الگوی
 * CreateInvoiceOnOrderPaid پکیج حسابداری).
 */
class CreateDraftOnOrderPaid
{
    public function handle(OrderPaid $event): void
    {
        try {
            if (! MoadianSetting::enabled('moadian_yar_plus_enabled')) {
                return;
            }

            if (! MoadianSetting::enabled('auto_draft_enabled')) {
                return;
            }

            app(InvoiceService::class)->createDraftForOrder($event->order);
        } catch (\Throwable $e) {
            // هیچ استثنایی به فلوی سفارش نشت نمی‌کند
            \Illuminate\Support\Facades\Log::warning('MoadianYarPlus: ساخت پیش‌نویس صورتحساب ناموفق: '.$e->getMessage());
        }
    }
}
