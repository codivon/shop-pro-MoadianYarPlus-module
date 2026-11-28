<?php

namespace Modules\MoadianYarPlus\Services\Crypto;

use DateTimeImmutable;

/**
 * امضای دیجیتال JWS (JSON Web Signature) — الگوریتم RS256.
 *
 * مطابق دستورالعمل فنی اتصال به سامانه مؤدیان نسخهٔ ۲:
 *   header = {
 *     alg:  'RS256',
 *     typ:  'jose',
 *     x5c:  [گواهی امضای دیجیتال (بدون PEM header/footer)],
 *     sigT: زمان امضا (ISO8601 UTC) — فیلد سفارشی سامانه، در crit اعلام‌شده,
 *     crit: ['sigT'],
 *     cty:  'text/plain'
 *   }
 *
 * ⚠️ sigT باید در «هر امضا» تازه محاسبه شود (اشکال رایج SDKهای قدیمی:
 * ست‌کردن sigT یک‌بار در import که امضای هر فرایند بلند-عمر با زمان کهنه
 * زده می‌شود) — این سرویس در هر فراخوانی زمان جاری می‌سازد.
 */
class JwsService
{
    /**
     * ساخت JWS فشرده (compact): b64url(header).b64url(payload).b64url(signature)
     *
     * @param  string  $privateKeyPem  کلید خصوصی PEM
     * @param  array<string, mixed>  $header  هدر کامل (x5c و …)
     * @param  array<string, mixed>  $payload  بار داده (همان صورتحساب/nonce)
     */
    public static function create(string $privateKeyPem, array $header, array $payload): string
    {
        if (($header['alg'] ?? '') !== 'RS256') {
            throw new \InvalidArgumentException('JWS مودیان فقط با الگوریتم RS256 ساخته می‌شود.');
        }

        $encodedHeader = Base64UrlService::encode(self::encodeJson($header));
        $encodedPayload = Base64UrlService::encode(self::encodeJson($payload));
        $signingInput = $encodedHeader . '.' . $encodedPayload;

        $key = openssl_pkey_get_private($privateKeyPem);

        if ($key === false) {
            throw new \RuntimeException('کلید خصوصی معتبر نیست یا رمز آن باز نشد.');
        }

        $signature = '';

        if (! openssl_sign($signingInput, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('امضای RS256 ناموفق بود.');
        }

        return $signingInput . '.' . Base64UrlService::encode($signature);
    }

    /** هدر استاندارد مودیان با sigT تازه — $certificateBase64 بدون خطوط PEM */
    public static function moadianHeader(string $certificateBase64): array
    {
        $cert = trim(str_replace(
            ['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'],
            '',
            $certificateBase64
        ));

        $cert = preg_replace('/\s+/', '', (string) $cert) ?? '';

        if ($cert === '') {
            throw new \RuntimeException('گواهی امضای دیجیتال تنظیم نشده است.');
        }

        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return [
            'alg' => 'RS256',
            'typ' => 'jose',
            'x5c' => [$cert],
            'sigT' => $now->format('Y-m-d') . 'T' . $now->format('H:i:s') . 'Z',
            'crit' => ['sigT'],
            'cty' => 'text/plain',
        ];
    }

    /** JSON یکنواخت — بدون اسکیپ یونی‌کد (مطابق رفتار SDK مرجع) */
    private static function encodeJson(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $json === false ? '{}' : $json;
    }
}
