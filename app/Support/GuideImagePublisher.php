<?php

namespace Modules\MoadianYarPlus\Support;

/**
 * انتشار و یافتن تصاویر اسکرین‌شات راهنما.
 *
 * ریشهٔ باگ (رفع‌شده در v1.8.2): ۱۲ اسکرین‌شات داخل خود پکیج حمل می‌شد
 * (Modules/MoadianYarPlus/public/img/guide/) ولی اسکن صفحهٔ راهنما فقط پوشهٔ
 * عمومی میزبان (public/modules/moadianyarplus/img/guide/) را می‌دید و پارشیال
 * هم در نبودِ تصویر هیچ‌چیز رندر می‌کرد ⇒ تصویرِ همراه پکیج هرگز نمایش داده
 * نمی‌شد («تصویر هست ولی صفحه خالی است»).
 *
 * راه‌حل — خودکفایی کامل پکیج:
 *   ۱) publishShipped(): در بوت، هر تصویرِ همراه پکیج که در پوشهٔ عمومی میزبان
 *      نباشد کپی می‌شود (فقط فایل مفقود؛ تصویرِ جایگزین‌شدهٔ کاربر هرگز
 *      بازنویسی نمی‌شود) — الگوی انتشار asset اکوسیستم shop-pro.
 *   ۲) scan(): اسکن چندمحلی — دو واریانت نام پوشهٔ عمومی میزبان + پوشهٔ خود
 *      پکیج به‌عنوان پشتیبان؛ اولویت با میزبان (تصویر واقعی کاربر می‌برد).
 *   ۳) روت پشتیبان admin.moadian.guide-image تصویر را مستقیم از پوشهٔ پکیج
 *      سرو می‌کند تا هاست‌های با public فقط‌خواندنی هم تصویر ببینند.
 */
class GuideImagePublisher
{
    /** واریانت‌های نام پوشهٔ عمومی ماژول در public میزبان (به ترتیب اولویت) */
    private const HOST_DIR_NAMES = ['moadianyarplus', 'moadian-yar-plus'];

    /** پسوندهای مجاز تصویر */
    private const EXTENSIONS = ['png', 'jpg', 'jpeg', 'webp', 'gif'];

    /** پوشهٔ تصاویر همراه پکیج (حمل‌شده در خود ماژول) */
    public static function moduleDir(): string
    {
        return module_path('MoadianYarPlus', 'public/img/guide');
    }

    /** پوشهٔ عمومی میزبان — هدف انتشار (واریانت نخست) */
    public static function hostDir(): string
    {
        return public_path('modules/'.self::HOST_DIR_NAMES[0].'/img/guide');
    }

    /** همهٔ مکان‌های نامزد اسکن — به ترتیب اولویت (میزبان ⇒ پکیج) */
    public static function dirs(): array
    {
        $dirs = [];

        foreach (self::HOST_DIR_NAMES as $name) {
            $dirs[] = [
                'dir'    => public_path('modules/'.$name.'/img/guide'),
                'source' => 'public',
                'folder' => $name,
            ];
        }

        $dirs[] = [
            'dir'    => self::moduleDir(),
            'source' => 'module',
            'folder' => '',
        ];

        return $dirs;
    }

    /**
     * کپی یک‌بارهٔ تصاویر همراه پکیج به پوشهٔ عمومی میزبان — فقط فایل مفقود.
     *
     * با هر بوت فراخوانی می‌شود ولی وقتی همه کپی شده باشند فقط چند stat انجام
     * می‌دهد (ارزان و idempotent). هر خطا (مثلاً public فقط‌خواندنی) بی‌صدا
     * رد می‌شود — scan همچنان پوشهٔ خود پکیج را می‌بیند و روت پشتیبان جبران می‌کند.
     */
    public static function publishShipped(): void
    {
        $moduleDir = self::moduleDir();

        if (! is_dir($moduleDir)) {
            return;
        }

        try {
            $hostDir = self::hostDir();

            foreach (glob($moduleDir.'/*') ?: [] as $file) {
                if (! is_file($file)) {
                    continue;
                }

                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                if (! in_array($ext, self::EXTENSIONS, true)) {
                    continue;
                }

                $target = $hostDir.'/'.basename($file);

                if (is_file($target)) {
                    continue;
                }

                if (! is_dir($hostDir) && ! @mkdir($hostDir, 0755, true) && ! is_dir($hostDir)) {
                    return;
                }

                @copy($file, $target);
            }
        } catch (\Throwable $e) {
            // پوشهٔ عمومی میزبان قابل نوشتن نیست — روت پشتیبان guide-image جبران می‌کند
        }
    }

    /**
     * اسکن همهٔ مکان‌ها — «نام اسلات ⇒ آرایهٔ file/url/source».
     *
     * اولین مکانِ یافته می‌برد؛ پوشهٔ خود پکیج فقط پشتیبان است (تصویر واقعی
     * کاربر در پوشهٔ عمومی میزبان همیشه برنده می‌ماند).
     *
     * @return array<string, array{file: string, url: string, source: string}>
     */
    public static function scan(): array
    {
        $map = [];

        foreach (self::dirs() as $candidate) {
            if (! is_dir($candidate['dir'])) {
                continue;
            }

            foreach (glob($candidate['dir'].'/*') ?: [] as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

                if (! in_array($ext, self::EXTENSIONS, true)) {
                    continue;
                }

                $name = basename($file, '.'.$ext);

                if (isset($map[$name])) {
                    continue;
                }

                $map[$name] = [
                    'file'   => basename($file),
                    'url'    => self::urlFor($candidate, basename($file), $name),
                    'source' => $candidate['source'],
                ];
            }
        }

        ksort($map);

        return $map;
    }

    /**
     * URL نهایی تصویر —
     *   • مکان عمومی میزبان: لینک مستقیم asset (پوشهٔ واقعیِ یافته‌شده)
     *   • مکان پوشهٔ پکیج: روت پشتیبان سرو تصویر (برای public فقط‌خواندنی)
     */
    private static function urlFor(array $candidate, string $fileName, string $name): string
    {
        if ($candidate['source'] === 'public') {
            return asset('modules/'.$candidate['folder'].'/img/guide/'.$fileName);
        }

        try {
            return route('admin.moadian.guide-image', ['slot' => $name]);
        } catch (\Throwable $e) {
            return url('/admin/'.admin_route_prefix().'/moadian-yar-plus/guide-image/'.$name);
        }
    }

    /**
     * فایل تصویر یک اسلات از پوشهٔ خود پکیج — برای روت پشتیبان سرو تصویر.
     *
     * @return array{abs: string}|null
     */
    public static function moduleFileFor(string $slot): ?array
    {
        // فقط نام اسلات استاندارد — گارد مسیر (بدون دات‌دات/اسلش/نویسهٔ ناامن)
        if (! preg_match('/^[a-z0-9\-]{3,80}$/', $slot)) {
            return null;
        }

        foreach (glob(self::moduleDir().'/'.$slot.'.*') ?: [] as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (is_file($file) && in_array($ext, self::EXTENSIONS, true)) {
                return ['abs' => $file];
            }
        }

        return null;
    }
}
