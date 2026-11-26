<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20); // E.164
            $table->date('check_in');
            $table->date('check_out');
            $table->string('status', 20)->default('new');
            $table->string('locale', 5);
            $table->string('source', 150)->default('direct/unknown');
            $table->string('utm_source', 150)->nullable();
            $table->string('utm_medium', 150)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('utm_term', 150)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->timestampTz('consent_at');
            $table->bigInteger('telegram_message_id')->nullable();
            $table->string('notification_status', 20)->default('pending');
            $table->unsignedSmallInteger('notification_attempts')->default(0);
            $table->timestampTz('notified_at')->nullable();
            $table->uuid('idempotency_key')->unique();
            $table->timestampTz('anonymized_at')->nullable();
            $table->timestampsTz();

            $table->index(['status', 'created_at']);
            $table->index('notification_status');
            $table->index(['phone', 'check_in', 'check_out']);
            $table->index('check_in');
        });

        // Номера заявок начинаются с 1001.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER SEQUENCE bookings_id_seq RESTART WITH 1001');
        }

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('phone', 20)->nullable(); // E.164, только для владельца
            $table->unsignedTinyInteger('rating');
            $table->text('review_text');
            $table->date('visit_date')->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('locale', 5);
            $table->boolean('is_verified')->default(false);
            $table->timestampTz('consent_at')->nullable();
            $table->boolean('show_masked_phone')->default(false);
            $table->timestampTz('published_at')->nullable();
            $table->bigInteger('telegram_message_id')->nullable();
            $table->string('notification_status', 20)->default('pending');
            $table->unsignedSmallInteger('notification_attempts')->default(0);
            $table->uuid('idempotency_key')->nullable()->unique();
            $table->timestampsTz();

            $table->index(['status', 'published_at']);
            $table->index('notification_status');
        });

        Schema::create('gallery_images', function (Blueprint $table) {
            $table->id();
            $table->string('image_url', 500); // путь на медиа-диске (основная версия)
            $table->json('variants')->nullable(); // {"480": "path", "960": "path", ...}
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('category', 30);
            $table->string('alt_ru', 255);
            $table->string('alt_uz', 255);
            $table->string('alt_en', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['is_active', 'sort_order']);
            $table->index('category');
        });

        Schema::create('board_games', function (Blueprint $table) {
            $table->id();
            $table->string('name_ru', 120);
            $table->string('name_uz', 120);
            $table->string('name_en', 120)->nullable();
            $table->text('description_ru')->nullable();
            $table->text('description_uz')->nullable();
            $table->text('description_en')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->json('variants')->nullable();
            $table->string('category', 30); // основная категория
            $table->json('extra_categories')->nullable(); // дополнительные категории
            $table->unsignedTinyInteger('min_players')->nullable();
            $table->unsignedTinyInteger('max_players')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->index(['is_active', 'sort_order']);
        });

        // Журнал смены статусов заявок и отзывов.
        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();
            $table->morphs('subject');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('actor_type', 20); // telegram | admin | system
            $table->string('actor_id', 64)->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        // Кеш последних успешно загруженных публикаций Instagram.
        Schema::create('instagram_posts', function (Blueprint $table) {
            $table->id();
            $table->string('instagram_id', 64)->unique();
            $table->string('media_type', 30);
            $table->string('permalink', 500);
            $table->text('caption')->nullable();
            $table->string('image_path', 500)->nullable(); // локальная копия превью
            $table->timestampTz('posted_at')->nullable();
            $table->timestampTz('fetched_at');
            $table->timestampsTz();

            $table->index('posted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instagram_posts');
        Schema::dropIfExists('status_histories');
        Schema::dropIfExists('board_games');
        Schema::dropIfExists('gallery_images');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('bookings');
    }
};
