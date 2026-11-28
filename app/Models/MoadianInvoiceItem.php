<?php

namespace Modules\MoadianYarPlus\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ردیف صورتحساب الکترونیکی (body) — اسنپ‌شات مبلغ‌های لحظهٔ ساخت.
 * قواعد ریاضی در InvoiceValidator با همین مقادیر بازچک می‌شود.
 */
class MoadianInvoiceItem extends Model
{
    protected $table = 'moadian_yar_plus_invoice_items';

    protected $guarded = ['id'];

    protected $casts = [
        'am' => 'float',
        'fee' => 'float',
        'vra' => 'float',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(MoadianInvoice::class, 'moadian_yar_plus_invoice_id');
    }
}
