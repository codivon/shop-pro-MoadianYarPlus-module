<?php

namespace Modules\MoadianYarPlus\Services;

use Modules\MoadianYarPlus\Models\MoadianInvoice;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;

/**
 * استعلام انبوه صورتحساب‌های در انتظار — اجرا با کرون (الگوی همگام‌سازی
 * موجودی پکیج حسابداری: فراخوانی هر ۱۰ دقیقه با گارد فاصلهٔ واقعی از تنظیمات).
 */
class InquiryService
{
    /**
     * بازهٔ بازبینی پیش‌نویسِ اعتبارسنجی‌ناموفق در زنجیرهٔ خودکار (ساعت).
     * ضد لاگ‌فرد: هر ۶ ساعت یک‌بار دوباره تلاش می‌شود (دادهٔ جدید سفارش/
     * ماپینگ تازه ممکن است مشکل را حل کرده باشد) — بدون کلید تنظیم اضافه.
     */
    private const AUTO_VALIDATE_RETRY_HOURS = 6;

    public function __construct(
        protected InvoiceService $invoices = new InvoiceService(),
    ) {
    }

    /**
     * یک اجرای کامل استعلام + اعتبارسنجی/ارسال خودکار (فقط با ارسال خودکار روشن).
     *
     * @return array{inquired: int, sent: int, errors: int, validated?: int}
     */
    public function run(): array
    {
        $stats = ['inquired' => 0, 'sent' => 0, 'errors' => 0];

        if (! MoadianSetting::enabled('moadian_yar_plus_enabled')) {
            return $stats;
        }

        try {
            // ۱) استعلام صورتحساب‌های در انتظار
            $stats['inquired'] = $this->pollPending();
        } catch (\Throwable $e) {
            MoadianLog::record('inquiry', 'خطای اجرای استعلام انبوه: '.$e->getMessage(), 'error');
            $stats['errors']++;
        }

        if (MoadianSetting::enabled('auto_send_enabled')) {
            try {
                // ۲) اعتبارسنجی خودکار پیش‌نویس‌های سفارش‌محور (فاز ۵) —
                //    موفق‌ها وضعیت validated می‌گیرند و در گام ۳ همان اجرا ارسال می‌شوند
                $stats['validated'] = $this->autoValidateDrafts()['validated'];
            } catch (\Throwable $e) {
                MoadianLog::record('validate', 'خطای اعتبارسنجی خودکار زنجیرهٔ ارسال: '.$e->getMessage(), 'error');
                $stats['errors']++;
            }

            try {
                // ۳) ارسال خودکار
                $stats['sent'] = $this->processQueue();
            } catch (\Throwable $e) {
                MoadianLog::record('send', 'خطای اجرای صف ارسال: '.$e->getMessage(), 'error');
                $stats['errors']++;
            }
        }

        return $stats;
    }

    /**
     * استعلام همهٔ صورتحساب‌های pending که وقت استعلام‌شان رسیده.
     */
    public function pollPending(): int
    {
        $batch = MoadianSetting::pollBatchSize();
        $afterMinutes = max(1, (int) MoadianSetting::get('poll_after_minutes', '5'));

        $invoices = MoadianInvoice::query()
            ->where('status', MoadianInvoice::STATUS_PENDING)
            ->where('environment', MoadianSetting::environment())
            ->whereNotNull('uid')
            ->where('sent_at', '<', now()->subMinutes($afterMinutes))
            ->orderBy('sent_at')
            ->limit($batch)
            ->get();

        $count = 0;

        foreach ($invoices as $invoice) {
            $result = $this->invoices->inquireInvoice($invoice);
            $count++;

            if (! $result['ok']) {
                // خطای ترنسپورت/رد استعلام — استعلام بعدی ادامه می‌یابد
                continue;
            }

            // وضعیت SUCCESS/FAILED شد — ادامهٔ حلقه
        }

        if ($count > 0) {
            MoadianLog::record('inquiry', 'استعلام انبوه: '.$count.' صورتحساب بررسی شد.', 'info');
        }

        return $count;
    }

    /**
     * اعتبارسنجی خودکار پیش‌نویس‌های سفارش‌محور — گام زنجیرهٔ کامل ارسال خودکار (فاز ۵).
     *
     * محدودهٔ سخت‌گیرانه (ضد شگفتی مالیاتی):
     *  - فقط پیش‌نویس‌های origin='auto' ساخته‌شده از پرداخت سفارش (order_id ثبت‌شده) —
     *    پیش‌نویس‌های ویزارد ('wizard')، برگشت/اصلاحیه/ابطال و دستی هیچ‌گاه خودکار
     *    اعتبارسنجی نمی‌شوند (تصمیم آگاهانهٔ ادمین؛ اصل مستند ویزارد حفظ می‌ماند).
     *  - فقط داخل مهلت قانونی ارسال و محیط فعال.
     *  - ردیف کالای بدون ماپینگ (شناسهٔ جایگزین) → تصمیم دستی — هم‌سو با پرچم ویزارد.
     *  - با سقف batch استعلام؛ پیش‌نویسِ اعتبارسنجی‌ناموفق هر ۶ ساعت یک‌بار بازبینی می‌شود
     *    (ضد لاگ‌فرد کرون هر ۱۰ دقیقه).
     *
     * موفق: وضعیت validated (ارسال در همان اجرا با processQueue) — ناموفق: پیش‌نویس می‌ماند + لاگ.
     *
     * @return array{validated: int, errors: int}
     */
    public function autoValidateDrafts(): array
    {
        $stats = ['validated' => 0, 'errors' => 0];

        $batch = MoadianSetting::pollBatchSize();
        $maxAttempts = max(1, (int) MoadianSetting::get('max_send_attempts', '5'));
        $fallbackGoods = (string) MoadianSetting::get('fallback_goods_id', '2720000166053');

        $invoices = MoadianInvoice::query()
            ->where('status', MoadianInvoice::STATUS_DRAFT)
            ->where('environment', MoadianSetting::environment())
            ->whereNotNull('order_id')
            ->limit($batch)
            ->get();

        foreach ($invoices as $invoice) {
            // فقط زنجیرهٔ خودکارِ سفارش‌پرداختی (origin='auto') — پیش‌نویس‌های
            // ویزارد ('wizard')، برگشت/اصلاحیه/ابطال ('return-of-*' و …) و دستی
            // (بدون order_id — در کوئری فیلتر شده) همیشه مسیر دستی می‌روند
            $meta = is_array($invoice->meta) ? $invoice->meta : [];

            if ((string) ($meta['origin'] ?? '') !== 'auto') {
                continue;
            }

            // ردیف کالای بدون ماپینگ (شناسهٔ جایگزین ثبت شده) → تصمیم دستی —
            // هم‌سو با پرچم کیفیت دادهٔ ویزارد «بدون ماپینگ»: ارسال با شناسهٔ
            // جایگزین باید تصمیم آگاهانهٔ ادمین باشد، نه خروجی کرون
            $hasUnmappedProduct = $invoice->items()
                ->where('item_type', 'product')
                ->whereNotNull('product_id')
                ->where('sstid', $fallbackGoods)
                ->exists();

            if ($hasUnmappedProduct) {
                continue;
            }

            if (! $invoice->isWithinDeadline()) {
                continue; // خارج مهلت — هشدار مهلت در لیست/داشبورد نمایش داده می‌شود
            }

            if ((int) $invoice->attempts >= $maxAttempts) {
                continue;
            }

            // ضد لاگ‌فرد: آخرین اعتبارسنجی ناموفقِ تازه → رد شدن بدون بازبینی مجدد
            // (مقایسهٔ مهرزمانی مستقیم — مستقل از رفتار نسخه‌های Carbon)
            $validation = (array) ($meta['validation'] ?? []);
            $checkedTs = isset($validation['checked_at']) ? \Carbon\Carbon::parse((string) $validation['checked_at'])->getTimestamp() : null;

            if (! ($validation['valid'] ?? false)
                && $checkedTs !== null
                && now()->getTimestamp() - $checkedTs < self::AUTO_VALIDATE_RETRY_HOURS * 3600) {
                continue;
            }

            $result = $this->invoices->validateInvoice($invoice);

            if ($result['ok']) {
                $stats['validated']++;
            } else {
                $stats['errors']++;
            }
        }

        if ($stats['validated'] > 0) {
            MoadianLog::record('validate', 'اعتبارسنجی خودکار زنجیرهٔ ارسال: '.$stats['validated'].' پیش‌نویس واجد شرایط تأیید شد.', 'info');
        }

        return $stats;
    }

    /**
     * ارسال صورتحساب‌های validated/queued داخل مهلت — فقط با auto_send_enabled.
     */
    public function processQueue(): int
    {
        $batch = MoadianSetting::pollBatchSize();

        $invoices = MoadianInvoice::query()
            ->whereIn('status', [MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_QUEUED])
            ->where('environment', MoadianSetting::environment())
            // سقف تلاش در کوئری هم اعمال می‌شود — پیش‌نویسِ سقف‌خورده در هر اجرا لاگ warn تکراری نمی‌گیرد
            ->where('attempts', '<', max(1, (int) MoadianSetting::get('max_send_attempts', '5')))
            // قدیمی‌ترین صدور = نزدیک‌ترین به مهلت قانونی — اول از همه ارسال می‌شود
            ->orderBy('created_at')
            ->limit($batch)
            ->get();

        $sent = 0;

        foreach ($invoices as $invoice) {
            if (! $invoice->canSend()) {
                continue;
            }

            $result = $this->invoices->sendInvoice($invoice);

            if ($result['ok']) {
                $sent++;
            } else {
                MoadianLog::record('send', 'ارسال صف صورتحساب #'.$invoice->id.' ناموفق: '.$result['message'], 'warn', $invoice->id, $invoice->order_id);
            }
        }

        if ($sent > 0) {
            MoadianLog::record('send', 'ارسال خودکار: '.$sent.' صورتحساب به سامانه تحویل شد.', 'success');
        }

        return $sent;
    }
}
