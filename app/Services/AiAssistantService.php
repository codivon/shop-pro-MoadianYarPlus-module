<?php

namespace Modules\MoadianYar\Services;

use Illuminate\Support\Facades\Log;
use Modules\MoadianYar\Models\MoadianLog;
use Modules\MoadianYar\Models\MoadianSetting;

/**
 * دستیار هوش مصنوعی مودیان‌یار — خودکارسازی کارهای هوشمند.
 *
 * اتصال «نرم» به زیرساخت AI فروشگاه (پکیج هوش مصنوعی — AiProviderRegistry
 * با fallback چندسرویسی): اگر پکیج AI نصب/فعال نباشد، ویژگی‌های AI بی‌صدا
 * غیرفعال می‌شوند و پکیج کامل بدون AI کار می‌کند.
 *
 * ⚠️ قانون ایمنی: خروجی AI فقط «پیشنهاد» است — دادهٔ مالیاتی (شناسه کالا،
 * خریدار) هرگز خودکار ارسال نمی‌شود؛ ادمین تأیید می‌کند.
 *
 * کاربردها:
 *   1. پیشنهاد شناسه کالا/خدمت برای محصول (با کاندیدهای فهرست رسمی)
 *   2. توضیح فارسی خطای سامانه + راه رفع
 *   3. تحلیل سلامت صورتحساب قبل از ارسال (چک فیلدهای حساس + توضیح هشدارها)
 */
class AiAssistantService
{
    /** آیا AI در دسترس است؟ (پکیج هوش مصنوعی نصب + فعال + گیت پکیج) */
    public static function available(): bool
    {
        try {
            if (! class_exists(\Modules\ArtificialIntelligence\Services\AiProviderRegistry::class)) {
                return false;
            }

            if (! class_exists(\Modules\ArtificialIntelligence\Models\AiSetting::class)) {
                return false;
            }

            if (! MoadianSetting::enabled('ai_enabled')) {
                return false;
            }

            return \Modules\ArtificialIntelligence\Models\AiSetting::enabled('ai_enabled');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * پیشنهاد شناسه کالا برای محصول — AI بین کاندیدهای فهرست رسمی انتخاب می‌کند.
     *
     * @param  string  $title  نام محصول
     * @param  string  $description  توضیحات محصول
     * @param  array<int, array<string, mixed>>  $candidates  کاندیدهای GoodsMapperService
     * @return array{ok: bool, sstid?: string, sstt?: string, mu?: ?string, reason?: string, message: string}
     */
    public function suggestGoodsMapping(string $title, string $description, array $candidates): array
    {
        if (! self::available()) {
            return ['ok' => false, 'message' => 'دستیار هوش مصنوعی در دسترس نیست — پیشنهاد واژه‌ای ساده از صفحهٔ ماپینگ استفاده کنید.'];
        }

        if ($candidates === []) {
            return ['ok' => false, 'message' => 'کاندیدایی در فهرست رسمی یافت نشد — ابتدا XML شناسه‌ها را ایمپورت کنید یا جست‌وجوی دقیق‌تری بزنید.'];
        }

        $list = '';
        foreach (array_slice($candidates, 0, 12) as $i => $c) {
            $list .= ($i + 1).'. شناسه: '.$c['sstid'].' — شرح: '.mb_substr((string) $c['sstt'], 0, 120)
                .' — نرخ VAT: '.$c['vat']."\n";
        }

        $system = 'تو مشاور مالیاتی سامانه مودیان ایران هستی. بین شناسه‌های کالا/خدمت ارائه‌شده، '
            .'درست‌ترین شناسه را برای محصول کاربر انتخاب کن. فقط JSON پاسخ بده بدون markdown: '
            .'{"sstid": "شناسه انتخابی", "reason": "توضیح یک‌جمله‌ای فارسی"} '
            .'اگر هیچ کاندیدایی مناسب نیست، sstid را خالی "" بده.';

        $user = "محصول: {$title}\n".($description !== '' ? "توضیح: ".mb_substr($description, 0, 600)."\n" : '')
            ."\nکاندیداها:\n".$list;

        $content = $this->chat($system, $user);

        if ($content === null) {
            return ['ok' => false, 'message' => 'درخواست هوش مصنوعی ناموفق بود — از پیشنهاد واژه‌ای استفاده کنید.'];
        }

        $decoded = $this->extractJson($content);

        $sstid = trim((string) ($decoded['sstid'] ?? ''));

        if ($sstid === '') {
            return ['ok' => false, 'message' => 'هوش مصنوعی کاندیدای مناسبی نیافت — جست‌وجوی دقیق‌تر کنید.'];
        }

        // فقط بین کاندیدها انتخاب معتبر است (ضد توهم شناسهٔ ناموجود)
        $chosen = null;
        foreach ($candidates as $c) {
            if ((string) $c['sstid'] === $sstid) {
                $chosen = $c;
                break;
            }
        }

        if ($chosen === null) {
            return ['ok' => false, 'message' => 'پاسخ هوش مصنوعی به کاندیداهای فهرست متعهد نبود — از پیشنهاد واژه‌ای استفاده کنید.'];
        }

        MoadianLog::record('ai', 'پیشنهاد شناسهٔ کالا برای «'.mb_substr($title, 0, 60).'»: '.$sstid, 'info', null, null, ['sstid' => $sstid]);

        return [
            'ok' => true,
            'sstid' => $chosen['sstid'],
            'sstt' => $chosen['sstt'],
            'mu' => $chosen['mu'] ?? null,
            'reason' => (string) ($decoded['reason'] ?? ''),
            'message' => 'پیشنهاد آماده است — تأیید کنید.',
        ];
    }

    /**
     * توضیح فارسی خطای سامانه — اول دیکشنری داخلی، بعد AI.
     *
     * @return array{title: string, hint: string, ai: bool}
     */
    public function explainError(?string $code, string $message = ''): array
    {
        $catalog = ErrorCatalog::explain($code);

        $base = $catalog ?? [
            'title' => 'خطای سامانهٔ مودیان'.($code !== null && $code !== '' ? ' ('.$code.')' : ''),
            'hint' => mb_substr($message, 0, 300) !== '' ? mb_substr($message, 0, 300) : 'کد خطا در دیکشنری داخلی نیست.',
        ];

        if (! self::available()) {
            return ['title' => $base['title'], 'hint' => $base['hint'], 'ai' => false];
        }

        $system = 'تو مشاور فنی سامانه مودیان ایران هستی. دربارهٔ این خطا به فارسی روان توضیح بده: '
            .'چرا رخ داده و دقیقاً چطور رفع می‌شود. حداکثر ۴ جمله. بدون markdown.';

        $user = 'کد خطا: '.($code ?? 'نامشخص')."\n"
            .'توضیح دیکشنری: '.$base['title'].' — '.$base['hint']."\n"
            .'پیام سامانه: '.mb_substr($message, 0, 500);

        $content = $this->chat($system, $user);

        if ($content === null) {
            return ['title' => $base['title'], 'hint' => $base['hint'], 'ai' => false];
        }

        MoadianLog::record('ai', 'توضیح خطا '.($code ?? '-').' تولید شد.', 'info');

        return ['title' => $base['title'], 'hint' => $content, 'ai' => true];
    }

    /**
     * تحلیل سلامت صورتحساب پیش از ارسال — توضیح هشدارهای اعتبارسنجی با AI.
     *
     * @param  array<int, string>  $warnings
     */
    public function reviewInvoice(array $header, array $warnings, int $lineCount): ?string
    {
        if (! self::available() || $warnings === []) {
            return null;
        }

        $system = 'تو حسابدار ارشد سامانه مودیان ایران هستی. این هشدارهای صورتحساب الکترونیکی را '
            .'ارزیابی کن: آیا ارسال ایمن است؟ هر هشدار را یک‌خطی توضیح بده. حداکثر ۶ خط. بدون markdown.';

        $user = 'نوع صورتحساب: '.($header['inty'] ?? '-')
            .' | تعداد ردیف: '.$lineCount."\nهشدارها:\n- ".implode("\n- ", array_slice($warnings, 0, 6));

        return $this->chat($system, $user);
    }

    /* ==================== درونی ==================== */

    /**
     * تماس با زیرساخت AI فروشگاه — fallback چندسرویسی خودِ پکیج AI.
     */
    protected function chat(string $system, string $user): ?string
    {
        try {
            $registry = app(\Modules\ArtificialIntelligence\Services\AiProviderRegistry::class);

            $response = $registry->chatWithFallback([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ], [], 1);

            $content = $this->extractContent($response);

            return $content !== '' ? $content : null;
        } catch (\Throwable $e) {
            Log::warning('MoadianYar AI: '.$e->getMessage());

            return null;
        }
    }

    /** استخراج متن از پاسخ‌های مختلف درایورهای AI */
    protected function extractContent(mixed $response): string
    {
        if (is_string($response)) {
            return $response;
        }

        if (! is_array($response)) {
            return '';
        }

        foreach (['content', 'text', 'message'] as $key) {
            if (isset($response[$key])) {
                if (is_string($response[$key])) {
                    return $response[$key];
                }
                if (is_array($response[$key])) {
                    $nested = $this->extractContent($response[$key]);
                    if ($nested !== '') {
                        return $nested;
                    }
                }
            }
        }

        if (isset($response['choices'][0])) {
            return $this->extractContent($response['choices'][0]);
        }

        if (isset($response['result'])) {
            return $this->extractContent($response['result']);
        }

        return '';
    }

    /** استخراج JSON از پاسخ AI — تحمل markdown fence */
    protected function extractJson(string $content): array
    {
        $content = trim($content);

        // ```json ... ```
        if (preg_match('/```(?:json)?\s*(.*?)```/s', $content, $m)) {
            $content = trim($m[1]);
        }

        $decoded = json_decode($content, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        // اولین شیء JSON داخل متن
        if (preg_match('/\{.*\}/s', $content, $m)) {
            $decoded = json_decode($m[0], true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
