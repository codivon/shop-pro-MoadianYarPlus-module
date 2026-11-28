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
    public function __construct(
        protected InvoiceService $invoices = new InvoiceService(),
    ) {
    }

    /**
     * یک اجرای کامل استعلام + ارسال صف (اگر ارسال خودکار روشن باشد).
     *
     * @return array{inquired: int, sent: int, errors: int}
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

        try {
            // ۲) ارسال خودکار — فقط اگر ادمین روشن کرده باشد
            if (MoadianSetting::enabled('auto_send_enabled')) {
                $stats['sent'] = $this->processQueue();
            }
        } catch (\Throwable $e) {
            MoadianLog::record('send', 'خطای اجرای صف ارسال: '.$e->getMessage(), 'error');
            $stats['errors']++;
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
     * ارسال صورتحساب‌های validated/queued داخل مهلت — فقط با auto_send_enabled.
     */
    public function processQueue(): int
    {
        $batch = MoadianSetting::pollBatchSize();

        $invoices = MoadianInvoice::query()
            ->whereIn('status', [MoadianInvoice::STATUS_VALIDATED, MoadianInvoice::STATUS_QUEUED])
            ->where('environment', MoadianSetting::environment())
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
