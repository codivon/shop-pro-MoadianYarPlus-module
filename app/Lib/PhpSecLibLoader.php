<?php

/**
 * لودر سبک PSR-4 برای phpseclib3 که «همراه پکیج» شده است.
 *
 * چرا همراه‌سازی؟ فروشگاه‌ساز shop-pro پکیج‌ها را بدون composer نصب می‌کند
 * (استخراج ZIP از بازار پکیج‌ها) — پس وابستگی composer بارگیری نمی‌شود.
 * phpseclib3 (MIT) به‌صورت خالص PHP فقط برای RSA-OAEP-256 (JWE مودیان) لازم است
 * چون openssl استاندارد PHP فقط OAEP با SHA-1 را پشتیبانی می‌کند نه SHA-256.
 *
 * ⚠️ phpseclib3 یک وابستگی خارجی هم دارد: paragonie/constant_time_encoding —
 * این هم همراه پکیج شده (lib/paragonie/constant-time-encoding، MIT) وگرنه
 * روی هاست بدون composer خطای «Class ParagonIE\ConstantTime\Base64 not found»
 * هنگام بارگذاری کلید می‌دهد (باگ نسخهٔ ۱.۰.۰ که در بازبینی فاز ۱ یافت شد).
 *
 * اگر phpseclib3 از مسیر composer هم موجود باشد، همین‌جا خالی برمی‌گردد
 * (اولویت با نسخهٔ composer) — تعارض نسخه رخ نمی‌دهد.
 *
 * register() فقط یک‌بار صدا زده می‌شود (از ServiceProvider::register).
 */

namespace Modules\MoadianYarPlus\Lib;

class PhpSecLibLoader
{
    private static bool $registered = false;

    /** نگاشت پیشوند فضای‌نام → مسیر همراه‌پکیج */
    private const VENDORED_PREFIXES = [
        'phpseclib3\\' => 'lib/phpseclib3/phpseclib',
        'ParagonIE\\ConstantTime\\' => 'lib/paragonie/constant-time-encoding/src',
    ];

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        // نسخهٔ composer از قبل لود شده؟ هیچ کاری لازم نیست
        // (نسخهٔ composer وابستگی ParagonIE خودش را دارد)
        if (class_exists(\phpseclib3\Crypt\RSA::class)) {
            return;
        }

        $roots = [];

        foreach (self::VENDORED_PREFIXES as $prefix => $relative) {
            $root = realpath(__DIR__ . '/../../' . $relative);

            if ($root !== false && is_dir($root)) {
                $roots[$prefix] = $root;
            }
        }

        // phpseclib3 همراه‌پکیج موجود نیست — کلاینت JWE در زمان استفاده پیام واضح می‌دهد
        if (! isset($roots['phpseclib3\\'])) {
            return;
        }

        spl_autoload_register(function (string $class) use ($roots): void {
            foreach ($roots as $prefix => $root) {
                if (str_starts_with($class, $prefix)) {
                    $file = $root . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

                    if (is_file($file)) {
                        require $file;
                    }

                    return;
                }
            }
        }, true, true);

        // bootstrap خود phpseclib3 (تنظیم محیط درونی کتابخانه)
        $bootstrap = $roots['phpseclib3\\'] . '/bootstrap.php';
        if (is_file($bootstrap)) {
            require_once $bootstrap;
        }
    }
}
