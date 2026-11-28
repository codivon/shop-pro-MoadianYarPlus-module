<?php

namespace Modules\MoadianYarPlus\Console\Commands;

use Illuminate\Console\Command;
use Modules\MoadianYarPlus\Services\GoodsMapperService;

/**
 * ایمپورت فایل رسمی شناسه کالا و خدمات (StuffIDs.xml از stuffid.tax.gov.ir).
 *
 * مثال: php artisan moadian-yar-plus:import-goods /path/to/StuffIDs.xml
 */
class ImportGoodsCommand extends Command
{
    protected $signature = 'moadian-yar-plus:import-goods {path : مسیر فایل XML رسمی شناسه کالا و خدمات}';

    protected $description = 'مودیان‌یار: ایمپورت فهرست رسمی شناسه کالا و خدمات سامانه مودیان از فایل XML';

    public function handle(GoodsMapperService $service): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path)) {
            $this->components->error('فایل XML یافت نشد: '.$path);

            return self::FAILURE;
        }

        $this->components->info('ایمپورت فهرست شناسه کالا آغاز شد — این عملیات ممکن است چند دقیقه طول بکشد...');

        $result = $service->importXml($path);

        if ($result['ok']) {
            $this->components->info($result['message']);

            return self::SUCCESS;
        }

        $this->components->error($result['message']);

        return self::FAILURE;
    }
}
