<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * صورتحساب‌های الکترونیکی سامانه مودیان.
 *
 * • یگانهٔ (order_id, environment) — idempotency پیش‌نویس خودکار.
 * • taxid یگانه است — سامانهٔ مودیان taxid تکراری را با خطای 0300101 رد می‌کند؛
 *   پس از اولین تولید، هرگز بازتولید نمی‌شود.
 * • وضعیت‌ها: draft → validated → queued → pending → success / failed / cancelled
 *   (sending حالت گذرا است؛ خطای شبکه هرگز «failed» قطعی نمی‌دهد — چون ممکن است
 *   صورتحساب سمت سامانه ثبت شده باشد؛ به status=pending برای استعلام می‌رود).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('moadian_yar_plus_invoices')) {
            return;
        }

        Schema::create('moadian_yar_plus_invoices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('environment', 10)->default('sandbox');

            // سرصورتحساب (header) — طبق دستورالعمل رسمی RC_IITP.IS
            $table->string('inty', 2)->default('1');           // نوع صورتحساب: 1/2/3
            $table->string('ins', 2)->default('1');            // موضوع: 1 اصلی، 3 ابطالی
            $table->string('inp', 4)->default('1');            // الگو: 1 فروش
            $table->string('taxid', 40)->nullable()->unique(); // شناسه منحصربه‌فرد مالیاتی
            $table->string('inno', 20)->nullable();            // سریال داخلی حافظه مالیاتی (hex)
            $table->string('irtaxid', 40)->nullable();         // taxid صورتحساب مرجع (ابطالی)

            // خریدار
            $table->string('tob', 2)->nullable();              // 1 حقیقی، 2 حقوقی، 3 مشارکت، 4 غیرایرانی
            $table->string('tinb', 30)->nullable();            // شماره اقتصادی خریدار
            $table->string('bid', 30)->nullable();             // کد/شناسه ملی خریدار
            $table->string('bpc', 20)->nullable();             // کد پستی خریدار

            // مبالغ ریالی (dec 18,0 — بدون اعشار)
            $table->unsignedBigInteger('tprdis')->default(0);  // مجموع قبل از تخفیف
            $table->unsignedBigInteger('tdis')->default(0);    // مجموع تخفیف
            $table->unsignedBigInteger('tadis')->default(0);   // مجموع پس از تخفیف
            $table->unsignedBigInteger('tvam')->default(0);    // مجموع مالیات ارزش افزوده
            $table->unsignedBigInteger('todam')->default(0);   // سایر مالیات/عوارض
            $table->unsignedBigInteger('tbill')->default(0);   // مجموع صورتحساب
            $table->string('setm', 2)->nullable();             // روش تسویه: 1 نقدی، 2 نسیه، 3 ترکیبی

            // وضعیت چرخه
            $table->string('status', 20)->default('draft')->index();
            $table->string('uid', 64)->nullable()->index();
            $table->string('reference_number', 64)->nullable()->index();
            $table->string('error_code', 20)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            // اسنپ‌شات کامل payload + اطلاعات پرداخت (بافت تاریخیِ تاریخ صدور)
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['status', 'environment']);
            $table->index(['environment', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moadian_yar_plus_invoices');
    }
};
