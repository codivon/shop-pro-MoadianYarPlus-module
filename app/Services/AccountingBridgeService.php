<?php

namespace Modules\MoadianYarPlus\Services;

use App\Models\Order;
use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Throwable;

/**
 * پل نرم به پکیج حسابداری — همگام‌سازی سند فروش پس از قطعیت‌شدن صورتحساب مودیان.
 *
 * الگوی اتصال «نرم» (همان الگوی AiAssistantService): اگر پکیج حسابداری نصب یا
 * فعال نباشد، این پل بی‌صدا از مسیر خارج می‌شود و هیچ اثری روی چرخهٔ صورتحساب
 * ندارد. جهت فراخوانی یک‌طرفه است (مودیان → حسابداری) تا وابستگی دوسویه ساخته
 * نشود؛ پکیج حسابداری هیچ چیزی از مودیان‌یار نمی‌داند.
 *
 * قواعد ایمنی:
 *   • فقط صورتحساب‌های عملیاتی (live) و اصلی (ins=1) دارای سفارش به پل می‌روند —
 *     سندباکس تستی است و اصلاحیه/ابطالی/برگشت سند حسابداری سفارش را از قبل دارند
 *   • createInvoiceForOrder با آرگومان manual=true صدا زده می‌شود تا گیت
 *     auto_invoice_enabled حسابداری مسیر خودکار را نشکند و idempotency خودِ
 *     SyncService جلوی سند تکراری را بگیرد (سند سفارش اگر موجود باشد دوباره ساخته نمی‌شود)
 *   • ابطال صورتحساب مودیان به‌طور خودکار سند حسابداری را اصلاح نمی‌کند —
 *     اصلاح دستی ادمین است و فقط با لاگ هشدار اعلام می‌شود
 *   • هیچ استثنایی به فلوی استعلام/ابطال نشت نمی‌کند؛ هر شکست فقط لاگ است
 */
class AccountingBridgeService
{
    /**
     * آیا پل حسابداری در دسترس است؟ (پکیج حسابداری نصب + گیت پکیج مودیان‌یار)
     */
    public static function available(): bool
    {
        try {
            if (! class_exists(\Modules\Accounting\Services\SyncService::class)) {
                return false;
            }

            if (! class_exists(\Modules\Accounting\Models\AccountingSetting::class)) {
                return false;
            }

            return MoadianSetting::enabled('accounting_bridge_enabled');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * پس از ثبت موفق صورتحساب مودیان — اطمینان از وجود سند فروش حسابداری سفارش.
     *
     * سند حسابداری «از قبل» معمولاً هنگام پرداخت سفارش ساخته شده است؛ این فراخوانی
     * idempotent فقط در نبودِ سند آن می‌سازد و در هر حالت نتیجه در لاگ ثبت می‌شود.
     */
    public static function onInvoiceAccepted(MoadianInvoice $invoice): void
    {
        if (! self::available() || ! filled($invoice->order_id) || $invoice->ins !== '1') {
            return;
        }

        try {
            $order = Order::query()->find((int) $invoice->order_id);

            if ($order === null) {
                return;
            }

            $result = app(\Modules\Accounting\Services\SyncService::class)->createInvoiceForOrder($order, true);

            MoadianLog::record(
                MoadianLog::ACTION_ACCOUNTING,
                'پل حسابداری: '.($result['message'] ?? 'انجام شد').' — سفارش #'.$invoice->order_id.'.',
                ($result['ok'] ?? false) ? 'info' : 'warn',
                $invoice->id,
                $invoice->order_id
            );
        } catch (Throwable $e) {
            MoadianLog::record(
                MoadianLog::ACTION_ACCOUNTING,
                'خطای پل حسابداری: '.$e->getMessage(),
                'warn',
                $invoice->id,
                $invoice->order_id
            );
        }
    }

    /**
     * پس از ابطال قطعی صورتحساب مودیان — اعلام نیاز به اصلاح دستی سند حسابداری.
     *
     * اصلاح خودکار سند حسابداری در این نسخه انجام نمی‌شود (ابطال مالیاتی با
     * ساختار سند فروش هم‌ارز نیست)؛ فقط هشدار دقیق در لاگ ثبت می‌شود تا ادمین
     * سند فروش سفارش را دستی اصلاح کند.
     */
    public static function onInvoiceCancelled(MoadianInvoice $invoice): void
    {
        if (! self::available()) {
            return;
        }

        MoadianLog::record(
            MoadianLog::ACTION_ACCOUNTING,
            'صورتحساب مودیان سفارش #'.($invoice->order_id ?? '-').' ابطال شد — سند فروش حسابداری سفارش نیازمند اصلاح دستی است.',
            'warn',
            $invoice->id,
            $invoice->order_id
        );
    }
}
