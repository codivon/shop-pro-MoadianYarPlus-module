<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * لاگ‌های پکیج مودیان‌یار — گزارش اجراها و عیب‌یابی (الگوی AccountingSyncLog).
 *
 * ⚠️ محتوای لاگ هرگز شامل کلید خصوصی/گواهی نیست (فیلترشده در MoadianClient).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('moadian_yar_plus_logs')) {
            return;
        }

        Schema::create('moadian_yar_plus_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 30)->index();       // draft|validate|send|inquiry|cancel|token|server-info|import|ai
            $table->string('level', 10)->default('info'); // info|warn|error|success
            $table->string('environment', 10)->nullable();
            $table->unsignedBigInteger('moadian_yar_plus_invoice_id')->nullable()->index();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->string('message', 1000);
            $table->json('context')->nullable();          // جزئیات: کد خطا، HTTP status، پاسخ سامانه...
            $table->timestamps();

            $table->index(['action', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moadian_yar_plus_logs');
    }
};
