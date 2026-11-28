<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\ErrorCatalog;

/**
 * صفحهٔ راهنما و آموزش پکیج مودیان‌یار پلاس.
 *
 * اسکرین‌شات‌های گام‌ها اختیاری‌اند: هر فایل تصویری که در مسیر انتشار
 * public/modules/moadianyarplus/img/guide/<نام‌اسلات>.(png|jpg|jpeg|webp)
 * قرار بگیرد، به‌صورت خودکار در گام متناظر نمایش داده می‌شود؛ اگر نبود،
 * یک قاب راهنمای تمیز نشان داده می‌شود که نام فایل مورد انتظار را می‌گوید
 * (بدون هیچ خطا/لاگی — اسکرین‌شات‌ها بخشی از کیفیت راهنما هستند نه الزام اجرا).
 */
class GuideController extends Controller
{
    /** نام اسلات‌های شناخته‌شدهٔ اسکرین‌شات گام‌ها (برای ترتیب/مستندسازی) */
    public const GUIDE_SLOTS = [
        'step1-my-tax-login'       => 'ورود/ثبت‌نام در سامانه ملی مالیات (my.tax.gov.ir)',
        'step1-tax-password'       => 'دریافت رمز دوم مالیاتی',
        'step2-karpooshe-login'    => 'ورود به کارپوشهٔ مودیان (tp.tax.gov.ir)',
        'step2-certificate'        => 'صفحهٔ گواهی امضای دیجیتال در کارپوشه',
        'step2-openssl-export'     => 'استخراج کلید/گواهی از فایل p12 با OpenSSL',
        'step3-fiscal-id'          => 'دریافت شناسهٔ یکتای حافظهٔ مالیاتی',
        'step4-package-settings'   => 'صفحهٔ تنظیمات پکیج',
        'step4-test-connection'    => 'نتیجهٔ تست اتصال به سامانه',
        'step5-stuffid-download'   => 'دانلود StuffIDs.xml از stuffid.tax.gov.ir',
        'step5-goods-mapping'      => 'صفحهٔ ماپینگ کالای پکیج',
        'step6-invoice-send'       => 'ارسال/استعلام صورتحساب از لیست پکیج',
        'step7-report-tax'         => 'گزارش مالیاتی شمسی و خروجی CSV',
    ];

    public function index()
    {
        return view('moadianyarplus::back.guide.index', [
            'errorCatalog' => ErrorCatalog::all(),
            'aiAvailable'  => AiAssistantService::available(),
            'guideImages'  => self::guideImages(),
            'guideSlots'   => self::GUIDE_SLOTS,
        ]);
    }

    /**
     * اسکرین‌شات‌های موجود گام‌ها — «نام اسلات ⇒ مسیر نسبی زیر پوشهٔ asset ماژول».
     *
     * @return array<string, string>
     */
    public static function guideImages(): array
    {
        $dir = public_path('modules/moadianyarplus/img/guide');
        $map = [];

        if (! is_dir($dir)) {
            return $map;
        }

        $files = glob($dir.'/*') ?: [];

        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
                continue;
            }

            $name = basename($file, '.'.$ext);
            $map[$name] = 'img/guide/'.basename($file);
        }

        ksort($map);

        return $map;
    }
}
