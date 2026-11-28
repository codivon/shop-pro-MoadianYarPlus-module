<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * تنظیمات پکیج مودیان‌یار پلاس (key-value) — الگوی پکیج حسابداری.
 *
 * زنجیرهٔ خواندن: DB → config('moadian-yar-plus.defaults.KEY') → مقدار پیش‌فرض.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('moadian_yar_plus_settings')) {
            return;
        }

        Schema::create('moadian_yar_plus_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moadian_yar_plus_settings');
    }
};
