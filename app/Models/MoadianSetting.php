<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * تنظیمات پکیج مودیان‌یار پلاس (key-value).
 *
 * زنجیرهٔ خواندن: DB → config('moadian-yar-plus.defaults.KEY') → مقدار پیش‌فرض
 * پارامتر. حتی قبل از اجرای migrations، پکیج با مقادیر منطقی کار می‌کند
 * (الگوی AccountingSetting پکیج حسابداری).
 */
class MoadianSetting extends Model
{
    protected $table = 'moadian_yar_plus_settings';

    protected $guarded = ['id'];

    /** مقادیر از پیش محاسبه‌شدهٔ همین ریکوئست */
    protected static array $cache = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, static::$cache)) {
            return static::$cache[$key];
        }

        try {
            $row = static::query()->where('key', $key)->first();
        } catch (\Throwable $e) {
            // جدول هنوز migrate نشده — fallback به config
            return static::$cache[$key] = (string) config(
                "moadian-yar-plus.defaults.{$key}",
                $default ?? ''
            );
        }

        if ($row !== null && $row->value !== null && $row->value !== '') {
            return static::$cache[$key] = (string) $row->value;
        }

        $configDefault = config("moadian-yar-plus.defaults.{$key}");

        return static::$cache[$key] = (string) ($configDefault ?? $default ?? '');
    }

    public static function set(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        static::$cache[$key] = (string) $value;
    }

    /** فعال‌بودن یک کلید بولی (قاعدهٔ سراسری: '1' = روشن) */
    public static function enabled(string $key): bool
    {
        return static::get($key, '0') === '1';
    }

    /** محیط فعال اتصال به سامانه: sandbox | live */
    public static function environment(): string
    {
        return static::get('environment', 'sandbox') === 'live' ? 'live' : 'sandbox';
    }

    /** آدرس پایهٔ API نسخهٔ ۲ بر اساس محیط فعال */
    public static function baseUrl(): string
    {
        $url = static::get(
            static::environment() === 'live' ? 'live_base_url' : 'sandbox_base_url',
            'https://tp.tax.gov.ir/requestsmanager/api/v2'
        );

        return rtrim((string) $url, '/');
    }

    /** مهلت قانونی ارسال (روز) — دستورالعمل فنی §7-2 = ۷ روز */
    public static function sendDeadlineDays(): int
    {
        return max(1, min(45, (int) static::get('send_deadline_days', '7')));
    }

    /** فاصلهٔ استعلام خودکار (دقیقه) — با گارد حداقلی */
    public static function pollIntervalMinutes(): int
    {
        return max(5, (int) static::get('poll_interval_minutes', '10'));
    }

    /** سقف استعلام/ارسال در هر اجرای کرون */
    public static function pollBatchSize(): int
    {
        return max(1, min(100, (int) static::get('poll_batch_size', '20')));
    }

    /** پاک‌کردن کش درون-ریکوئستی (برای تست) */
    public static function flushCache(): void
    {
        static::$cache = [];
    }
}
