<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * اتصال محصول فروشگاه به شناسهٔ رسمی کالا/خدمت مودیان.
 * یگانهٔ (product_id, variant_id) — منبع: manual | ai (پیشنهاد هوش مصنوعی).
 */
class MoadianProductMapping extends Model
{
    protected $table = 'moadian_yar_plus_product_mappings';

    protected $guarded = ['id'];

    protected $casts = [
        'vra' => 'float',
    ];

    /** نرخ مؤثر: نرخ اختصاصی اگر ست شده، وگرنه نرخ رسمی شناسه از فهرست */
    public function effectiveVat(float $default): float
    {
        if ($this->vra !== null) {
            return (float) $this->vra;
        }

        $goods = MoadianGoods::query()->where('sstid', $this->sstid)->first();

        if ($goods !== null && $goods->vat > 0) {
            return (float) $goods->vat;
        }

        return $default;
    }
}
