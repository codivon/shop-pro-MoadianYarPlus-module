<?php

namespace Modules\MoadianYarPlus\Console\Commands;

use App\Models\Permission;
use Illuminate\Console\Command;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Permissions\ModulesPermissions;

/**
 * نصب/حذف پرمیژن‌های پکیج مودیان‌یار پلاس.
 *
 * ⚠️ قرارداد اجباری نصب‌کنندهٔ هاست (PackageInstallerService):
 * مسیر کلاس باید دقیقاً Modules\{Name}\Console\Commands\InstallPermissionsCommand
 * و امضای آن {alias}:install-permissions {--remove} باشد — تغییر نام ممنوع.
 *
 * پس از نصب پرمیژن‌ها، مقادیر پیش‌فرض تنظیمات هم seed می‌شود تا پکیج از
 * لحظهٔ نصب آمادهٔ کار باشد. اجرای مجدد مقادیر تغییرکردهٔ ادمین را
 * بازنویسی نمی‌کند (idempotent).
 */
class InstallPermissionsCommand extends Command
{
    protected $signature = 'moadian-yar-plus:install-permissions {--remove}';

    protected $description = 'نصب یا حذف پرمیژن‌های پکیج مودیان‌یار پلاس';

    public $ordering;

    public $ids = [];

    public function handle(): int
    {
        if ($this->option('remove')) {
            return $this->removePermissions();
        }

        $result = $this->installPermissions();

        $this->seedDefaults();

        return $result;
    }

    protected function installPermissions(): int
    {
        $this->info('در حال نصب پرمیژن‌های پکیج مودیان‌یار پلاس...');
        $lastPermission = Permission::orderBy('ordering', 'desc')->first();
        $this->ordering = $lastPermission ? $lastPermission->ordering : 0;

        foreach (ModulesPermissions::all() as $name => $value) {
            $this->create($name, $value);
        }

        $this->info(count($this->ids).' پرمیژن نصب شد.');

        return self::SUCCESS;
    }

    private function create($name, $value, $permission_id = null)
    {
        if (is_array($value) && isset($value['values'])) {
            $existing = Permission::where('name', $name)->first();

            if ($existing === null) {
                $this->ordering++;
                $permission = Permission::create([
                    'name' => $name,
                    'title' => $value['title'],
                    'ordering' => $this->ordering,
                    'permission_id' => $permission_id,
                ]);
                $this->ids[] = $permission->id;
                $permission_id = $permission->id;
            } else {
                $permission_id = $existing->id;
            }

            foreach ($value['values'] as $n => $val) {
                $this->create($name.'.'.$n, $val, $permission_id);
            }
        } else {
            $existing = Permission::where('name', $name)->first();

            if ($existing === null) {
                $this->ordering++;
                $permission = Permission::create([
                    'name' => $name,
                    'title' => $value,
                    'ordering' => $this->ordering,
                    'permission_id' => $permission_id,
                ]);
                $this->ids[] = $permission->id;
            }
        }
    }

    /** مقادیر پیش‌فرض تنظیمات — idempotent (مقدار ادمین بازنویسی نمی‌شود) */
    protected function seedDefaults(): void
    {
        $created = 0;

        foreach (config('moadian-yar-plus.defaults', []) as $key => $default) {
            $exists = MoadianSetting::query()->where('key', $key)->exists();

            if ($exists) {
                continue;
            }

            MoadianSetting::query()->create(['key' => $key, 'value' => (string) $default]);
            $created++;
        }

        $this->info('مقادیر پیش‌فرض پکیج مودیان‌یار پلاس آماده است.'.($created > 0 ? " ({$created} کلید جدید)" : ''));
    }

    protected function removePermissions(): int
    {
        $this->info('در حال حذف پرمیژن‌های پکیج مودیان‌یار پلاس...');

        $deleted = Permission::where(function ($query) {
            $query->where('name', 'moadian-yar-plus')
                  ->orWhere('name', 'like', 'moadian-yar-plus.%');
        })->delete();

        $this->info("{$deleted} پرمیژن حذف شد.");

        return self::SUCCESS;
    }
}
