<?php

namespace Modules\MoadianYarPlus\Services\Crypto;

/**
 * کدگذاری Base64-URL (بدون padding) — اجزای JWS/JWE مطابق RFC 4648 §5.
 */
class Base64UrlService
{
    public static function encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function decode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
