<?php

namespace Modules\MoadianYarPlus\Services\Crypto;

use phpseclib3\Crypt\RSA;

/**
 * رمزنگاری JWE (JSON Web Encryption) — RSA-OAEP-256 + A256GCM.
 *
 * مطابق دستورالعمل فنی نسخهٔ ۲ سامانه مؤدیان:
 *   header = { alg: 'RSA-OAEP-256', enc: 'A256GCM', kid: شناسهٔ کلید عمومی سامانه }
 *
 * ساخت JWE فشرده (5 جزء):
 *   b64url(header) . b64url(encryptedKey) . b64url(iv) . b64url(ciphertext) . b64url(tag)
 *
 * چرا phpseclib3؟ تابع openssl_public_encrypt استاندارد PHP فقط OAEP با
 * SHA-1 را پشتیبانی می‌کند؛ سامانه مودیان OAEP با SHA-256 می‌خواهد — پس
 * RSA-OAEP-256 با phpseclib3 (همراه پکیج در lib/phpseclib3) انجام می‌شود.
 */
class JweService
{
    /**
     * @param  array{alg: string, enc: string, kid: string}  $header
     * @param  string  $publicKeyPemOrCer  کلید عمومی سامانه مودیان (PEM)
     * @param  string  $payload  متن کامل JWS صورتحساب
     */
    public static function create(array $header, string $publicKeyPemOrCer, string $payload): string
    {
        if (($header['alg'] ?? '') !== 'RSA-OAEP-256') {
            throw new \InvalidArgumentException('JWE مودیان فقط با الگوریتم RSA-OAEP-256 ساخته می‌شود.');
        }

        if (($header['enc'] ?? '') !== 'A256GCM') {
            throw new \InvalidArgumentException('JWE مودیان فقط با enc=A256GCM ساخته می‌شود.');
        }

        if (($header['kid'] ?? '') === '') {
            throw new \InvalidArgumentException('شناسه کلید عمومی سامانه (kid) تنظیم نشده است.');
        }

        $cek = random_bytes(32);          // کلید محتوای AES-256
        $iv = random_bytes(12);           // nonce برای GCM

        // رمزنگاری CEK با RSA-OAEP-SHA256 — بارگذاری کلید با فالبک‌های فرمت
        $rsa = self::loadServerKey($publicKeyPemOrCer);

        $encryptedKey = $rsa->encrypt($cek);

        if ($encryptedKey === false) {
            throw new \RuntimeException('رمزنگاری کلید محتوا با RSA-OAEP-256 ناموفق بود.');
        }

        $encodedHeader = Base64UrlService::encode(self::encodeJson($header));

        // AES-256-GCM با AAD = هدر JWE (مطابق RFC 7516 §5.1)
        $tag = '';
        $ciphertext = openssl_encrypt(
            $payload,
            'aes-256-gcm',
            $cek,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $encodedHeader,
            16
        );

        if ($ciphertext === false) {
            throw new \RuntimeException('رمزنگاری AES-256-GCM محتوا ناموفق بود.');
        }

        return $encodedHeader . '.'
            . Base64UrlService::encode($encryptedKey) . '.'
            . Base64UrlService::encode($iv) . '.'
            . Base64UrlService::encode($ciphertext) . '.'
            . Base64UrlService::encode($tag);
    }

    /**
     * بارگذاری کلید عمومی سامانه با فالبک‌های فرمت:
     *   1) مستقیم (PEM کامل یا فرمت‌های پشتیبانی phpseclib3)
     *   2) بسته‌بندی دستی body خام base64 داخل هدر PEM
     *   3) گواهی X.509 → استخراج کلید عمومی
     *
     * ⚠️ phpseclib3 متد withOAEPPadding ندارد — padding پیش‌فرض رمزنگاری آن
     * همان OAEP است (RSA::$encryptionPadding = ENCRYPTION_OAEP)؛ هش OAEP و MGF
     * را صریح به SHA-256 می‌ستیم تا RSA-OAEP-256 تضمین شود (RFC 7518).
     */
    private static function loadServerKey(string $key): RSA
    {
        try {
            return RSA::loadPublicKey($key)
                ->withHash('sha256')
                ->withMGFHash('sha256');
        } catch (\Throwable) {
            // تلاش بعدی
        }

        // کلید خام base64 بدون هدر PEM
        $body = trim(preg_replace('/\s+/', '', $key) ?? '');

        if ($body !== '' && ! str_contains($key, '-----')) {
            $wrapped = "-----BEGIN PUBLIC KEY-----\n".chunk_split($body, 64, "\n")."-----END PUBLIC KEY-----";

            try {
                return RSA::loadPublicKey(trim($wrapped))
                    ->withHash('sha256')
                    ->withMGFHash('sha256');
            } catch (\Throwable) {
                // تلاش بعدی
            }
        }

        // گواهی X.509 — استخراج کلید عمومی
        try {
            $x509 = new \phpseclib3\File\X509();
            $x509->loadX509($key);
            $public = $x509->getPublicKey();

            if ($public instanceof RSA) {
                return $public
                    ->withHash('sha256')
                    ->withMGFHash('sha256');
            }
        } catch (\Throwable) {
            // همهٔ فالبک‌ها شکست خوردند
        }

        throw new \RuntimeException('کلید عمومی سامانه مودیان قابل بارگذاری نیست (PEM/base64/X.509 پشتیبانی می‌شود).');
    }

    private static function encodeJson(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $json === false ? '{}' : $json;
    }
}
