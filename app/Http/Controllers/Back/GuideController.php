<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\ErrorCatalog;
use Modules\MoadianYarPlus\Support\GuideImagePublisher;

/**
 * صفحهٔ راهنما و آموزش پکیج مودیان‌یار پلاس.
 *
 * اسکرین‌شات‌های گام‌ها: تصاویر همراه پکیج (public/img/guide) هنگام بوت و
 * بارگذاری صفحه به‌صورت خودکار به پوشهٔ عمومی میزبان منتشر می‌شوند و تصویری
 * که کاربر با نام اسلات در public/modules/moadianyarplus/img/guide/ بگذارد
 * (png|jpg|jpeg|webp|gif) همیشه اولویت دارد؛ فقط اسلاتِ «دارای تصویر»
 * رندر می‌شود و اسلات خالی هیچ‌چیز نشان نمی‌دهد.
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
        // انتشار خودکار تصاویر همراه پکیج به پوشهٔ عمومی میزبان (فقط فایل مفقود)
        GuideImagePublisher::publishShipped();

        return view('moadianyarplus::back.guide.index', [
            'errorCatalog' => ErrorCatalog::all(),
            'aiAvailable'  => AiAssistantService::available(),
            'guideImages'  => GuideImagePublisher::scan(),
            'guideSlots'   => self::GUIDE_SLOTS,
        ]);
    }

    /**
     * سرو تصویر راهنما از پوشهٔ خود پکیج — پشتیبان هاست‌هایی که پوشهٔ
     * public آن‌ها قابل نوشتن نیست (انتشار خودکار ناموفق می‌ماند).
     */
    public function image(string $slot)
    {
        $file = GuideImagePublisher::moduleFileFor($slot);

        abort_unless($file !== null, 404);

        return response()->file($file['abs'], [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
