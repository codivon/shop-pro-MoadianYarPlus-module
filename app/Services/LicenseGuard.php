<?php

namespace Modules\MoadianYarPlus\Services;

use App\Services\ModuleLicenseGuard;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * گارد لایسنس ماژول MoadianYarPlus — سخت‌سازی امنیتی فاز ۱ (نازکِ روی هستهٔ fail-closed).
 *
 * مغز گارد در App\Services\ModuleLicenseGuard است:
 *   • منبع حقیقت = «پاکت لایسنس امضاشدهٔ سرور بازار» (ECDSA-SHA256) — تاریخ
 *     دیتابیس محلی دیگر هیچ نقشی در قضاوت ندارد.
 *   • قطع سرور ⇒ مهلت ۲۴ ساعته (از خود پاکت) و سپس بسته‌شدن (fail-closed).
 *   • دستکاری دیتابیس/فایل‌ها (حتی viewها) ⇒ بسته‌شدن (مانیفست امضاشدهٔ سرور).
 *   • فلگ قدیمی license_skip حذف شده — هیچ مسیر دورزدنی باقی نمانده است.
 *
 * اگر هستهٔ گارد حذف/خراب شده باشد، همین کلاس fail-closed می‌شود.
 */
class LicenseGuard
{
    public static function check(string $slug = 'moadian-yar-plus'): bool
    {
        return self::status($slug)['ok'];
    }

    /**
     * وضعیت کامل گارد — state: active | grace | closed | not_installed
     *
     * @return array{ok: bool, state: string, reason: ?string, message: ?string,
     *   grace_until: ?string, expires_at: ?string, subscription_expires_at: ?string, module: mixed}
     */
    public static function status(string $slug = 'moadian-yar-plus'): array
    {
        try {
            return app(ModuleLicenseGuard::class)->status($slug);
        } catch (Throwable $e) {
            // fail-closed: هستهٔ گارد در دسترس نیست (حذف/خرابی) ⇒ پکیج بسته می‌شود
            self::reportThrottled($e);

            return [
                'ok'                      => false,
                'state'                   => 'closed',
                'reason'                  => 'core_missing',
                'message'                 => 'هستهٔ گارد لایسنس در دسترس نیست — پکیج بسته شد.',
                'grace_until'             => null,
                'expires_at'              => null,
                'subscription_expires_at' => null,
                'module'                  => null,
            ];
        }
    }

    /**
     * گزارش خطای گارد با محدودیت نرخ — ضد سیل لاگ روی هاست اشتراکی.
     *
     * یک استک‌تریس کاملِ استثنا می‌تواند چند مگابایت باشد؛ اگر در هر درخواست
     * report شود، دیسک هاست در چند دقیقه پر می‌شود (اتفاق واقعی: خطای بازگشت
     * بی‌نهایت با استک ۲۹ هزار فریمی ≈ ۵.۵MB به‌ازای هر درخواست).
     * همیشه یک خط کوتاه ثبت می‌شود؛ استک‌تریس کامل حداکثر هر ۶ ساعت یک‌بار
     * به‌ازای هر ترکیب یکتا (کلاس خطا + پیام).
     */
    private static function reportThrottled(Throwable $e): void
    {
        try {
            \Illuminate\Support\Facades\Log::error(class_basename($e) . ': ' . $e->getMessage(), [
                'source' => 'Modules\\MoadianYarPlus\\LicenseGuard',
            ]);

            $key = 'licenseguard.report.' . md5(get_class($e) . '|' . $e->getMessage());

            if (!\Illuminate\Support\Facades\Cache::has($key)) {
                \Illuminate\Support\Facades\Cache::put($key, 1, now()->addHours(6));
                report($e);
            }
        } catch (Throwable) {
        }
    }

    /**
     * دروازهٔ سبک بوت — بدون شبکه و بدون حل‌کردن هستهٔ گارد (سیاست جدید:
     * چک لایسنس فقط وقتی صفحهٔ پکیج باز شود، توسط Middleware CheckModuleLicense).
     *
     * true فقط وقتی که هستهٔ گارد قبلاً این ماژول را قطعی «بسته» علامت زده
     * باشد (ستون license_state در installed_modules). هر خطا یا نبودِ
     * اطلاعات یعنی false ⇒ ثبت‌های Provider انجام می‌شود؛ خودِ صفحات را
     * Middleware گارد می‌کند.
     */
    public static function isClosed(string $slug = 'moadian-yar-plus'): bool
    {
        try {
            $state = \App\Models\InstalledModule::query()
                ->where('slug', $slug)
                ->value('license_state');

            return $state === 'closed';
        } catch (\Throwable) {
            return false;
        }
    }
}
