<?php

namespace Modules\MoadianYarPlus\Services;

use Illuminate\Support\Facades\Log;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Support\JalaliDate;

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

    /**
     * تحلیل وضعیت سلامت پکیج با هوش مصنوعی — متن کوتاه فارسی برای کارت داشبورد.
     *
     * ورودی فقط «شاخص» است و خروجی فقط «مشاوره» — هیچ داده‌ای تغییر نمی‌کند.
     * در نبودِ AI، داشبورد خلاصهٔ قطعیِ خودش را نشان می‌دهد (fallback).
     *
     * @param  array<string, mixed>  $metrics
     * @return string|null null یعنی AI در دسترس نبود یا پاسخ نداد
     */
    public function analyzeHealth(array $metrics): ?string
    {
        if (! self::available()) {
            return null;
        }

        $system = 'تو مشاور ارشد مالیاتی سامانه مودیان ایران هستی. بر اساس شاخص‌های زیر وضعیت پکیج '
            .'صورتحساب الکترونیکی یک فروشگاه را در حداکثر ۵ خط فارسی روان تحلیل کن: یک خط وضعیت کلی، '
            .'یک خط مهم‌ترین ریسک فوری، یک خط ریشهٔ خطاهای پرتکرار، یک خط اقدام مشخص برای همین امروز، '
            .'و یک خط توصیهٔ پیشگیرانه. بدون markdown و بدون فهرست شماره‌دار.';

        $user = 'محیط اتصال: '.($metrics['environment'] ?? '-')
            ."\nمجموع صورتحساب‌ها: ".JalaliDate::fa(number_format((float) ($metrics['total'] ?? 0)))
            ."\nثبت موفق: ".JalaliDate::fa(number_format((float) ($metrics['success'] ?? 0)))
            ."\nرد شده: ".JalaliDate::fa(number_format((float) ($metrics['failed'] ?? 0)))
            ."\nدر انتظار نتیجه: ".JalaliDate::fa(number_format((float) ($metrics['pending'] ?? 0)))
            ."\nپیش‌نویس: ".JalaliDate::fa(number_format((float) ($metrics['draft'] ?? 0)))
            ."\nدر انتظار اقدام در مهلت: ".JalaliDate::fa(number_format((float) ($metrics['unresolved'] ?? 0)))
            ."\nنرخ ثبت موفق: ".JalaliDate::fa(number_format((float) ($metrics['successRate'] ?? 0), 1)).'٪'
            ."\nنزدیک پایان مهلت ".MoadianSetting::sendDeadlineDays()." روزه: ".JalaliDate::fa(number_format((float) ($metrics['urgent'] ?? 0)))
            ."\nپوشش نگاشت کالا: ".JalaliDate::fa(number_format((float) ($metrics['mappingCoverage'] ?? 0), 0)).'٪';

        $certDaysLeft = $metrics['certDaysLeft'] ?? null;

        if ($certDaysLeft !== null) {
            $user .= "\nروز تا انقضای گواهی امضا: ".JalaliDate::fa(number_format((float) $certDaysLeft));
        }

        $topErrors = array_slice((array) ($metrics['topErrors'] ?? []), 0, 5);

        if ($topErrors !== []) {
            $user .= "\nخطاهای پرتکرار:";

            foreach ($topErrors as $error) {
                $user .= "\n- ".mb_substr((string) ($error['title'] ?? ($error['code'] ?? 'خطا')), 0, 80)
                    .' ('.JalaliDate::fa(number_format((float) ($error['count'] ?? 0))).' بار)';
            }
        }

        return $this->chat($system, $user);
    }

    /**
     * مشاورهٔ ویزارد صدور گذشته‌نگر — تحلیل پرچم‌های کیفیت دادهٔ یک دستهٔ سفارش.
     *
     * ورودی فقط «شاخص تجمیعی» است (بدون هیچ دادهٔ خریدار) و خروجی فقط
     * «مشاورهٔ متنی» — هیچ تغییری اعمال نمی‌کند و صدور را مسدود/مجاز نمی‌کند.
     *
     * @param  array<string, int|float>  $metrics
     * @return string|null null یعنی AI در دسترس نبود یا پاسخ نداد
     */
    public function analyzeWizardBatch(array $metrics): ?string
    {
        if (! self::available()) {
            return null;
        }

        $system = 'تو مشاور ارشد مالیاتی سامانه مودیان ایران هستی. ادمین یک فروشگاه می‌خواهد '
            .'برای گروهی از سفارش‌های پرداخت‌شدهٔ گذشته، پیش‌نویس صورتحساب الکترونیکی بسازد. '
            .'بر اساس شاخص‌های زیر در حداکثر ۴ خط فارسی روان راهنمایی کن: یک خط ریسک‌های اصلی '
            .'دسته، یک خط ترتیب اقدام مشخص (چه چیزی را قبل از صدور درست کند)، یک خط نکتهٔ مهلت '
            .'و نوع صورتحساب، یک خط توصیهٔ نهایی. بدون markdown و بدون فهرست شماره‌دار. '
            .'یادآوری مهم: تاریخ صدور همه به امروز ثبت می‌شود و این مطابق قاعده است — تاریخ سفارش را نباید صدرصد تکرار کند.';

        $user = 'تعداد سفارش انتخاب‌شده: '.JalaliDate::fa(number_format((float) ($metrics['selected'] ?? 0)))
            ."\nنوع پیش‌فرض صورتحساب: ".(($metrics['intyDefault'] ?? 1) === 1 ? 'نوع ۱ (با اطلاعات خریدار)' : 'نوع ۲ (بدون الزام خریدار)')
            ."\nکد ملی یا کد پستی خریدار ناقص: ".JalaliDate::fa(number_format((float) ($metrics['buyerMissing'] ?? 0)))
            ."\nسفارش با کالای بدون ماپینگ شناسه: ".JalaliDate::fa(number_format((float) ($metrics['unmapped'] ?? 0)))
            ." (مجموع ".JalaliDate::fa(number_format((float) ($metrics['unmappedProducts'] ?? 0)))." ردیف)"
            ."\nشامل بازگشت وجه: ".JalaliDate::fa(number_format((float) ($metrics['refunded'] ?? 0)))
            ."\nبدون شمارهٔ پیگیری پرداخت: ".JalaliDate::fa(number_format((float) ($metrics['noTracking'] ?? 0)))
            ."\nمبلغ صفر/بدون ردیف قابل صورتحساب: ".JalaliDate::fa(number_format((float) ($metrics['zeroPayable'] ?? 0)))
            ."\nپیرترین سفارش: ".JalaliDate::fa(number_format((float) ($metrics['oldestDays'] ?? 0))).' روز پیش';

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
            Log::warning('MoadianYarPlus AI: '.$e->getMessage());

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
