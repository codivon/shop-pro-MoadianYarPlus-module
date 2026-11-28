<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * صورتحساب الکترونیکی سامانه مودیان.
 *
 * چرخهٔ وضعیت:
 *   draft     — ساخته‌شده از سفارش (پیش‌نویس)
 *   validated — پاس داده از اعتبارسنجی قواعد رسمی (آمادهٔ ارسال)
 *   queued    — در صف ارسال کرون (فقط ارسال خودکار)
 *   sending   — گذرا؛ در لحظهٔ POST (خطای شبکه → pending نه failed)
 *   pending   — به سامانه تحویل شده؛ منتظر نتیجهٔ استعلام (uid/reference ثبت)
 *   success   — سامانه SUCCESS داد (قطعیت‌سازی خودکار پس از آن انجام می‌شود)
 *   failed    — سامانه FAILED داد یا رد قطعی؛ قابل تلاش مجدد/اصلاح
 *   cancelled — صورتحساب ابطالی مرتبط با این رکورد ثبت شد
 *
 * امنیت: فیلدهای کلید خصوصی/گواهی در این جدول نیستند (تنها در settings
 * رمزنگاری‌شده)؛ اسنپ‌شات payload در meta بدون هیچ دادهٔ کلیدی است.
 */
class MoadianInvoice extends Model
{
    protected $table = 'moadian_yar_plus_invoices';

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /* مقادیر وضعیت */
    public const STATUS_DRAFT = 'draft';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    /** وضعیت‌های قابل ارسال به سامانه */
    public const SENDABLE = [
        self::STATUS_DRAFT,
        self::STATUS_VALIDATED,
        self::STATUS_QUEUED,
        self::STATUS_FAILED,
    ];

    /** برچسب فارسی وضعیت‌ها — منو/نماها */
    public const STATUS_LABELS = [
        self::STATUS_DRAFT => 'پیش‌نویس',
        self::STATUS_VALIDATED => 'اعتبارسنجی‌شده',
        self::STATUS_QUEUED => 'در صف ارسال',
        self::STATUS_SENDING => 'در حال ارسال',
        self::STATUS_PENDING => 'در انتظار نتیجه',
        self::STATUS_SUCCESS => 'ثبت موفق',
        self::STATUS_FAILED => 'رد شده',
        self::STATUS_CANCELLED => 'ابطال شده',
    ];

    /** نوع صورتحساب — برچسب فارسی */
    public const INTY_LABELS = [
        '1' => 'نوع اول (خریدار کامل)',
        '2' => 'نوع دوم (بدون الزام خریدار)',
        '3' => 'نوع سوم (رسید پایانه)',
    ];

    /** موضوع صورتحساب — برچسب فارسی */
    public const INS_LABELS = [
        '1' => 'اصلی',
        '2' => 'اصلاحی',
        '3' => 'ابطالی',
        '4' => 'برگشت از فروش',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(MoadianInvoiceItem::class, 'moadian_yar_plus_invoice_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MoadianLog::class, 'moadian_yar_plus_invoice_id');
    }

    /** برچسب فارسی وضعیت */
    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** برچسب فارسی موضوع صورتحساب */
    public function insLabel(): string
    {
        return self::INS_LABELS[$this->ins] ?? $this->ins;
    }

    /** برچسب خریدار برای جدول‌ها — «حقوقی: …» / «حقیقی: …» / نوع دوم */
    public function buyerLabel(): string
    {
        if ($this->ins !== '1' || filled($this->irtaxid)) {
            return filled($this->irtaxid) ? 'مرجع: '.mb_substr((string) $this->irtaxid, 0, 12).'…' : '-';
        }

        if (filled($this->tinb)) {
            return 'حقوقی — '.$this->tinb;
        }

        if (filled($this->bid)) {
            return 'حقیقی — '.$this->bid;
        }

        return 'نامشخص';
    }

    /** آیا مهلت قانونی ارسال (۷ روز) هنوز باز است؟ */
    public function isWithinDeadline(): bool
    {
        $deadlineDays = MoadianSetting::sendDeadlineDays();

        return $this->created_at !== null
            && $this->created_at->diffInDays(now()) <= $deadlineDays;
    }

    /** روزهای باقی‌مانده تا مهلت ارسال (null = نامعتبر) */
    public function deadlineDaysLeft(): ?int
    {
        if ($this->created_at === null) {
            return null;
        }

        $left = MoadianSetting::sendDeadlineDays() - (int) $this->created_at->diffInDays(now());

        return max(0, $left);
    }

    /** آیا این صورتحساب قابل ارسال/ارسال مجدد است؟ */
    public function canSend(): bool
    {
        return in_array($this->status, self::SENDABLE, true)
            && $this->isWithinDeadline()
            && $this->ins !== '3';
    }

    /** آیا صورتحساب ابطالی برای این رکورد مجاز است؟ (فقط ثبت‌شدهٔ موفق) */
    public function canCancel(): bool
    {
        return $this->status === self::STATUS_SUCCESS
            && $this->ins === '1'
            && $this->taxid !== null;
    }

    /** آیا برگشت از فروش (ins=4) برای این رکورد مجاز است؟ (اصلی ثبت‌موفق) */
    public function canReturn(): bool
    {
        return $this->canCancel();
    }

    /** آیا اصلاحیه (ins=2) برای این رکورد مجاز است؟ (اصلی ثبت‌موفق) */
    public function canCorrect(): bool
    {
        return $this->canCancel();
    }

    /**
     * سطح هشدار مهلت ارسال — none | warn | danger
     * فقط برای صورتحساب اصلی‌ای معنا دارد که هنوز باید ارسال شود.
     */
    public function deadlineLevel(): string
    {
        if ($this->ins !== '1'
            || ! in_array($this->status, [self::STATUS_DRAFT, self::STATUS_VALIDATED, self::STATUS_QUEUED, self::STATUS_FAILED], true)
            || ! $this->isWithinDeadline()) {
            return 'none';
        }

        $left = $this->deadlineDaysLeft();

        if ($left <= 0) {
            return 'danger';
        }

        return $left <= 2 ? 'warn' : 'ok';
    }

    /** صورتحساب‌های مرجعِ این رکورد (اصلاحیه/ابطالی/برگشتِ ساخته‌شده از آن) */
    public function referencingInvoices()
    {
        return $this->hasMany(self::class, 'irtaxid', 'taxid');
    }
}
