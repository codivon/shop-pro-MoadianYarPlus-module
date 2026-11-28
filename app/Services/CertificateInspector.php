<?php

namespace Modules\MoadianYarPlus\Services;

use Modules\MoadianYarPlus\Lib\PhpSecLibLoader;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Throwable;

/**
 * بازرسی گواهی امضای دیجیتال — انقضا و هویت صاحب گواهی.
 *
 * چرا؟ گواهی امضای دیجیتال سامانه مودیان معمولاً یک‌ساله است؛ اگر بی‌صدا منقضی
 * شود، ارسال با خطای رمزنگاری رد می‌شود و ادمین ریشهٔ مشکل را نمی‌بیند. این
 * بازرس تاریخ انقضا را از خودِ گواهی می‌خواند و سطح هشدار (ok/warn/danger)
 * می‌سازد تا داشبورد و صفحهٔ تنظیمات پیش از انقضا هشدار بدهند.
 *
 * مسیرهای خواندن (به‌ترتیب اولویت):
 *   ۱. openssl_x509_parse — استاندارد PHP؛ سریع‌ترین و دقیق‌ترین مسیر
 *   ۲. phpseclib3 File\X509 — فالبک برای هاست‌های بدون افزونهٔ openssl
 *      (phpseclib3 همراه پکیج است؛ لودر PhpSecLibLoader::register آن را
 *      بدون composer ثبت می‌کند)
 *
 * نکتهٔ ذخیره‌سازی: SettingsController گواهی را به‌صورت base64 «بدون هدر PEM»
 * نگه می‌دارد — پس پیش از تجزیه، در صورت نبود هدر، PEM استاندارد ساخته می‌شود.
 *
 * ⚠️ این کلاس هرگز استثنا نمی‌دهد — هر خرابی به level «invalid» تبدیل می‌شود
 * تا نمایش هشدار در داشبورد خودش فلوی ادمین را نشکند.
 */
class CertificateInspector
{
    /**
     * بازرسی گواهی ثبت‌شده در تنظیمات — بدون استثنا، همیشه آرایهٔ کامل.
     *
     * level ها:
     *   none    — گواهی ثبت نشده
     *   ok      — بیش از ۳۰ روز به انقضا مانده
     *   warn    — ۱۰ تا ۳۰ روز مانده
     *   danger  — کمتر از ۱۰ روز مانده یا منقضی شده
     *   invalid — گواهی ثبت‌شده اما قابل تجزیه نیست (فرمت خراب)
     *
     * @return array{has: bool, validTo: ?string, daysLeft: ?int, level: string, subject: ?string}
     */
    public static function inspect(): array
    {
        try {
            $pem = trim((string) MoadianSetting::get('certificate'));

            if ($pem === '') {
                return ['has' => false, 'validTo' => null, 'daysLeft' => null, 'level' => 'none', 'subject' => null];
            }

            // گواهی ذخیره‌شده base64 خام است (بدون هدر) — PEM استاندارد بساز
            if (! str_contains($pem, 'BEGIN CERTIFICATE')) {
                $pem = "-----BEGIN CERTIFICATE-----\n".chunk_split($pem, 64, "\n")."-----END CERTIFICATE-----\n";
            }

            $validToTs = null;
            $subject = null;

            /* ─── مسیر ترجیحی: openssl استاندارد PHP ─── */
            if (function_exists('openssl_x509_parse')) {
                try {
                    // @ — هشدار openssl برای گواهی خراب به استثنا تبدیل می‌شود نه لاگ
                    $parsed = @openssl_x509_parse($pem);

                    if (is_array($parsed)) {
                        $subject = self::extractCn($parsed['subject']['CN'] ?? null);

                        // ساختارهای مختلف خروجی openssl پوشش داده می‌شود:
                        // validTo_time_t (timestamp آماده) یا validTo_time_asn1 (رشتهٔ yymmddHHMMSSZ)
                        if (isset($parsed['validTo_time_t']) && is_numeric($parsed['validTo_time_t'])) {
                            $validToTs = (int) $parsed['validTo_time_t'];
                        } elseif (isset($parsed['validTo_time_asn1'])) {
                            $validToTs = self::asn1ToTimestamp((string) $parsed['validTo_time_asn1']);
                        }
                    }
                } catch (Throwable) {
                    // فالبک پایین‌تر انجام می‌شود
                }
            }

            /* ─── فالبک: phpseclib3 همراه‌پکیج ─── */
            if ($validToTs === null) {
                try {
                    PhpSecLibLoader::register();

                    $x509 = new \phpseclib3\File\X509();
                    $cert = $x509->loadX509($pem);

                    if (is_array($cert)) {
                        // ⚠️ ساختار phpseclib3: validity زیر «tbsCertificate» و با کلید
                        // camelCase «notAfter» است؛ Time::MAP یک CHOICE است و asn1map
                        // نتیجه را به‌صورت آرایه برمی‌گرداند:
                        //   ['utcTime' => 'D, d M Y H:i:s +0000'] یا ['generalTime' => …]
                        // (X509 خودش هم همین را با generalTime ?? utcTime باز می‌کند)
                        $notAfter = $cert['tbsCertificate']['validity']['notAfter'] ?? null;

                        if (is_array($notAfter)) {
                            $notAfter = $notAfter['generalTime'] ?? $notAfter['utcTime'] ?? null;
                        }

                        if (is_string($notAfter) && $notAfter !== '') {
                            // قالب قالب‌بندی‌شدهٔ phpseclib3 با فالبک strtotime تجزیه می‌شود
                            $validToTs = self::asn1ToTimestamp($notAfter);
                        }

                        if ($subject === null) {
                            // CN در ردیف‌های rdnSequence — type «id-at-commonName»
                            $subject = self::cnFromRdnSequence($cert['tbsCertificate']['subject']['rdnSequence']
                                ?? ($cert['subject']['rdnSequence'] ?? null));
                        }
                    }
                } catch (Throwable) {
                    // هر دو مسیر ناموفق — پایین‌تر invalid می‌شود
                }
            }

            if ($validToTs === null) {
                return ['has' => true, 'validTo' => null, 'daysLeft' => null, 'level' => 'invalid', 'subject' => $subject];
            }

            $daysLeft = (int) ceil(($validToTs - time()) / 86400);

            $level = $daysLeft <= 10 ? 'danger' : ($daysLeft <= 30 ? 'warn' : 'ok');

            return [
                'has' => true,
                // تاریخ انقضا به وقت UTC (رشتهٔ ASN.1 گواهی هم UTC است)
                'validTo' => gmdate('Y-m-d H:i', $validToTs),
                'daysLeft' => $daysLeft,
                'level' => $level,
                'subject' => $subject,
            ];
        } catch (Throwable) {
            return ['has' => false, 'validTo' => null, 'daysLeft' => null, 'level' => 'invalid', 'subject' => null];
        }
    }

    /* ==================== درونی ==================== */

    /**
     * تفسیر زمان ASN.1 گواهی (قالب yymmddHHMMSS با پسوند اختیاری Z) به timestamp.
     *
     * @return int|null null یعنی رشته قابل تفسیر نبود
     */
    private static function asn1ToTimestamp(string $raw): ?int
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        // زمان ASN.1 گواهی همیشه UTC است (پسوند Z) — تجزیهٔ قطعی با قالب ثابت
        $dt = \DateTimeImmutable::createFromFormat('ymdHis', rtrim($raw, 'Z'), new \DateTimeZone('UTC'));

        if ($dt !== false) {
            return $dt->getTimestamp();
        }

        // فالبک — ساختارهای غیراستاندارد
        $ts = strtotime($raw);

        return $ts !== false ? $ts : null;
    }

    /**
     * استخراج «نام صاحب گواهی» (CN) از ردیف‌های rdnSequence ساختار phpseclib3.
     *
     * هر ردیف آرایه‌ای از AttributeTypeAndValue است؛ CN با
     * type «id-at-commonName» شناخته می‌شود و مقدار آن زیر یکی از
     * کلیدهای رشتهٔ ASN.1 (utf8String و…) قرار دارد.
     */
    private static function cnFromRdnSequence(mixed $rdnSequence): ?string
    {
        if (! is_array($rdnSequence)) {
            return null;
        }

        foreach ($rdnSequence as $rdn) {
            if (! is_array($rdn)) {
                continue;
            }

            foreach ($rdn as $atv) {
                if (! is_array($atv) || ($atv['type'] ?? '') !== 'id-at-commonName') {
                    continue;
                }

                $cn = self::extractCn($atv['value'] ?? null);

                if ($cn !== null) {
                    return $cn;
                }
            }
        }

        return null;
    }

    /**
     * استخراج «نام صاحب گواهی» (CN) — ساختارهای تودرتو متفاوت openssl/phpseclib3
     * دفاعی پوشش داده می‌شود؛ اولین مقدار متنی بازگردانده می‌شود.
     */
    private static function extractCn(mixed $value): ?string
    {
        if (is_string($value)) {
            return $value !== '' ? $value : null;
        }

        if (! is_array($value)) {
            return null;
        }

        foreach ($value as $item) {
            if (is_array($item)) {
                // phpseclib3: [['utf8String' => 'نام']] — انواع رشتهٔ ASN.1 شمرده می‌شوند
                foreach (['utf8String', 'ia5String', 'printableString', 'teletexString', 'bmpString', 'visibleString'] as $key) {
                    if (isset($item[$key]) && is_string($item[$key]) && $item[$key] !== '') {
                        return $item[$key];
                    }
                }

                // openssl: [0 => [0 => 'نام']] — تودرتویی بازگشتی
                $nested = self::extractCn($item[0] ?? null);

                if ($nested !== null) {
                    return $nested;
                }
            } elseif (is_string($item) && $item !== '') {
                // openssl ساده‌شده: [0 => 'نام']
                return $item;
            }
        }

        return null;
    }
}
