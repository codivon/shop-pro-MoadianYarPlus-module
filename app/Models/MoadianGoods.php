<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * فهرست رسمی شناسه کالا و خدمات سامانه مودیان (ایمپورت از XML رسمی stuffid).
 */
class MoadianGoods extends Model
{
    protected $table = 'moadian_yar_plus_goods';

    protected $guarded = ['id'];

    protected $casts = [
        'is_special' => 'boolean',
        'is_taxable' => 'boolean',
        'vat' => 'float',
    ];
}
