<?php

namespace Modules\MoadianYarPlus\Http\Controllers\Back;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianSetting;
use Modules\MoadianYarPlus\Services\AiAssistantService;
use Modules\MoadianYarPlus\Services\CertificateInspector;
use Modules\MoadianYarPlus\Services\MoadianClient;
use Throwable;

class SettingsController extends Controller
{
    /** کلیدهای فعال/غیرفعال — هر امکان یک کلید مستقل */
    protected const TOGGLES = [
        'moadian_yar_plus_enabled',
        'auto_draft_enabled',
        'auto_send_enabled',
        'ai_enabled',
        'accounting_bridge_enabled',
        'debug_log_enabled',
        'verify_ssl',
    ];

    /** کلیدهای متنی تنظیمات — کلید خصوصی/گواهی هرگز در این فهرست نیستند */
    protected const TEXT_KEYS = [
        'environment',
        'live_base_url',
        'sandbox_base_url',
        'fiscal_memory_id',
        'seller_tins',
        'inty_default',
        'inp_default',
        'payment_method_default',
        'settlement_method_default',
        'measurement_unit_default',
        'fallback_goods_id',
        'shipping_goods_id',
        'vat_default',
        'vat_mode',
        'currency_unit',
        'send_deadline_days',
        'poll_interval_minutes',
        'poll_batch_size',
        'poll_after_minutes',
        'max_send_attempts',
        'batch_send_size',
    ];

    public function edit()
    {
        $settings = [];

        foreach (self::TOGGLES as $key) {
            $settings[$key] = MoadianSetting::get($key, '0');
        }

        foreach (self::TEXT_KEYS as $key) {
            $settings[$key] = (string) MoadianSetting::get($key, '');
        }

        // فقط «بودن» کلید/گواهی نمایش داده می‌شود — هرگز مقدارشان
        $hasPrivateKey = filled(MoadianSetting::get('private_key'));
        $hasCertificate = filled(MoadianSetting::get('certificate'));

        // بازرسی گواهی امضا — سطح هشدار انقضا در کارت گواهی صفحهٔ تنظیمات
        $cert = CertificateInspector::inspect();

        // پکیج حسابداری نصب است؟ (برای نمایش وضعیت پل حسابداری — بدون فعال‌بودن)
        $accountingAvailable = class_exists(\Modules\Accounting\Services\SyncService::class)
            && class_exists(\Modules\Accounting\Models\AccountingSetting::class);

        return view('moadianyarplus::back.settings.index', [
            'settings'        => $settings,
            'hasPrivateKey'   => $hasPrivateKey,
            'hasCertificate'  => $hasCertificate,
            'privateKeyHint'  => $hasPrivateKey ? 'ذخیره‌شده (رمزنگاری‌شده)' : 'ثبت نشده',
            'aiAvailable'     => AiAssistantService::available(),
            'cert'            => $cert,
            'accountingAvailable' => $accountingAvailable,
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'environment'               => ['nullable', 'in:sandbox,live'],
            'live_base_url'             => ['nullable', 'string', 'max:255'],
            'sandbox_base_url'          => ['nullable', 'string', 'max:255'],
            'fiscal_memory_id'          => ['nullable', 'string', 'regex:/^[A-Za-z0-9]{2,6}$/'],
            'seller_tins'               => ['nullable', 'digits_between:4,30'],
            'inty_default'              => ['nullable', 'in:1,2'],
            'inp_default'               => ['nullable', 'in:1'],
            // روش پرداخت پیش‌فرض — فهرست رسمی کامل ۱..۷ (۱ نقدی، ۲ بانکداری الکترونیکی،
            // ۳ کارت بانکی، ۴ پایانهٔ فروشگاهی، ۵ درگاه اینترنتی، ۶ موبایل‌پای، ۷ کیف پول)
            'payment_method_default'    => ['nullable', 'in:1,2,3,4,5,6,7'],
            // ⚠️ setm=۳ (ترکیبی) نیازمند ارسال cap/insp/vop است — در نسخهٔ فعلی
            // پشتیبانی نمی‌شود (خطای سامانه 00029/00030 می‌دهد)؛ فقط نقدی/نسیه.
            'settlement_method_default' => ['nullable', 'in:1,2'],
            'measurement_unit_default'  => ['nullable', 'digits_between:1,3'],
            'fallback_goods_id'         => ['nullable', 'digits_between:7,20'],
            'shipping_goods_id'         => ['nullable', 'digits_between:7,20'],
            'vat_default'               => ['nullable', 'numeric', 'min:0', 'max:100'],
            'vat_mode'                  => ['nullable', 'in:inclusive,exclusive'],
            'currency_unit'             => ['nullable', 'in:rial,toman'],
            'send_deadline_days'        => ['nullable', 'integer', 'min:1', 'max:45'],
            'poll_interval_minutes'     => ['nullable', 'integer', 'min:5'],
            'poll_batch_size'           => ['nullable', 'integer', 'min:1', 'max:100'],
            'poll_after_minutes'        => ['nullable', 'integer', 'min:1'],
            'max_send_attempts'         => ['nullable', 'integer', 'min:1', 'max:20'],
            'batch_send_size'           => ['nullable', 'integer', 'min:1', 'max:50'],
            'private_key'               => ['nullable', 'string', 'max:20000'],
            'certificate'               => ['nullable', 'string', 'max:20000'],
        ], self::validationMessages(), self::validationAttributes());

        try {
            // ۱) کلیدهای فعال/غیرفعال — '1'/'0'
            // ⚠️ پل حسابداری وقتی پکیج حسابداری نصب/فعال نیست در فرم disabled است؛
            // چک‌باکس disabled به سرور نمی‌رسد — اگر همین‌طور بنویسیم، مقدارِ ذخیره‌شدهٔ
            // قبلی بی‌صدا صفر می‌شود؛ پس مقدار فعلی حفظ می‌شود.
            $toggles = self::TOGGLES;

            $accountingAvailable = class_exists(\Modules\Accounting\Services\SyncService::class)
                && class_exists(\Modules\Accounting\Models\AccountingSetting::class);

            if (! $accountingAvailable) {
                $toggles = array_values(array_diff($toggles, ['accounting_bridge_enabled']));

                MoadianSetting::set('accounting_bridge_enabled', MoadianSetting::get('accounting_bridge_enabled', '0'));
            }

            foreach ($toggles as $key) {
                MoadianSetting::set($key, $request->boolean($key) ? '1' : '0');
            }

            // ۲) محیط اتصال
            if (in_array($validated['environment'] ?? null, ['sandbox', 'live'], true)) {
                MoadianSetting::set('environment', $validated['environment']);
            }

            // ۳) آدرس‌های پایه — همیشه بدون / انتهایی
            foreach (['live_base_url', 'sandbox_base_url'] as $key) {
                if (filled($validated[$key] ?? null)) {
                    MoadianSetting::set($key, rtrim(trim((string) $validated[$key]), '/'));
                }
            }

            // ۴) شناسهٔ حافظهٔ مالیاتی — یکدست با حروف بزرگ
            if (filled($validated['fiscal_memory_id'] ?? null)) {
                MoadianSetting::set('fiscal_memory_id', strtoupper(trim((string) $validated['fiscal_memory_id'])));
            }

            // ۵) کد اقتصادی فروشنده
            if (filled($validated['seller_tins'] ?? null)) {
                MoadianSetting::set('seller_tins', trim((string) $validated['seller_tins']));
            }

            // ۶) مقادیر پیش‌فرض و عددی — فقط وقتی ورودی پر است
            foreach ([
                'inty_default',
                'inp_default',
                'payment_method_default',
                'settlement_method_default',
                'measurement_unit_default',
                'fallback_goods_id',
                'shipping_goods_id',
                'vat_default',
                'vat_mode',
                'currency_unit',
                'send_deadline_days',
                'poll_interval_minutes',
                'poll_batch_size',
                'poll_after_minutes',
                'max_send_attempts',
                'batch_send_size',
            ] as $key) {
                if (filled($validated[$key] ?? null)) {
                    MoadianSetting::set($key, (string) $validated[$key]);
                }
            }

            // ۷) کلید خصوصی — فقط اگر ورودی پر باشد؛ مقدار قبلی هرگز خالی نمی‌شود
            $keyError = null;

            if (filled($validated['private_key'] ?? null)) {
                $privateKey = trim((string) $validated['private_key']);

                if (str_contains($privateKey, 'PRIVATE KEY')) {
                    try {
                        MoadianSetting::set('private_key', Crypt::encryptString($privateKey));
                    } catch (Throwable $e) {
                        $keyError = 'رمزنگاری کلید خصوصی ناموفق بود و کلید ذخیره نشد.';
                    }
                } else {
                    $keyError = 'فرمت کلید خصوصی نامعتبر است — فایل PEM باید شامل «PRIVATE KEY» باشد؛ کلید ذخیره نشد.';
                }
            }

            // ۸) گواهی امضا — استخراج بخش base64 داخل PEM (بدون خطوط) یا پذیرش خام base64
            $certError = null;

            if (filled($validated['certificate'] ?? null)) {
                $certificate = trim((string) $validated['certificate']);

                if (str_contains($certificate, 'BEGIN CERTIFICATE') && str_contains($certificate, 'END CERTIFICATE')) {
                    $extracted = null;

                    if (preg_match('/-----BEGIN CERTIFICATE-----\s*(.+?)\s*-----END CERTIFICATE-----/s', $certificate, $m)) {
                        $base64 = preg_replace('/\s+/', '', $m[1]);

                        if (is_string($base64) && $base64 !== '' && preg_match('/^[A-Za-z0-9+\/=_-]+$/', $base64)) {
                            $extracted = $base64;
                        }
                    }

                    if ($extracted !== null) {
                        MoadianSetting::set('certificate', $extracted);
                    } else {
                        $certError = 'استخراج محتوای گواهی از فایل PEM ناموفق بود و گواهی ذخیره نشد.';
                    }
                } else {
                    $stripped = preg_replace('/\s+/', '', $certificate);

                    if (is_string($stripped) && $stripped !== '' && preg_match('/^[A-Za-z0-9+\/=_-]+$/', $stripped)) {
                        MoadianSetting::set('certificate', $stripped);
                    } else {
                        $certError = 'فرمت گواهی قابل قبول نیست — فایل PEM یا متن base64 گواهی را ارسال کنید؛ گواهی ذخیره نشد.';
                    }
                }
            }

            MoadianLog::record('server-info', 'تنظیمات پکیج مودیان‌یار به‌روزرسانی شد.', 'info');

            // خطای کلید/گواهی جداگانه گزارش می‌شود — بقیهٔ تنظیمات ذخیره شده است
            if ($keyError !== null || $certError !== null) {
                return redirect()
                    ->route('admin.moadian.settings.edit')
                    ->with('toast-error', 'تنظیمات ذخیره شد، اما '.implode(' ', array_filter([$keyError, $certError])));
            }

            return redirect()
                ->route('admin.moadian.settings.edit')
                ->with('toast-success', 'تنظیمات ذخیره شد.');
        } catch (Throwable $e) {
            MoadianLog::record('server-info', 'خطای ذخیرهٔ تنظیمات مودیان‌یار: '.$e->getMessage(), 'error');

            return redirect()
                ->route('admin.moadian.settings.edit')
                ->with('toast-error', 'ذخیرهٔ تنظیمات ناموفق بود — خطای غیرمنتظره در سرور.');
        }
    }

    /** تست اتصال به سامانه مودیان (fiscal-information) */
    public function testConnection()
    {
        // پیش‌نیازها — پیام دقیق پیش از تماس شبکه
        if (trim((string) MoadianSetting::get('fiscal_memory_id')) === ''
            || trim((string) MoadianSetting::get('private_key')) === ''
            || trim((string) MoadianSetting::get('certificate')) === '') {
            return back()->with('toast-error', 'برای تست اتصال، شناسهٔ حافظهٔ مالیاتی، کلید خصوصی و گواهی امضای دیجیتال باید ثبت شده باشند.');
        }

        try {
            app(MoadianClient::class)->fiscalInformation();

            MoadianLog::record('server-info', 'تست اتصال به سامانه مودیان موفق بود.', 'success');

            return back()->with('toast-success', 'اتصال موفق بود.');
        } catch (Throwable $e) {
            $message = mb_substr($e->getMessage(), 0, 200);

            MoadianLog::record('server-info', 'تست اتصال به سامانه مودیان ناموفق بود: '.$message, 'error');

            return back()->with('toast-error', 'تست اتصال ناموفق بود: '.$message);
        }
    }

    /* ==================== درونی ==================== */

    /** پیام‌های فارسی اعتبارسنجی */
    protected static function validationMessages(): array
    {
        return [
            'required'       => 'فیلد :attribute الزامی است.',
            'string'         => 'فیلد :attribute باید متنی باشد.',
            'integer'        => 'فیلد :attribute باید عدد صحیح باشد.',
            'numeric'        => 'فیلد :attribute باید عدد باشد.',
            'in'             => 'مقدار انتخابی برای :attribute معتبر نیست.',
            'max'            => ':attribute نباید بیشتر از حد مجاز (:max) باشد.',
            'min'            => ':attribute باید حداقل :min باشد.',
            'regex'          => 'قالب :attribute معتبر نیست.',
            'digits_between' => ':attribute باید عددی بین :min و :max رقم باشد.',
        ];
    }

    /** نام‌های فارسی فیلدها */
    protected static function validationAttributes(): array
    {
        return [
            'environment'               => 'محیط اتصال',
            'live_base_url'             => 'آدرس پایهٔ نسخهٔ اصلی',
            'sandbox_base_url'          => 'آدرس پایهٔ نسخهٔ آزمایشی',
            'fiscal_memory_id'          => 'شناسهٔ حافظهٔ مالیاتی',
            'seller_tins'               => 'کد اقتصادی فروشنده',
            'inty_default'              => 'نوع پیش‌فرض صورتحساب',
            'inp_default'               => 'الگوی پیش‌فرض صورتحساب',
            'payment_method_default'    => 'روش پرداخت پیش‌فرض',
            'settlement_method_default' => 'روش تسویهٔ پیش‌فرض',
            'measurement_unit_default'  => 'واحد اندازه‌گیری پیش‌فرض',
            'fallback_goods_id'         => 'شناسهٔ کالای جایگزین',
            'shipping_goods_id'         => 'شناسهٔ کالای حمل‌ونقل',
            'vat_default'               => 'نرخ مالیات پیش‌فرض',
            'vat_mode'                  => 'حالت قیمت‌گذاری',
            'currency_unit'             => 'واحد پول',
            'send_deadline_days'        => 'مهلت ارسال (روز)',
            'poll_interval_minutes'     => 'فاصلهٔ استعلام خودکار (دقیقه)',
            'poll_batch_size'           => 'سقف استعلام در هر اجرا',
            'poll_after_minutes'        => 'شروع استعلام پس از (دقیقه)',
            'max_send_attempts'         => 'سقف تلاش ارسال',
            'batch_send_size'           => 'سقف ارسال دسته‌جمعی',
            'private_key'               => 'کلید خصوصی',
            'certificate'               => 'گواهی امضای دیجیتال',
        ];
    }
}
