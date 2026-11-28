<?php

namespace Modules\MoadianYarPlus\Services;

use Modules\MoadianYarPlus\Models\MoadianGoods;
use Modules\MoadianYarPlus\Models\MoadianLog;
use Modules\MoadianYarPlus\Models\MoadianProductMapping;

/**
 * فهرست رسمی شناسه کالا و خدمات سامانه مودیان — ایمپورت XML رسمی
 * (stuffid.tax.gov.ir) + جست‌وجو + ماپینگ محصول.
 *
 * ساختار XML رسمی (تطبیق‌شده با فایل StuffIDs.xml سامانه):
 *   <item>
 *     <ID>2720000000000</ID>
 *     <Type>شرح کالا/خدمت</Type>
 *     <Date>1402/01/01</Date>
 *     <SpecialOrGeneral>عمومی|خاص</SpecialOrGeneral>
 *     <TaxableOrFree>مشمول|معاف</TaxableOrFree>
 *     <Vat>10</Vat>
 *     <VatCustomPurposes>…</VatCustomPurposes>
 *     <DescriptionOfID>توضیح</DescriptionOfID>
 *   </item>
 *
 * ایمپورت با XMLReader استریمی است — فایل رسمی بزرگ است و در هاست اشتراکی
 * نباید کامل در حافظه لود شود.
 */
class GoodsMapperService
{
    /**
     * ایمپورت فایل XML رسمی (مسیر فایل یا محتوای خام).
     *
     * @param  string  $source  مسیر فایل یا محتوا (اگر با «<» شروع شود محتوا است)
     * @return array{ok: bool, message: string, imported: int, updated: int}
     */
    public function importXml(string $source): array
    {
        try {
            $isContent = str_starts_with(ltrim($source), '<');

            $reader = new \XMLReader();

            if ($isContent) {
                $reader->XML($source, null, 0);
            } else {
                if (! is_file($source) || ! $reader->open($source, null, 0)) {
                    return ['ok' => false, 'message' => 'فایل XML یافت نشد یا قابل باز شدن نیست.', 'imported' => 0, 'updated' => 0];
                }
            }

            $imported = 0;
            $updated = 0;
            $batch = [];
            $seen = [];

            $doc = new \DOMDocument();

            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT && strtolower($reader->name) === 'item') {
                    $node = $reader->expand($doc);

                    if ($node === null) {
                        continue;
                    }

                    $row = $this->parseItem($node);

                    if ($row === null) {
                        continue;
                    }

                    $batch[$row['sstid']] = $row;
                    $seen[$row['sstid']] = true;

                    // درج دسته‌ای هر ۵۰۰ رکورد — ضد فشار دیتابیس
                    if (count($batch) >= 500) {
                        [$i, $u] = $this->flush($batch);
                        $imported += $i;
                        $updated += $u;
                        $batch = [];
                    }
                }
            }

            $reader->close();

            [$i, $u] = $this->flush($batch);
            $imported += $i;
            $updated += $u;

            MoadianLog::record('import', 'ایمپورت فهرست شناسه کالا: '.$imported.' جدید، '.$updated.' به‌روزرسانی.', 'success');

            return [
                'ok' => true,
                'message' => 'ایمپورت کامل شد — '.$imported.' شناسهٔ جدید، '.$updated.' به‌روزرسانی.',
                'imported' => $imported,
                'updated' => $updated,
            ];
        } catch (\Throwable $e) {
            MoadianLog::record('import', 'خطای ایمپورت XML شناسه کالا: '.$e->getMessage(), 'error');

            return ['ok' => false, 'message' => 'ایمپورت ناموفق: '.$e->getMessage(), 'imported' => 0, 'updated' => 0];
        }
    }

    /**
     * جست‌وجوی شناسه — با پیشوند شناسه یا جست‌وجوی متنی شرح.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $term, int $limit = 25): array
    {
        $term = trim($term);

        if ($term === '') {
            return [];
        }

        $query = MoadianGoods::query()->limit($limit);

        if (preg_match('/^[0-9]{4,}$/', $term)) {
            return $query->where('sstid', 'like', $term.'%')->get()->toArray();
        }

        return $query
            ->where('sstt', 'like', '%'.$term.'%')
            ->get()
            ->toArray();
    }

    /**
     * پیشنهاد خودکار شناسه برای یک محصول — بر اساس نام و توضیحات.
     * (بدون AI: تطبیق واژه‌ای؛ برای پیشنهاد AI از AiAssistantService)
     *
     * @return array<int, array<string, mixed>>
     */
    public function suggestForProduct(string $title, string $description = '', int $limit = 10): array
    {
        // واژه‌های معنادار (۳+ حرف، حذف ایست‌واژه‌های پرتکرار فارسی)
        $stopwords = ['و', 'در', 'با', 'برای', 'از', 'به', 'را', 'این', 'که', 'تا', 'هم', 'است'];
        $words = preg_split('/[\s،,.؛:]+/u', $title.' '.$description) ?: [];
        $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stopwords, true)));

        if ($words === []) {
            return [];
        }

        $query = MoadianGoods::query()->limit($limit);
        $query->where(function ($q) use ($words) {
            foreach (array_slice($words, 0, 4) as $w) {
                $q->orWhere('sstt', 'like', '%'.$w.'%');
            }
        });

        return $query->get()->toArray();
    }

    /** ثبت/به‌روزرسانی ماپینگ یک محصول */
    public function mapProduct(int $productId, ?int $variantId, string $sstid, ?string $mu = null, ?float $vra = null, string $source = 'manual'): MoadianProductMapping
    {
        $mapping = MoadianProductMapping::query()->updateOrCreate(
            ['product_id' => $productId, 'variant_id' => $variantId],
            ['sstid' => $sstid, 'mu' => $mu, 'vra' => $vra, 'source' => $source]
        );

        MoadianLog::record('import', 'ماپینگ محصول #'.$productId.' به شناسه '.$sstid.' ('.$source.') ثبت شد.', 'info');

        return $mapping;
    }

    /** حذف ماپینگ یک محصول */
    public function unmapProduct(int $productId, ?int $variantId = null): void
    {
        MoadianProductMapping::query()
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->delete();
    }

    /* ==================== درونی ==================== */

    /**
     * پارس یک <item> از XML رسمی.
     *
     * @return array<string, mixed>|null
     */
    protected function parseItem(\DOMNode $node): ?array
    {
        $get = function (string $tag) use ($node): ?string {
            $list = $node->getElementsByTagName($tag);

            if ($list->length === 0) {
                return null;
            }

            return trim((string) $list->item(0)->textContent);
        };

        $sstid = $get('ID');

        if ($sstid === null || ! preg_match('/^[0-9]{7,20}$/', $sstid)) {
            return null;
        }

        $sstt = $get('Type') ?? '';

        if ($sstt === '') {
            return null;
        }

        $special = $get('SpecialOrGeneral');
        $taxable = $get('TaxableOrFree');
        $vat = $get('Vat');

        return [
            'sstid' => mb_substr($sstid, 0, 20),
            'sstt' => mb_substr($sstt, 0, 500),
            'shamsi_date' => mb_substr((string) ($get('Date') ?? ''), 0, 20),
            'is_special' => $special !== null && $special !== 'عمومی',
            'is_taxable' => $taxable === null || $taxable !== 'معاف',
            'vat' => is_numeric($vat) ? (float) $vat : 0,
            'description' => mb_substr((string) ($get('DescriptionOfID') ?? ''), 0, 1000),
        ];
    }

    /**
     * درج/به‌روزرسانی دسته‌ای — upsert روی sstid.
     *
     * @param  array<string, array<string, mixed>>  $batch
     * @return array{0: int, 1: int}
     */
    protected function flush(array $batch): array
    {
        if ($batch === []) {
            return [0, 0];
        }

        $existing = MoadianGoods::query()
            ->whereIn('sstid', array_keys($batch))
            ->pluck('sstid')
            ->flip();

        $inserted = 0;
        $updated = 0;

        foreach ($batch as $row) {
            $isNew = ! $existing->has($row['sstid']);

            MoadianGoods::query()->updateOrCreate(
                ['sstid' => $row['sstid']],
                collect($row)->except('sstid')->all()
            );

            $isNew ? $inserted++ : $updated++;
        }

        return [$inserted, $updated];
    }
}
