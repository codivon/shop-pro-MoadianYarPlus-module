<?php

namespace Modules\MoadianYarPlus\Services;

use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\Crypto\Base64UrlService;
use Modules\MoadianYarPlus\Services\Crypto\JweService;
use Modules\MoadianYarPlus\Services\Crypto\JwsService;

/**
 * کلاینت REST سامانه مودیان — پروتکل نسخهٔ ۲ (گواهی امضای دیجیتال).
 *
 * جریان هر فراخوانی (مطابق دستورالعمل فنی نسخهٔ ۲):
 *   1. GET  /nonce?timeToLive=…        → nonce
 *   2. JWS_RS256({nonce, clientId})    → توکن (Authorization: Bearer)
 *   3. GET /server-information         → کلید عمومی رمزنگاری سامانه (کش ۱ ساعت)
 *   4. صورتحساب = JWS(داده) → JWE(JWS) → POST /invoice
 *   5. GET /inquiry-by-uid | /inquiry-by-reference-id
 *
 * استثناها:
 *   • MoadianTransportException — شبکه/تایم‌اوت/۵xx: وضعیت صورتحساب معلوم نیست
 *     (ممکن است ثبت شده باشد) → تماس‌گیرنده باید status=pending بگذارد نه failed.
 *   • MoadianRejectionException — رد قطعی با پاسخ JSON سامانه.
 */
class MoadianClient
{
    /** کش کلید عمومی سامانه (کلید Cache لاراول) */
    private const SERVER_INFO_CACHE = 'moadian-yar-plus.server-info';

    public function __construct()
    {
    }

    /* ==================== عملیات عمومی ==================== */

    /** گرفتن nonce از سامانه (TTL تصادفی ۱۰۰ تا ۲۰۰ ثانیه — الگوی SDK مرجع) */
    public function requestNonce(): string
    {
        $ttl = random_int(100, 200);
        $response = $this->http('GET', $this->baseUrl() . '/nonce?timeToLive=' . $ttl, null, false);

        $nonce = $response['nonce'] ?? null;

        if (! is_string($nonce) || $nonce === '') {
            throw new MoadianRejectionException('پاسخ nonce سامانه معتبر نبود.', $response);
        }

        return $nonce;
    }

    /** ساخت توکن دسترسی = JWS({nonce, clientId}) — در هر فراخوانی تازه ساخته می‌شود */
    public function requestToken(): string
    {
        $clientId = $this->clientId();
        $nonce = $this->requestNonce();

        $header = JwsService::moadianHeader($this->certificate());

        return JwsService::create($this->privateKey(), $header, [
            'nonce' => $nonce,
            'clientId' => $clientId,
        ]);
    }

    /** اطلاعات کلیدهای عمومی سامانه (رمزنگاری JWE) — کش با TTL یک ساعت */
    public function serverInformation(bool $fresh = false): array
    {
        if (! $fresh) {
            $cached = cache(self::SERVER_INFO_CACHE);
            if (is_array($cached) && isset($cached['publicKeys'])) {
                return $cached;
            }
        }

        $token = $this->requestToken();
        $response = $this->http(
            'GET',
            $this->baseUrl() . '/server-information',
            null,
            true,
            $token
        );

        $data = $response['result'] ?? $response;

        if (! is_array($data) || ! isset($data['publicKeys']) || ! is_array($data['publicKeys'])) {
            throw new MoadianRejectionException('دریافت اطلاعات کلیدهای عمومی سامانه مودیان ناموفق بود.', $response);
        }

        cache([self::SERVER_INFO_CACHE => $data], now()->addHour());

        return $data;
    }

    /**
     * ساخت یک پکت صورتحساب کامل: JWS(داده) داخل JWE(کلید سامانه).
     *
     * @param  array<string, mixed>  $headerPayload  header صورتحساب (فیلدهای رسمی)
     * @param  array<int, array<string, mixed>>  $bodyPayload  ردیف‌ها
     * @param  array<int, array<string, mixed>>  $paymentsPayload  پرداخت‌ها
     * @param  string|null  $serverPublicKey  کلید عمومی سامانه (null = از کش/سامانه)
     * @param  string|null  $serverKeyId  شناسهٔ کلید سامانه (null = از کش/سامانه)
     * @return array{payload: string, header: array{requestTraceId: string, fiscalId: string}}
     */
    public function buildInvoicePacket(
        array $headerPayload,
        array $bodyPayload,
        array $paymentsPayload,
        ?string $serverPublicKey = null,
        ?string $serverKeyId = null
    ): array {
        $serverInfo = ($serverPublicKey !== null && $serverKeyId !== null)
            ? ['publicKeys' => [['key' => $serverPublicKey, 'id' => $serverKeyId, 'algorithm' => 'RSA']]]
            : $this->serverInformation();

        // انتخاب کلید RSA فعال سامانه
        $publicKey = null;
        $keyId = null;

        foreach ((array) ($serverInfo['publicKeys'] ?? []) as $k) {
            if (($k['algorithm'] ?? '') === 'RSA' && ! empty($k['key']) && ! empty($k['id'])) {
                $publicKey = $k['key'];
                $keyId = $k['id'];
                break;
            }
        }

        if ($publicKey === null) {
            throw new MoadianRejectionException('کلید عمومی RSA فعال در اطلاعات سامانه یافت نشد.', $serverInfo);
        }

        // ۱) امضای دادهٔ صورتحساب با کلید خصوصی مودی (JWS)
        $invoiceJws = JwsService::create(
            $this->privateKey(),
            JwsService::moadianHeader($this->certificate()),
            [
                'header' => $headerPayload,
                'body' => array_values($bodyPayload),
                'payments' => array_values($paymentsPayload),
            ]
        );

        // ۲) رمزنگاری JWS با کلید عمومی سامانه (JWE)
        $jwe = JweService::create([
            'alg' => 'RSA-OAEP-256',
            'enc' => 'A256GCM',
            'kid' => $keyId,
        ], $publicKey, $invoiceJws);

        return [
            'payload' => $jwe,
            'header' => [
                'requestTraceId' => self::guidV4(),
                'fiscalId' => $this->clientId(),
            ],
        ];
    }

    /**
     * ارسال پکت(های) صورتحساب — POST /invoice.
     *
     * @param  array<int, array{payload: string, header: array}>  $packets
     * @return array پاسخ نرمال‌شدهٔ سامانه (شامل result)
     */
    public function sendInvoice(array $packets): array
    {
        $token = $this->requestToken();

        $response = $this->http(
            'POST',
            $this->baseUrl() . '/invoice',
            array_values($packets),
            true,
            $token
        );

        $this->debugLog('send-invoice', $response);

        return $response;
    }

    /** استعلام با شناسهٔ یکتای درخواست (uid) — start/end با فرمت ISO8601 ایران */
    public function inquiryByUid(array $uids, ?string $start = null, ?string $end = null): array
    {
        $token = $this->requestToken();

        $params = ['fiscalId=' . urlencode($this->clientId())];
        foreach ($uids as $uid) {
            $params[] = 'uidList=' . urlencode((string) $uid);
        }

        if ($start !== null) {
            $params[] = 'start=' . urlencode($start);
        }
        if ($end !== null) {
            $params[] = 'end=' . urlencode($end);
        }

        $response = $this->http(
            'GET',
            $this->baseUrl() . '/inquiry-by-uid?' . implode('&', $params),
            null,
            true,
            $token
        );

        $this->debugLog('inquiry-by-uid', $response);

        return $response;
    }

    /** استعلام با شمارهٔ مرجع سامانه */
    public function inquiryByReference(array $referenceIds, ?string $start = null, ?string $end = null): array
    {
        $token = $this->requestToken();

        $params = [];
        foreach ($referenceIds as $ref) {
            $params[] = 'referenceIds=' . urlencode((string) $ref);
        }

        if ($start !== null) {
            $params[] = 'start=' . urlencode($start);
        }
        if ($end !== null) {
            $params[] = 'end=' . urlencode($end);
        }

        $response = $this->http(
            'GET',
            $this->baseUrl() . '/inquiry-by-reference-id?' . implode('&', $params),
            null,
            true,
            $token
        );

        $this->debugLog('inquiry-by-reference', $response);

        return $response;
    }

    /** اطلاعات حافظهٔ مالیاتی (memoryId) — تست سلامت اتصال */
    public function fiscalInformation(?string $memoryId = null): array
    {
        $memoryId = $memoryId ?: $this->clientId();
        $token = $this->requestToken();

        $response = $this->http(
            'GET',
            $this->baseUrl() . '/fiscal-information?memoryId=' . urlencode($memoryId),
            null,
            true,
            $token
        );

        $this->debugLog('fiscal-information', $response);

        return $response;
    }

    /* ==================== ابزارهای کمکی ==================== */

    /** آدرس پایهٔ محیط فعال */
    protected function baseUrl(): string
    {
        return MoadianSetting::baseUrl();
    }

    protected function clientId(): string
    {
        $id = trim((string) MoadianSetting::get('fiscal_memory_id'));

        if ($id === '') {
            throw new MoadianConfigurationException('شناسه یکتای حافظه مالیاتی (clientId) تنظیم نشده است.');
        }

        return $id;
    }

    protected function privateKey(): string
    {
        $key = (string) MoadianSetting::get('private_key');

        if ($key === '') {
            throw new MoadianConfigurationException('کلید خصوصی تنظیم نشده است.');
        }

        // کلیدها هنگام ذخیره رمزنگاری می‌شوند — اینجا باز می‌کنیم
        if (! str_contains($key, 'PRIVATE KEY')) {
            try {
                $decrypted = \Illuminate\Support\Facades\Crypt::decryptString($key);
                return $decrypted;
            } catch (\Throwable $e) {
                throw new MoadianConfigurationException('کلید خصوصی ذخیره‌شده قابل بازگشایی نیست — آن را دوباره در تنظیمات ثبت کنید.');
            }
        }

        return $key;
    }

    protected function certificate(): string
    {
        $cert = (string) MoadianSetting::get('certificate');

        if ($cert === '') {
            throw new MoadianConfigurationException('گواهی امضای دیجیتال تنظیم نشده است.');
        }

        if (! str_contains($cert, 'BEGIN CERTIFICATE')) {
            return $cert; // خام — همان base64 بدون خطوط PEM
        }

        return trim(str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'], '', $cert));
    }

    /**
     * HTTP با گارد زمان — استثنای ترنسپورت جدا از رد قطعی.
     *
     * @return array<string, mixed>
     */
    protected function http(string $method, string $url, ?array $body, bool $auth, ?string $token = null): array
    {
        $client = new \GuzzleHttp\Client([
            'timeout' => 60,
            'connect_timeout' => 15,
            // قابل خاموش‌کردن از تنظیمات برای هاست‌هایی با CA bundle قدیمی
            'verify' => MoadianSetting::enabled('verify_ssl'),
            'http_errors' => false,
        ]);

        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => '*/*',
            'Cache-Control' => 'no-cache',
        ];

        if ($auth && $token) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $options = ['headers' => $headers];

        if ($body !== null) {
            $options['body'] = json_encode(
                $body,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
        }

        try {
            $res = $client->request($method, $url, $options);
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            throw new MoadianTransportException('اتصال به سامانه مودیان برقرار نشد: ' . $e->getMessage(), 0, $e);
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            throw new MoadianTransportException('خطای شبکه در ارتباط با سامانه مودیان: ' . $e->getMessage(), 0, $e);
        }

        $status = $res->getStatusCode();
        $raw = (string) $res->getBody();

        if ($status >= 500) {
            throw new MoadianTransportException('سامانه مودیان پاسخ خطای سرور داد (HTTP ' . $status . ').');
        }

        $decoded = json_decode($raw, true, 512, JSON_BIGINT_AS_STRING);

        if (! is_array($decoded)) {
            if ($status === 401 || $status === 403) {
                throw new MoadianConfigurationException('سامانه مودیان احراز هویت را رد کرد (HTTP ' . $status . ') — کلید/گواهی/clientId را بررسی کنید.');
            }

            throw new MoadianTransportException('پاسخ نامعتبر از سامانه مودیان (HTTP ' . $status . ').');
        }

        if ($status >= 400) {
            throw new MoadianRejectionException(
                'سامانه مودیان درخواست را رد کرد (HTTP ' . $status . ').',
                $decoded
            );
        }

        return $decoded;
    }

    /** لاگ دیباگ درخواست/پاسخ — فقط با debug_log_enabled (بدون دادهٔ کلید) */
    protected function debugLog(string $action, array $response): void
    {
        if (! MoadianSetting::enabled('debug_log_enabled')) {
            return;
        }

        MoadianLog::record($action, 'پاسخ سامانه مودیان — ' . mb_substr(json_encode($response, JSON_UNESCAPED_UNICODE) ?: '', 0, 900), 'info', null, null, null);
    }

    /** GUID نسخهٔ ۴ استاندارد */
    public static function guidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /** بازهٔ استعلام از امروز تهران (الگوی SDK مرجع — نانوثانیه + +03:30) */
    public static function todayRange(): array
    {
        $tz = new \DateTimeZone('Asia/Tehran');
        $today = new \DateTimeImmutable('today', $tz);

        return [
            'start' => $today->format('Y-m-d') . 'T00:00:00.000000000+03:30',
            'end' => $today->format('Y-m-d') . 'T23:59:59.999999999+03:30',
        ];
    }
}
