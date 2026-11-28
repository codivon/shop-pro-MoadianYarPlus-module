<?php

namespace Modules\MoadianYarPlus\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * JalaliDate — تبدیل تاریخ میلادی به شمسی (جلالی) بدون وابستگی خارجی
 * =============================================================================
 *  v1.0.0 — اقتباس از پکیج حسابداری (پایهٔ گزارش‌های شمسی مالیاتی) (بنر دورهٔ مهلت/پیام انقضا/صفحهٔ «پکیج غیرفعال»)
 *  تاریخ شمسی با ارقام فارسی نشان می‌دهند (درخواست کاربر).
 *
 *  مسیر اصلی: IntlDateFormatter با تقویم persian (دقیقِ نجی)؛ اگر intl روی
 *  هاست فعال نبود، الگوریتم حسابی ۳۳ سالهٔ جاسازی‌شده فالبک می‌شود.
 * =============================================================================
 */
class JalaliDate
{
    /** «۱۴۰۵/۰۸/۲۵ ساعت ۱۹:۵۹» — برای پیام‌های کاربر (مهلت/انقضا).
     *  ورودی: Carbon|string|null — null/خالی/خراب ⇒ '' یا رشتهٔ ورودی. */
    public static function format($when): string
    {
        try {
            if ($when === null || $when === '') {
                return '';
            }

            $dt = $when instanceof DateTimeInterface ? Carbon::instance($when) : Carbon::parse((string) $when);

            [$jy, $jm, $jd] = self::fromCarbon($dt);

            return self::fa(sprintf('%04d/%02d/%02d ساعت %02d:%02d', $jy, $jm, $jd, (int) $dt->format('H'), (int) $dt->format('i')));
        } catch (Throwable) {
            return is_string($when) ? $when : '';
        }
    }

    /** «1405/08/25 - 19:59:02» */
    public static function dateTime(CarbonInterface $dt, bool $persianDigits = false): string
    {
        [$jy, $jm, $jd] = self::fromCarbon($dt);

        $out = sprintf('%04d/%02d/%02d - %s', $jy, $jm, $jd, $dt->format('H:i:s'));

        return $persianDigits ? self::fa($out) : $out;
    }

    /** «1405/08/25» */
    public static function date(CarbonInterface $dt, bool $persianDigits = false): string
    {
        [$jy, $jm, $jd] = self::fromCarbon($dt);

        $out = sprintf('%04d/%02d/%02d', $jy, $jm, $jd);

        return $persianDigits ? self::fa($out) : $out;
    }

    /**
     * تبدیل میلادی به [سال، ماه، روز] جلالی (الگوریتم حسابی — جفت دقیق toGregorian)
     *
     * ⚠️ نسخهٔ قبلی این تابع با پایهٔ ۹۷۹ روز-شمارش می‌کرد و در فالبک بدون intl
     * سال را ~۱۵۹۹ سال جلو می‌انداخت (۲۰۲۴ م. → ۳۰۰۱ ش!) — در بازبینی فاز ۲ یافت
     * و با الگوریتم استاندارد خانوادهٔ ۳۳ ساله (jdf) که معکوس دقیق toGregorian است
     * جایگزین شد. درستی با وکتورهای شناخته‌شده + round-trip دوسویه تست شده است.
     */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        $cumulative = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

        // شیفت مبنا — فرم استاندارد jdf (معکوس دقیق شیفت درون toGregorian)
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }

        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;

        $days = 365 * $gy
            + intdiv($gy2 + 3, 4)
            - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400)
            - 80
            + $gd
            + $cumulative[$gm - 1];

        $jy += 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }

        return [$jy, $jm, $jd];
    }

    /** از Carbon — [jy, jm, jd] — نسخهٔ عمومی (گزارش‌ها/فیلترها) */
    public static function jalaliFrom($when): array
    {
        $dt = $when instanceof DateTimeInterface ? Carbon::instance($when) : Carbon::parse((string) $when);

        return self::fromCarbon($dt);
    }

    /** از Carbon — اول IntlDateFormatter (تقویم persian)؛ فالبک حسابی */
    private static function fromCarbon(CarbonInterface $dt): array
    {
        try {
            if (class_exists('\IntlDateFormatter')) {
                $fmt = new \IntlDateFormatter(
                    'en_US@calendar=persian',
                    \IntlDateFormatter::NONE,
                    \IntlDateFormatter::NONE,
                    $dt->getTimezone()->getName(),
                    \IntlDateFormatter::TRADITIONAL,
                    'yyyy-MM-dd'
                );

                $parsed = $fmt->format($dt->getTimestamp());

                if ($parsed !== false && preg_match('/^(-?\d+)-(\d{1,2})-(\d{1,2})$/', $parsed, $m)) {
                    return [(int) $m[1], (int) $m[2], (int) $m[3]];
                }
            }
        } catch (Throwable) {
            // intl نبود/خطا داد ⇒ الگوریتم حسابی
        }

        return self::toJalali((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
    }

    /** ارقام لاتین → فارسی */
    public static function fa(string|float|int|null $value): string
    {
        return strtr((string) $value, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
    }

    /** ارقام فارسی/عربی → لاتین — برای پارس ورودی کاربر */
    public static function latin(string|int|null $value): string
    {
        return strtr((string) $value, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    /* ==================== شمسی → میلادی ==================== */

    /**
     * تبدیل جلالی به میلادی [gy, gm, gd] — وارونهٔ دقیق الگوریتم حسابی toJalali
     * (خانوادهٔ ۳۳ ساله؛ دقیقاً معکوس همان تبدیلی که نمایش‌ها از آن استفاده می‌کنند)
     */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        $jy += 1595;
        $days = -355668
            + (365 * $jy)
            + (intdiv($jy, 33) * 8)
            + intdiv((($jy % 33) + 3), 4)
            + $jd
            + (($jm < 7) ? (($jm - 1) * 31) : ((($jm - 7) * 30) + 186));

        $gy = 400 * intdiv($days, 146097);
        $days %= 146097;

        if ($days > 36524) {
            $days--;
            $gy += 100 * intdiv($days, 36524);
            $days %= 36524;

            if ($days >= 365) {
                $days++;
            }
        }

        $gy += 4 * intdiv($days, 1461);
        $days %= 1461;

        if ($days > 365) {
            $gy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }

        $gd = $days + 1;
        $gMonthDays = [31, 0, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        $gm = 0;

        foreach ($gMonthDays as $index => $daysInMonth) {
            if ($index === 1) {
                $daysInMonth = (($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0)) ? 29 : 28;
            }

            if ($gd <= $daysInMonth) {
                $gm = $index + 1;
                break;
            }

            $gd -= $daysInMonth;
        }

        return [$gy, $gm, $gd];
    }

    /**
     * پارس تاریخ شمسی از متن کاربر — پذیرش ارقام فارسی/لاتین و جداساز / یا -
     * طول ماه اعتبارسنجی می‌شود (روز ۳۱ در ماه‌های ۳۰ روزه پذیرفته نمی‌شود،
     * اسفند هم بسته به کبیسگی ۲۹/۳۰ چک می‌شود).
     *
     * @return array{0: int, 1: int, 2: int}|null  [jy, jm, jd] یا null نامعتبر
     */
    public static function parseJalali(?string $input): ?array
    {
        $norm = self::latin(trim((string) $input));

        if (! preg_match('/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/', $norm, $m)) {
            return null;
        }

        $jy = (int) $m[1];
        $jm = (int) $m[2];
        $jd = (int) $m[3];

        if ($jy < 1300 || $jy > 1500 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31) {
            return null;
        }

        // طول واقعی ماه — round-trip حسابی: اگر بازگشت متفاوت بود، روز مذخور نیست
        [$rgy, $rgm, $rgd] = self::toGregorian($jy, $jm, $jd);

        if (self::toJalali($rgy, $rgm, $rgd) !== [$jy, $jm, $jd]) {
            return null;
        }

        return [$jy, $jm, $jd];
    }

    /** نام فارسی ماه شمسی (۱ = فروردین … ۱۲ = اسفند) */
    public static function monthName(int $jm): string
    {
        $names = [1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'];

        return $names[$jm] ?? '';
    }

    /**
     * روز میلادیِ متناظر با یک تاریخ شمسی — سازگار تضمینی با مسیر نمایش (fromCarbon).
     * کاندیدای حسابی با fromCarbon راستی‌آزمایی و در صورت اختلاف ±۳ روز پیموده می‌شود.
     */
    private static function resolveJalaliDay(int $jy, int $jm, int $jd, string $tz): ?Carbon
    {
        try {
            [$gy, $gm, $gd] = self::toGregorian($jy, $jm, $jd);
            $candidate = Carbon::createMidnightDate($gy, $gm, $gd, new \DateTimeZone($tz));

            for ($offset = 0; $offset <= 3; $offset++) {
                foreach (($offset === 0 ? [0] : [$offset, -$offset]) as $shift) {
                    $probe = $candidate->copy()->addDays($shift);

                    if (self::fromCarbon($probe) === [$jy, $jm, $jd]) {
                        return $probe;
                    }
                }
            }

            // مسیر نمایش با حسابی نمی‌خواند (فقط وقتی intl و حسابی اختلاف دارند) —
            // کاندیدای حسابی بهترین تلاش است
            return $candidate;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * بازهٔ میلادی یک ماه شمسی — سازگار تضمینی با نمایش‌ها.
     *
     * @param  int  $jy  سال شمسی (مثل ۱۴۰۴)
     * @param  int  $jm  ماه شمسی ۱..۱۲
     * @param  string  $tz  منطقهٔ زمانی مبنا (پیش‌فرض تهران)
     * @return array{start: Carbon, end: Carbon, length: int}|null
     */
    public static function jalaliMonthBounds(int $jy, int $jm, string $tz = 'Asia/Tehran'): ?array
    {
        if ($jm < 1 || $jm > 12) {
            return null;
        }

        $start = self::resolveJalaliDay($jy, $jm, 1, $tz);

        if ($start === null) {
            return null;
        }

        // طول ماه با پیمایش روزبه‌روز — حداکثر ۳۱ روز
        $length = 1;

        for ($day = 2; $day <= 32; $day++) {
            $probe = $start->copy()->addDays($day - 1);
            [$py, $pm] = self::fromCarbon($probe);

            if ($py === $jy && $pm === $jm) {
                $length = $day;
            } else {
                break;
            }
        }

        return [
            'start'  => $start,
            'end'    => $start->copy()->addDays($length - 1)->endOfDay(),
            'length' => $length,
        ];
    }

    /**
     * بازهٔ میلادی از یک تاریخ شمسی تا دیگری — برای فیلترهای بازه‌ای پنل.
     * هر دو سر بازه با همان راستی‌آزمایی jalaliMonthBounds می‌سازند تا با
     * نمایش‌ها (intl یا حسابی) یک‌روزه خطا نخورند.
     *
     * @return array{start: Carbon, end: Carbon}|null
     */
    public static function jalaliRangeBounds(int $jy1, int $jm1, int $jd1, int $jy2, int $jm2, int $jd2, string $tz = 'Asia/Tehran'): ?array
    {
        $start = self::resolveJalaliDay($jy1, $jm1, $jd1, $tz);
        $end = self::resolveJalaliDay($jy2, $jm2, $jd2, $tz);

        if ($start === null || $end === null) {
            return null;
        }

        $end = $end->copy()->endOfDay();

        return $end->greaterThanOrEqualTo($start)
            ? ['start' => $start, 'end' => $end]
            : null;
    }
}
