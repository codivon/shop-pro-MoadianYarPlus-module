<?php

namespace Modules\MoadianYarPlus\Console\Commands;

use Illuminate\Console\Command;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\InquiryService;

/**
 * استعلام وضعیت صورتحساب‌های در انتظار + صف ارسال خودکار.
 *
 * در Schedule هر ۱۰ دقیقه فراخوانی می‌شود ولی فاصلهٔ واقعی با کلید
 * poll_interval_minutes گارد می‌شود (pollDue) — فراخوانی مکرر هیچ بار
 * اضافه‌ای به سامانهٔ مودیان ندارد (الگوی accounting:sync-inventory).
 */
class PollInquiriesCommand extends Command
{
    protected $signature = 'moadian-yar-plus:poll-inquiries {--force : اجرای بدون گارد فاصلهٔ زمانی}';

    protected $description = 'مودیان‌یار: استعلام وضعیت صورتحساب‌های در انتظار + ارسال صف (اگر ارسال خودکار فعال باشد)';

    /** آخرین اجرای موفق — کلید Cache با TTL فاصلهٔ تنظیم‌شده */
    private const DUE_CACHE = 'moadian-yar-plus.poll.due';

    public function handle(InquiryService $service): int
    {
        if (! MoadianSetting::enabled('moadian_yar_plus_enabled')) {
            $this->components->info('پکیج مودیان‌یار غیرفعال است.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->isDue()) {
            return self::SUCCESS; // هنوز وقتش نشده — فراخوانی مکرر بی‌هزینه رد می‌شود
        }

        $stats = $service->run();

        cache([self::DUE_CACHE => now()->timestamp], now()->addMinutes(MoadianSetting::pollIntervalMinutes()));

        $this->components->info(sprintf(
            'استعلام: %d بررسی شد — اعتبارسنجی خودکار: %d — ارسال خودکار: %d — خطا: %d',
            $stats['inquired'],
            $stats['validated'] ?? 0,
            $stats['sent'],
            $stats['errors']
        ));

        return self::SUCCESS;
    }

    /** آیا فاصلهٔ تنظیم‌شدهٔ استعلام گذشته است؟ */
    protected function isDue(): bool
    {
        $last = cache(self::DUE_CACHE);

        if (! $last) {
            return true;
        }

        return now()->timestamp - (int) $last >= MoadianSetting::pollIntervalMinutes() * 60;
    }
}
