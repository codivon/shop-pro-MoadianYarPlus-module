<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * دو جدول ماپینگ کالا:
 *
 * 1) moadian_yar_plus_goods — فهرست رسمی شناسه کالا و خدمات سامانه مودیان
 *    (ایمپورت از XML رسمی stuffid.tax.gov.ir — شامل نرخ ارزش افزودهٔ هر شناسه).
 *
 * 2) moadian_yar_plus_product_mappings — اتصال محصول فروشگاه به شناسهٔ رسمی.
 *    یگانهٔ (product_id, variant_id)؛ منبع mapping: manual | ai.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('moadian_yar_plus_goods')) {
            Schema::create('moadian_yar_plus_goods', function (Blueprint $table) {
                $table->id();
                $table->string('sstid', 20)->unique();       // شناسه کالا/خدمت ۱۳ رقمی
                $table->text('sstt');                        // شرح (Type) — TEXT در MySQL قابل ایندکس‌شدن بدون طول کلید نیست؛
                                                             // جست‌وجو با LIKE '%%' است که ایندکس هم استفاده نمی‌کند
                $table->string('shamsi_date', 20)->nullable();
                $table->boolean('is_special')->default(false);   // خاص / عمومی
                $table->boolean('is_taxable')->default(true);    // مشمول / معاف
                $table->decimal('vat', 5, 2)->default(0);    // نرخ ارزش افزودهٔ رسمی
                $table->text('description')->nullable();     // DescriptionOfID
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('moadian_yar_plus_product_mappings')) {
            Schema::create('moadian_yar_plus_product_mappings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id')->index();
                $table->unsignedBigInteger('variant_id')->nullable();
                $table->string('sstid', 20);                 // شناسهٔ رسمی مودیان
                $table->string('mu', 10)->nullable();        // واحد اندازه‌گیری اختصاصی
                $table->decimal('vra', 5, 2)->nullable();    // نرخ اختصاصی (null = نرخ رسمی شناسه)
                $table->string('source', 10)->default('manual'); // manual | ai
                $table->timestamps();

                $table->unique(['product_id', 'variant_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('moadian_yar_plus_product_mappings');
        Schema::dropIfExists('moadian_yar_plus_goods');
    }
};
