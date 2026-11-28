<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ردیف‌های صورتحساب الکترونیکی (body) — اسنپ‌شات مبلغ‌های لحظهٔ ساخت.
 *
 * قواعد ریاضی دستورالعمل (R4–R9):
 *   prdis = am × fee (قطع) · adis = prdis − dis · vam = trunc(adis × vra/100)
 *   tsstam = adis + vam — همهٔ مبالغ ریالی عدد صحیح؛ am/fee تا ۸ رقم اعشار.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('moadian_yar_plus_invoice_items')) {
            return;
        }

        Schema::create('moadian_yar_plus_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('moadian_yar_plus_invoice_id')->constrained('moadian_yar_plus_invoices')->cascadeOnDelete();

            $table->string('sstid', 20);                 // شناسه کالا/خدمت (۱۳ رقمی)
            $table->text('sstt')->nullable();            // شرح کالا/خدمت
            $table->decimal('am', 20, 8)->default(0);    // تعداد/مقدار (تا ۸ رقم اعشار — §7)
            $table->string('mu', 10)->nullable();        // کد واحد اندازه‌گیری
            $table->decimal('fee', 20, 8)->default(0);   // مبلغ هر واحد ریال (تا ۸ رقم اعشار — §7)
            $table->unsignedBigInteger('prdis')->default(0); // بهای ناخالص
            $table->unsignedBigInteger('dis')->default(0);   // تخفیف کل ردیف
            $table->unsignedBigInteger('adis')->default(0);  // بهای پس از تخفیف
            $table->decimal('vra', 5, 2)->default(0);    // نرخ مالیات ارزش افزوده (٪)
            $table->unsignedBigInteger('vam')->default(0);   // مبلغ مالیات ارزش افزوده
            $table->unsignedBigInteger('tsstam')->default(0);// مبلغ نهایی ردیف

            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('item_type', 20)->default('product'); // product|shipping|fee

            $table->timestamps();

            $table->index('moadian_yar_plus_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moadian_yar_plus_invoice_items');
    }
};
