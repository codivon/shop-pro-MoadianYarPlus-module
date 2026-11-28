<?php

namespace Modules\MoadianYarPlus\Services;

/**
 * اعتبارسنجی صورتحساب الکترونیکی با قواعد رسمی دستورالعمل (RC_IITP.IS §7).
 *
 * هدف: هیچ صورتحسابی که سامانهٔ مودیان رد می‌کند، به شبکه نرود. قواعد:
 *
 *   اجباری‌های T·P1 (جدول ۱ دستورالعمل): taxid، indatim، inty، inp، ins،
 *     tins، tprdis، tadis، tvam، todam، tbill — body: sstid، am، fee،
 *     prdis، adis، vra، vam، tsstam.
 *   R4  prdis = trunc(am × fee)
 *   R6  adis = prdis − dis (0 ≤ dis ≤ prdis)
 *   R7  vam = trunc(adis × vra / 100)
 *   R9  tsstam = adis + vam
 *   R10 tprdis/tadis/tvam/tbill = Σ ستون‌ها؛ tbill = tadis + tvam + todam
 *   §7-9 خریدار نوع اول: حقوقی → tinb؛ حقیقی → tinb یا (bid + bpc)
 *   §7-8 موضوع ۲/۳/۴ → irtaxid الزامی
 *   §7-2 indatim آینده نباشد و مهلت ۷ روزهٔ ارسال
 *   T2·P1: setm/cap/insp خارج از الگو — ارسال‌شان هشدار ۱۴xxx سامانه می‌دهد
 */
class InvoiceValidator
{
    /**
     * اعتبارسنجی کامل payload آمادهٔ ارسال.
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $body
     * @param  array<int, array<string, mixed>>  $payments
     * @return array{valid: bool, errors: array<int, string>, warnings: array<int, string>}
     */
    public function validate(array $header, array $body, array $payments, bool $checkDeadline = true): array
    {
        $errors = [];
        $warnings = [];

        $inty = (int) ($header['inty'] ?? 0);
        $ins = (string) ($header['ins'] ?? '1');

        /* ---------- سرصورتحساب ---------- */

        // اجباری‌های همهٔ موضوع‌ها
        foreach (['taxid', 'indatim', 'ins', 'tins'] as $field) {
            if (! isset($header[$field]) || $header[$field] === '' || $header[$field] === null) {
                $errors[] = 'فیلد اجباری سرصورتحساب «'.$field.'» خالی است.';
            }
        }

        // نوع/الگو — فقط صورتحساب اصلی (ins=1)؛ در صورتحساب‌های مرجع «خارج از الگو»
        if ($ins === '1') {
            foreach (['inty', 'inp'] as $field) {
                if (! isset($header[$field]) || $header[$field] === '' || $header[$field] === null) {
                    $errors[] = 'فیلد اجباری سرصورتحساب «'.$field.'» خالی است.';
                }
            }
        }

        // مبالغ — برای اصلی، اصلاحیه و برگشت اجباری؛ فقط ابطالی مبالغ ندارد
        if (in_array($ins, ['1', '2', '4'], true)) {
            foreach (['tprdis', 'tadis', 'tvam', 'todam', 'tbill'] as $field) {
                if (! isset($header[$field]) || $header[$field] === '' || $header[$field] === null) {
                    $errors[] = 'فیلد اجباری سرصورتحساب «'.$field.'» خالی است.';
                }
            }
        }

        if ($ins !== '1' && ! in_array($ins, ['2', '3', '4'], true)) {
            $errors[] = 'موضوع صورتحساب (ins) فقط ۱ تا ۴ است.';
        }

        // شناسهٔ منحصربه‌فرد مالیاتی — ساختار و رقم کنترل Verhoeff روی «فرم عددی»
        // (تأیید با بازسازی clientId/hex روزها/hex سریال — صحت‌سنجی مستقیم رشتهٔ
        // الفبایی-عددی با Verhoeff نادرست است)
        $taxid = (string) ($header['taxid'] ?? '');

        if ($taxid !== '') {
            $clientIdSetting = trim((string) \Modules\MoadianYarPlus\Models\MoadianSetting::get('fiscal_memory_id'));

            if (! \Modules\MoadianYarPlus\Services\Crypto\TaxIdService::verify($taxid, $clientIdSetting !== '' ? $clientIdSetting : null)) {
                $errors[] = 'شناسهٔ منحصربه‌فرد مالیاتی (taxid) نامعتبر است — ساختار یا رقم کنترل Verhoeff نادرست است.';
            }
        }

        // تاریخ صدور — اجباری، آینده نبودن، مهلت ارسال ۷ روزه
        $indatim = (int) ($header['indatim'] ?? 0);

        if ($indatim <= 0) {
            $errors[] = 'تاریخ صدور (indatim) الزامی است.';
        } else {
            $issuedAt = $indatim / 1000;

            if ($issuedAt > time() + 60) {
                $errors[] = 'تاریخ صدور صورتحساب نمی‌تواند در آینده باشد.';
            } elseif ($checkDeadline) {
                $deadlineDays = max(1, (int) \Modules\MoadianYarPlus\Models\MoadianSetting::get('send_deadline_days', '7'));
                if (time() - $issuedAt > $deadlineDays * 86400) {
                    $errors[] = 'مهلت '.$deadlineDays.' روزهٔ ارسال صورتحساب (دستورالعمل §7-2) گذشته است.';
                }
            }
        }

        // قواعد خریدار — فقط صورتحساب اصلی نوع اول (S1 §7-9)؛ در صورتحساب‌های
        // مرجع (اصلاحی/ابطالی/برگشت) فیلدهای خریدار «خارج از الگو» و null است (§7-8)
        if ($ins === '1' && $inty === 1) {
            $tob = $header['tob'] ?? null;
            $tinb = trim((string) ($header['tinb'] ?? ''));
            $bid = trim((string) ($header['bid'] ?? ''));
            $bpc = trim((string) ($header['bpc'] ?? ''));

            if ($tob === null || $tob === '') {
                $errors[] = 'نوع شخص خریدار (tob) برای صورتحساب نوع اول اجباری است.';
            } elseif ((int) $tob === 2 && $tinb === '') {
                $errors[] = 'خریدار حقوقی — شمارهٔ اقتصادی خریدار (tinb) الزامی است.';
            } elseif (in_array((int) $tob, [1, 4], true) && $tinb === '' && ($bid === '' || $bpc === '')) {
                $errors[] = 'خریدار حقیقی بدون شمارهٔ اقتصادی — کد ملی (bid) و کد پستی (bpc) هر دو الزامی‌اند.';
            }
        }

        // موضوع غیر اصلی به صورتحساب مرجع نیاز دارد
        if (in_array($ins, ['2', '3', '4'], true) && trim((string) ($header['irtaxid'] ?? '')) === '') {
            $errors[] = 'موضوع اصلاحی/ابطالی/برگشت به شناسهٔ مالیاتی صورتحساب مرجع (irtaxid) نیاز دارد.';
        }

        // روش تسویهٔ ترکیبی (setm=۳) نیازمند cap/insp/vop است — در این نسخه
        // پشتیبانی نمی‌شود (خطاهای سامانه 00029/00030)؛ نقدی(۱)/نسیه(۲) فقط.
        if ((int) ($header['setm'] ?? 0) === 3) {
            $errors[] = 'روش تسویهٔ ترکیبی (setm=۳) در این نسخه پشتیبانی نمی‌شود — از نقدی (۱) یا نسیه (۲) استفاده کنید.';
        }

        // نوع دوم: setm خارج از الگو (جدول ۱ — T2·P1)
        if ($inty === 2 && isset($header['setm'])) {
            $warnings[] = 'فیلد setm برای صورتحساب نوع دوم خارج از الگو است و ارسال نمی‌شود.';
        }

        /* ---------- ردیف‌ها ---------- */

        // صورتحساب ابطالی (ins=3) طبق دستورالعمل header-only پذیرفته می‌شود
        // (بدون body) — فقط سایر موضوع‌ها ردیف الزامی دارند.
        $isCancellation = $ins === '3';

        if ($body === [] && ! $isCancellation) {
            $errors[] = 'صورتحساب بدون ردیف ارسال نمی‌شود.';
        }

        $sumPrdis = 0;
        $sumDis = 0;
        $sumAdis = 0;
        $sumVam = 0;
        $sumTsstam = 0;

        foreach (array_values($body) as $i => $line) {
            $n = 'ردیف '.($i + 1);

            $sstid = trim((string) ($line['sstid'] ?? ''));
            if ($sstid === '') {
                $errors[] = $n.': شناسهٔ کالا/خدمت (sstid) خالی است.';
            } elseif (! preg_match('/^[0-9]{13}$/', $sstid)) {
                $warnings[] = $n.': شناسهٔ کالا («'.$sstid.'») ۱۳ رقمی نیست — سامانه ممکن است آن را نپذیرد.';
            }

            $am = (float) ($line['am'] ?? 0);
            if ($am <= 0) {
                $errors[] = $n.': مقدار (am) باید بزرگ‌تر از صفر باشد.';
            }

            $fee = (float) ($line['fee'] ?? 0);
            if ($fee < 0) {
                $errors[] = $n.': مبلغ واحد (fee) منفی است.';
            }

            $prdis = (int) ($line['prdis'] ?? 0);
            $dis = (int) ($line['dis'] ?? 0);
            $adis = (int) ($line['adis'] ?? 0);
            $vra = (float) ($line['vra'] ?? 0);
            $vam = (int) ($line['vam'] ?? 0);
            $tsstam = (int) ($line['tsstam'] ?? 0);

            if ($dis < 0 || $dis > $prdis) {
                $errors[] = $n.': تخفیف (dis) باید بین صفر و بهای ناخالص باشد.';
            }

            if ($prdis !== (int) floor($am * $fee + 1e-6)) {
                $errors[] = $n.': بهای ناخالص (prdis) با مقدار×بهای واحد نمی‌خواند (R4).';
            }

            if ($adis !== $prdis - $dis) {
                $errors[] = $n.': بهای پس از تخفیف (adis) با prdis−dis نمی‌خواند (R6).';
            }

            if ($vra < 0 || $vra > 100) {
                $errors[] = $n.': نرخ مالیات (vra) خارج از بازهٔ ۰ تا ۱۰۰ است.';
            }

            if ($vam !== (int) floor($adis * $vra / 100 + 1e-6)) {
                $errors[] = $n.': مبلغ مالیات (vam) با قاعدهٔ trunc(adis×vra/100) نمی‌خواند (R7).';
            }

            if ($tsstam !== $adis + $vam) {
                $errors[] = $n.': مبلغ نهایی ردیف (tsstam) با adis+vam نمی‌خواند (R9).';
            }

            $sumPrdis += $prdis;
            $sumDis += $dis;
            $sumAdis += $adis;
            $sumVam += $vam;
            $sumTsstam += $tsstam;
        }

        /* ---------- جمع سرصورتحساب (R10/R11) ---------- */

        if ($body !== []) {
            if ((int) ($header['tprdis'] ?? -1) !== $sumPrdis) {
                $errors[] = 'مجموع بهای ناخالص (tprdis) با جمع ردیف‌ها نمی‌خواند.';
            }
            if ((int) ($header['tdis'] ?? -1) !== $sumDis) {
                $errors[] = 'مجموع تخفیف (tdis) با جمع ردیف‌ها نمی‌خواند.';
            }
            if ((int) ($header['tadis'] ?? -1) !== $sumAdis) {
                $errors[] = 'مجموع پس از تخفیف (tadis) با جمع ردیف‌ها نمی‌خواند.';
            }
            if ((int) ($header['tvam'] ?? -1) !== $sumVam) {
                $errors[] = 'مجموع مالیات ارزش افزوده (tvam) با جمع ردیف‌ها نمی‌خواند.';
            }
            if ((int) ($header['tbill'] ?? -1) !== $sumTsstam) {
                $errors[] = 'مجموع صورتحساب (tbill) با جمع ردیف‌ها نمی‌خواند (R11).';
            }
        }

        /* ---------- پرداخت‌ها ---------- */

        foreach (array_values($payments) as $i => $payment) {
            $pmt = (int) ($payment['pmt'] ?? 0);
            if ($pmt < 1 || $pmt > 8) {
                $errors[] = 'پرداخت '.($i + 1).': روش پرداخت (pmt) باید بین ۱ تا ۸ باشد.';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }
}
