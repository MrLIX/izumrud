<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Скрытый номер в готовом виде — для отзывов, которые владелец переносит сам
 * (полного номера у нас нет). Сами отзывы — в Database\Seeders\GuestReviewsSeeder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->string('phone_display', 30)->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('phone_display');
        });
    }
};
