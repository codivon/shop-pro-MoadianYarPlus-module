<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>صورتحساب الکترونیکی مالیات بر ارزش افزوده — #{{ $invoice->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Tahoma, Vazirmatn, 'Segoe UI', sans-serif;
            background: #f1f5f9;
            color: #111827;
            margin: 0;
            padding: 24px 12px;
            font-size: 13px;
            line-height: 1.9;
        }
        .sheet {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 28px 32px;
        }
        .doc-head { text-align: center; border-bottom: 2px solid #047857; padding-bottom: 14px; margin-bottom: 18px; }
        .doc-head h1 { font-size: 18px; margin: 0 0 4px; color: #047857; }
        .doc-head p { margin: 0; font-size: 12px; color: #6b7280; }
        .badges { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 10px; flex-wrap: wrap; }
        .badge { display: inline-block; border-radius: 999px; padding: 2px 12px; font-size: 11px; font-weight: 700; border: 1px solid transparent; }
        .badge--ok { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .badge--danger { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
        .badge--warn { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .badge--muted { background: #f3f4f6; color: #4b5563; border-color: #e5e7eb; }
        .badge--info { background: #f0fdfa; color: #0f766e; border-color: #99f6e4; }
        .section-title { font-size: 13.5px; font-weight: 800; margin: 20px 0 10px; color: #065f46; border-inline-start: 3px solid #047857; padding-inline-start: 10px; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 24px; }
        .kv { display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #fafafa; border: 1px solid #e5e7eb; border-radius: 8px; padding: 7px 12px; font-size: 12.5px; }
        .kv > span:first-child { color: #374151; }
        .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; direction: ltr; unicode-bidi: embed; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #e5e7eb; padding: 7px 8px; text-align: center; font-size: 12px; }
        thead th { background: #ecfdf5; color: #065f46; font-weight: 800; white-space: nowrap; }
        tbody tr:nth-child(even) { background: #fafafa; }
        td.r, .r { text-align: left; direction: ltr; }
        td.desc { text-align: right; min-width: 140px; }
        .totals { margin-top: 16px; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; }
        .totals .row { display: flex; align-items: center; justify-content: space-between; padding: 8px 14px; font-size: 13px; border-top: 1px solid #e5e7eb; }
        .totals .row:first-child { border-top: 0; }
        .totals .row.grand { background: #ecfdf5; font-weight: 800; font-size: 14.5px; color: #065f46; }
        .note { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 8px; padding: 8px 12px; font-size: 12px; margin-top: 10px; }
        .doc-foot { margin-top: 24px; border-top: 1px dashed #d1d5db; padding-top: 12px; text-align: center; font-size: 11.5px; color: #6b7280; }
        .toolbar { max-width: 800px; margin: 0 auto 14px; display: flex; gap: 8px; }
        .toolbar button { font-family: inherit; font-size: 13px; font-weight: 700; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #111827; padding: 8px 18px; cursor: pointer; }
        .toolbar button.primary { background: #047857; border-color: #047857; color: #fff; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .sheet { border: 0; border-radius: 0; box-shadow: none; padding: 10px; max-width: none; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>

@php
    use Modules\MoadianYarPlus\Support\JalaliDate;
    use Modules\MoadianYarPlus\Models\MoadianInvoice;
    use Modules\MoadianYarPlus\Models\MoadianSetting;

    // فروشنده — از تنظیمات پکیج
    $mySellerTins = (string) MoadianSetting::get('seller_tins', '');

    // پرداخت‌های ثبت‌شده در متادیتا
    $myPayments = (array) ($invoice->meta['payments'] ?? []);

    // برچسب روش پرداخت (pmt)
    $myPmtLabels = [
        '1' => 'نقدی',
        '2' => 'بانکداری الکترونیکی (شبا)',
        '3' => 'کارت بانکی',
        '4' => 'پایانهٔ فروشگاهی',
        '5' => 'درگاه اینترنتی',
        '6' => 'موبایل‌پای',
        '7' => 'کیف پول الکترونیکی',
    ];

    // برچسب نوع خریدار (tob)
    $myTobLabels = ['1' => 'حقیقی', '2' => 'حقوقی', '3' => 'مشارکت', '4' => 'غیرایرانی'];

    // نمایش مقادیر اعشاری (am/fee) با حداکثر ۸ رقم و بدون صفرهای انتهایی — الگوی صفحهٔ جزئیات
    $myQty = function ($v): string {
        if ($v === null) {
            return '—';
        }

        $s = rtrim(rtrim(number_format((float) $v, 8, '.', ''), '0'), '.');

        return $s === '' || $s === '-' ? '0' : $s;
    };

    // تاریخ شمسی از برچسب زمانی میلی‌ثانیه‌ای (pdt)
    $myJalaliFromMs = function ($ms): string {
        if ($ms === null || $ms === '' || ! is_numeric($ms)) {
            return '—';
        }

        try {
            return JalaliDate::dateTime(\Carbon\Carbon::createFromTimestampMs((int) $ms, 'Asia/Tehran'));
        } catch (\Throwable) {
            return '—';
        }
    };
@endphp

{{-- نوار عملیات چاپی — در چاپ حذف می‌شود --}}
<div class="toolbar no-print">
    <button type="button" class="primary" onclick="window.print()">چاپ</button>
    {{-- window.close فقط پنجرهٔ باز‌شده با script را می‌بندد — فالبک به history.back --}}
    <button type="button" onclick="window.close(); if (!window.closed) { window.history.length > 1 ? window.history.back() : window.close(); }">بستن</button>
</div>

<div class="sheet">
    {{-- ═══════════ سربرگ ═══════════ --}}
    <div class="doc-head">
        <h1>صورتحساب الکترونیکی مالیات بر ارزش افزوده</h1>
        <p>سامانه مودیان سازمان امور مالیاتی</p>
        <div class="badges">
            <span class="badge badge--muted">{{ $invoice->statusLabel() }}</span>
            <span class="badge badge--info">{{ MoadianInvoice::INS_LABELS[$invoice->ins] ?? $invoice->ins }}</span>
            @if ($invoice->environment === 'sandbox')
                <span class="badge badge--warn">سندباکس</span>
            @endif
        </div>
    </div>

    {{-- ═══════════ مشخصات کلی ═══════════ --}}
    <div class="info-grid">
        <div class="kv"><span>شمارهٔ داخلی صورتحساب</span><span>#{{ $invoice->id }}</span></div>
        <div class="kv"><span>نوع صورتحساب</span><span>{{ MoadianInvoice::INTY_LABELS[$invoice->inty] ?? $invoice->inty }}</span></div>
        <div class="kv"><span>شناسهٔ منحصربه‌فرد مالیاتی (taxid)</span><span class="mono">{{ $invoice->taxid ?: '—' }}</span></div>
        <div class="kv"><span>شمارهٔ سریال (inno)</span><span class="mono">{{ $invoice->inno ?: '—' }}</span></div>
        <div class="kv"><span>تاریخ صدور</span><span>{{ $invoice->created_at ? JalaliDate::dateTime($invoice->created_at) : '—' }}</span></div>
        <div class="kv"><span>تاریخ ارسال</span><span>{{ $invoice->sent_at ? JalaliDate::dateTime($invoice->sent_at) : '—' }}</span></div>
        <div class="kv"><span>تاریخ تأیید سامانه</span><span>{{ $invoice->accepted_at ? JalaliDate::dateTime($invoice->accepted_at) : '—' }}</span></div>
        <div class="kv"><span>صورتحساب مرجع (irtaxid)</span><span class="mono">{{ $invoice->irtaxid ?: '—' }}</span></div>
    </div>

    {{-- ═══════════ فروشنده ═══════════ --}}
    <div class="section-title">فروشنده</div>
    <div class="info-grid">
        <div class="kv"><span>کد اقتصادی فروشنده (tins)</span><span class="mono">{{ $mySellerTins !== '' ? $mySellerTins : '—' }}</span></div>
    </div>

    {{-- ═══════════ خریدار ═══════════ --}}
    <div class="section-title">خریدار</div>
    @if (filled($invoice->irtaxid))
        <div class="info-grid">
            <div class="kv"><span>مرجع</span><span class="mono">{{ $invoice->irtaxid }}</span></div>
        </div>
    @elseif ($invoice->ins === '1')
        <div class="info-grid">
            <div class="kv"><span>نوع خریدار</span><span>{{ $myTobLabels[$invoice->tob] ?? ($invoice->tob ?: '—') }}</span></div>
            <div class="kv"><span>شمارهٔ اقتصادی خریدار (tinb)</span><span class="mono">{{ $invoice->tinb ?: '—' }}</span></div>
            <div class="kv"><span>کد/شناسهٔ ملی خریدار (bid)</span><span class="mono">{{ $invoice->bid ?: '—' }}</span></div>
            <div class="kv"><span>کد پستی خریدار (bpc)</span><span class="mono">{{ $invoice->bpc ?: '—' }}</span></div>
        </div>
    @elseif ($invoice->ins === '3')
        <div class="note">صورتحساب ابطالی — اثر مالی بر اساس صورتحساب مرجع است.</div>
    @else
        <div class="info-grid">
            <div class="kv"><span>خریدار</span><span>—</span></div>
        </div>
    @endif

    {{-- ═══════════ ردیف‌ها ═══════════ --}}
    <div class="section-title">ردیف‌های صورتحساب</div>
    @if ($invoice->items->isEmpty())
        <div class="note">ردیفی ثبت نشده است.</div>
    @else
        <table>
            <thead>
                <tr>
                    <th>ردیف</th>
                    <th>شناسهٔ کالا</th>
                    <th>شرح</th>
                    <th>تعداد</th>
                    <th>واحد</th>
                    <th>مبلغ واحد</th>
                    <th>مبلغ کل ردیف (prdis)</th>
                    <th>تخفیف</th>
                    <th>پس از تخفیف</th>
                    <th>نرخ ٪</th>
                    <th>مالیات (vam)</th>
                    <th>جمع ردیف (tsstam)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="mono">{{ $item->sstid }}</td>
                        <td class="desc">{{ \Illuminate\Support\Str::limit($item->sstt, 60) ?: '—' }}</td>
                        <td>{{ $myQty($item->am) }}</td>
                        <td>{{ $item->mu ?: '—' }}</td>
                        <td class="r">{{ $myQty($item->fee) }}</td>
                        <td class="r">{{ number_format($item->prdis) }}</td>
                        <td class="r">{{ number_format($item->dis) }}</td>
                        <td class="r">{{ number_format($item->adis) }}</td>
                        <td>{{ $myQty($item->vra) }}٪</td>
                        <td class="r">{{ number_format($item->vam) }}</td>
                        <td class="r">{{ number_format($item->tsstam) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ═══════════ جمع‌بندی ═══════════ --}}
    <div class="section-title">جمع‌بندی مبالغ (ریال)</div>
    <div class="totals">
        <div class="row"><span>جمع قبل از تخفیف (tprdis)</span><span class="r">{{ number_format($invoice->tprdis) }}</span></div>
        <div class="row"><span>جمع تخفیف (tdis)</span><span class="r">{{ number_format($invoice->tdis) }}</span></div>
        <div class="row"><span>جمع پس از تخفیف (tadis)</span><span class="r">{{ number_format($invoice->tadis) }}</span></div>
        <div class="row"><span>مالیات ارزش افزوده (tvam)</span><span class="r">{{ number_format($invoice->tvam) }}</span></div>
        <div class="row"><span>سایر مالیات و عوارض (todam)</span><span class="r">{{ number_format($invoice->todam) }}</span></div>
        <div class="row grand"><span>مبلغ کل صورتحساب (tbill)</span><span class="r">{{ number_format($invoice->tbill) }}</span></div>
    </div>

    {{-- ═══════════ پرداخت‌ها ═══════════ --}}
    @if (count($myPayments) > 0)
        <div class="section-title">پرداخت‌ها</div>
        <table>
            <thead>
                <tr><th>روش پرداخت</th><th>شمارهٔ پیگیری (trn)</th><th>تاریخ پرداخت (pdt)</th></tr>
            </thead>
            <tbody>
                @foreach ($myPayments as $pay)
                    <tr>
                        <td>{{ $myPmtLabels[(string) ($pay['pmt'] ?? '')] ?? ($pay['pmt'] ?? '—') }}</td>
                        <td class="mono">{{ $pay['trn'] ?? '—' }}</td>
                        <td>{{ $myJalaliFromMs($pay['pdt'] ?? null) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- ═══════════ پانوشت ═══════════ --}}
    <div class="doc-foot">
        این صورتحساب به‌صورت الکترونیکی در سامانه مودیان ثبت شده است.<br>
        تاریخ چاپ: {{ JalaliDate::format(now()) }}
    </div>
</div>

</body>
</html>
