<?php

namespace Modules\MoadianYarPlus\Permissions;

use App\Models\Permission;

/**
 * تعریف پرمیژن‌های پکیج مودیان‌یار پلاس.
 *
 * در جدول permissions هسته ثبت می‌شوند (گیت‌های @can پنل قدیم + منوی
 * دو-پنلی ماژول از همین نام‌ها استفاده می‌کنند).
 *
 * ensureInDatabase() — خودترمیم (الگوی پکیج حسابداری): پکیج بدون نیاز به
 * اجرای دستی کامند، پرمیژن‌هایش را در بوت تضمین می‌کند (idempotent).
 */
class ModulesPermissions
{
    public static function all(): array
    {
        return [
            'moadian-yar-plus' => [
                'title' => 'مودیان‌یار پلاس',
                'values' => [
                    'invoices' => 'مدیریت صورتحساب‌های الکترونیکی',
                    'goods'    => 'ماپینگ شناسه کالا و خدمات',
                    'logs'     => 'گزارش اجراها و لاگ‌های مودیان',
                    'settings' => 'تنظیمات مودیان‌یار',
                ],
            ],
        ];
    }

    public static function rootKeys(): array
    {
        return array_keys(static::all());
    }

    /** نصب خودکار پرمیژن‌ها (self-heal) — از بوت پروایدر صدا زده می‌شود */
    public static function ensureInDatabase(): int
    {
        // گارد سریع: اگر ریشه موجود است، فرزندان هم توسط نصب‌کننده ساخته شده‌اند
        if (Permission::query()->where('name', 'moadian-yar-plus')->exists()) {
            return 0;
        }

        $ordering = (int) Permission::query()->max('ordering');

        foreach (static::all() as $name => $value) {
            self::ensureRecursive($name, $value, null, $ordering);
        }

        return 1;
    }

    private static function ensureRecursive(string $name, $value, ?int $parentId, int &$ordering): int
    {
        if (is_array($value) && isset($value['values'])) {
            $perm = Permission::query()->firstOrCreate(
                ['name' => $name],
                ['title' => $value['title'], 'ordering' => $ordering++, 'permission_id' => $parentId]
            );

            foreach ($value['values'] as $n => $val) {
                self::ensureRecursive($name.'.'.$n, $val, (int) $perm->id, $ordering);
            }

            return 1;
        }

        Permission::query()->firstOrCreate(
            ['name' => $name],
            ['title' => (string) $value, 'ordering' => $ordering++, 'permission_id' => $parentId]
        );

        return 1;
    }
}
