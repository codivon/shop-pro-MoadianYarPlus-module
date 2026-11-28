<?php

namespace Modules\MoadianYarPlus\Services\Crypto;

use DateTimeInterface;

/**
 * تولید شناسه منحصربه‌فرد مالیاتی (taxid) و سریال داخلی صورتحساب.
 *
 * الگوریتم رسمی (RC_DCPS.SN V1.3 + تطبیق با SDKهای رسمی C#/Java):
 *
 *   taxid (رشتهٔ الفبایی-عددی بزرگ‌حرف) =
 *       clientId                        — شناسه یکتای حافظه مالیاتی (۶ کاراکتر)
 *     + hex(روزهای سپری‌شده از epoch, 5 رقم)  — بخش تاریخ (همان روز UTC با indatim)
 *     + hex(شماره داخلی صورتحساب, 10 رقم)     — بخش سریال داخلی
 *     + رقم کنترل Verhoeff
 *
 *   فرم عددی (برای محاسبهٔ رقم کنترل) =
 *       clientId→عددی (هر حرف = کد ASCII)
 *     + pad(روزها, 6)
 *     + pad(شماره داخلی, 12)
 *
 * ⚠️ taxid پس از تولید هرگز بازتولید نمی‌شود (سامانه taxid تکراری را با
 * خطای 0300101 رد می‌کند) — شماره داخلی = id رکورد صورتحساب در دیتابیس.
 */
class TaxIdService
{
    /** کد عددی هر حرف الفبای انگلیسی (کد ASCII) — بخش clientId ممکن است حرف داشته باشد */
    private const CHARACTER_TO_NUMBER = [
        'A' => 65, 'B' => 66, 'C' => 67, 'D' => 68, 'E' => 69, 'F' => 70,
        'G' => 71, 'H' => 72, 'I' => 73, 'J' => 74, 'K' => 75, 'L' => 76,
        'M' => 77, 'N' => 78, 'O' => 79, 'P' => 80, 'Q' => 81, 'R' => 82,
        'S' => 83, 'T' => 84, 'U' => 85, 'V' => 86, 'W' => 87, 'X' => 88,
        'Y' => 89, 'Z' => 90,
    ];

    /** تولید taxid کامل — $date باید همان روز UTCِ indatim باشد */
    public static function generate(DateTimeInterface $date, int $internalInvoiceId, string $clientId): string
    {
        $clientId = strtoupper(trim($clientId));

        if ($clientId === '' || strlen($clientId) < 2 || strlen($clientId) > 6) {
            throw new \InvalidArgumentException('شناسه یکتای حافظه مالیاتی (clientId) نامعتبر است.');
        }

        if ($internalInvoiceId < 1) {
            throw new \InvalidArgumentException('شماره داخلی صورتحساب باید مثبت باشد.');
        }

        $days = (int) floor(((int) $date->format('U')) / 86400);
        $hexDays = str_pad(dechex($days), 5, '0', STR_PAD_LEFT);
        $hexInternal = str_pad(dechex($internalInvoiceId), 10, '0', STR_PAD_LEFT);

        $decimalBody = self::clientIdToNumber($clientId)
            . str_pad((string) $days, 6, '0', STR_PAD_LEFT)
            . str_pad((string) $internalInvoiceId, 12, '0', STR_PAD_LEFT);

        $checksum = VerhoeffService::checkSum($decimalBody);

        return strtoupper($clientId . $hexDays . $hexInternal . $checksum);
    }

    /** سریال داخلی صورتحساب (inno) — hex شمارهٔ داخلی، حداکثر ۱۰ نویسه */
    public static function invoiceNumber(int $internalInvoiceId): string
    {
        return str_pad(dechex(max(1, $internalInvoiceId)), 10, '0', STR_PAD_LEFT);
    }

    /**
     * صحت‌سنجی یک taxid کامل — بازسازی فرم عددی و تطبیق رقم کنترل Verhoeff.
     *
     * ⚠️ taxid رشتهٔ «الفبایی-عددی» است (بخش hex تاریخ/سریال حروف دارد)؛
     * رقم کنترل Verhoeff روی فرم «عددی» (تبدیل clientId به ASCII + روزها ۶ رقم
     * + سریال ۱۲ رقم) محاسبه می‌شود، نه روی خود رشتهٔ hex — پس در PHP 8
     * هرگز مستقیماً روی taxid اعمال نشود (TypeError/نتیجهٔ نادرست).
     *
     * ساختار: clientId (طول متغیر) + hex روزها (۵) + hex سریال (۱۰) + رقم کنترل (۱)
     *   ⇒ طول کل = طول clientId + ۱۶
     *
     * @param  string  $taxid  شناسه کامل تولیدشده
     * @param  string|null  $clientId  اگر داده شود باید با بخش ابتدایی taxid برابر باشد
     */
    public static function verify(string $taxid, ?string $clientId = null): bool
    {
        $taxid = strtoupper(trim($taxid));

        // حداقل طول: clientId(۲) + hex(۱۵) + رقم کنترل(۱) = ۱۸
        if ($taxid === '' || strlen($taxid) < 18) {
            return false;
        }

        $clientIdLen = strlen($taxid) - 16;

        if ($clientIdLen < 2 || $clientIdLen > 6) {
            return false;
        }

        $taxClientId = substr($taxid, 0, $clientIdLen);
        $hexPart = substr($taxid, $clientIdLen, 15);
        $checkDigit = $taxid[$clientIdLen + 15];

        // بخش hex فقط 0-9A-F — در غیر این صورت ساختار مخدوش است
        if (! preg_match('/^[0-9A-F]{15}$/', $hexPart)) {
            return false;
        }

        if ($clientId !== null) {
            $expected = strtoupper(trim($clientId));

            if ($taxClientId !== $expected) {
                return false;
            }
        }

        $days = (int) hexdec(substr($hexPart, 0, 5));
        $serial = (int) hexdec(substr($hexPart, 5, 10));

        try {
            $decimalBody = self::clientIdToNumber($taxClientId)
                . str_pad((string) $days, 6, '0', STR_PAD_LEFT)
                . str_pad((string) $serial, 12, '0', STR_PAD_LEFT);
        } catch (\InvalidArgumentException) {
            return false; // clientId حاوی نویسهٔ غیرمجاز
        }

        return (string) VerhoeffService::checkSum($decimalBody) === $checkDigit;
    }

    /** تبدیل clientId به فرم عددی برای محاسبهٔ رقم کنترل */
    private static function clientIdToNumber(string $clientId): string
    {
        $result = '';

        foreach (str_split($clientId) as $char) {
            if (is_numeric($char)) {
                $result .= $char;
            } elseif (isset(self::CHARACTER_TO_NUMBER[$char])) {
                $result .= self::CHARACTER_TO_NUMBER[$char];
            } else {
                throw new \InvalidArgumentException('شناسه حافظه مالیاتی فقط باید حروف انگلیسی و ارقام باشد.');
            }
        }

        return $result;
    }
}
