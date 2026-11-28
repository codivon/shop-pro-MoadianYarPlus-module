<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * لاگ پکیج مودیان‌یار — گزارش اجراها و عیب‌یابی (الگوی AccountingSyncLog).
 */
class MoadianLog extends Model
{
    protected $table = 'moadian_yar_plus_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'context' => 'array',
    ];

    /* مقادیر action */
    public const ACTION_DRAFT = 'draft';
    public const ACTION_VALIDATE = 'validate';
    public const ACTION_SEND = 'send';
    public const ACTION_INQUIRY = 'inquiry';
    public const ACTION_CANCEL = 'cancel';
    public const ACTION_TOKEN = 'token';
    public const ACTION_SERVER_INFO = 'server-info';
    public const ACTION_IMPORT = 'import';
    public const ACTION_AI = 'ai';
    public const ACTION_ACCOUNTING = 'accounting';

    public const LEVELS = ['info', 'success', 'warn', 'error'];

    /** ثبت لاگ نشت‌ناپذیر — هیچ‌وقت استثنا نمی‌دهد (جدول نبودن یا هر خرابی) */
    public static function record(
        string $action,
        string $message,
        string $level = 'info',
        ?int $invoiceId = null,
        ?int $orderId = null,
        ?array $context = null
    ): void {
        try {
            static::query()->create([
                'action' => mb_substr($action, 0, 30),
                'level' => in_array($level, self::LEVELS, true) ? $level : 'info',
                'environment' => MoadianSetting::environment(),
                'moadian_yar_plus_invoice_id' => $invoiceId,
                'order_id' => $orderId,
                'message' => mb_substr($message, 0, 1000),
                'context' => $context,
            ]);
        } catch (\Throwable) {
            // لاگ هرگز فلوی سفارش/ارسال را نمی‌شکند
        }
    }
}
