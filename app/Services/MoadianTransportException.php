<?php

namespace Modules\MoadianYarPlus\Services;

/**
 * خطای ترنسپورت — شبکه/تایم‌اوت/۵xx سامانه مودیان.
 *
 * ⚠️ معنا: وضعیت صورتحساب «معلوم» است نه قطعی — ممکن است سمت سامانه ثبت
 * شده باشد. تماس‌گیرنده باید status=pending بگذارد و با استعلام نتیجه را
 * بفهمد؛ علامت‌زدن failed و ارسال مجدد کورکورانه خطای 0300101 (taxid تکراری) می‌دهد.
 */
class MoadianTransportException extends \RuntimeException
{
}
