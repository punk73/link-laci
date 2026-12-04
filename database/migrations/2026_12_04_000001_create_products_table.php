<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('original_url', 2048);
            $table->string('affiliate_link', 2048)->nullable();
            $table->string('title', 500)->nullable();        // name from Shopee
            $table->string('custom_title', 200)->nullable(); // user's own nickname
            // Money is stored as whole rupiah.
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('price_min')->nullable();
            $table->unsignedBigInteger('price_max')->nullable();
            $table->string('image_url', 2048)->nullable();    // URL only, never downloaded
            $table->decimal('commission_rate', 5, 2)->nullable(); // percent, e.g. 8.50
            $table->unsignedBigInteger('commission_amount')->nullable();
            $table->string('shop_name', 255)->nullable();
            $table->string('category', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->string('status', 20)->default('partial'); // complete | partial
            $table->string('source', 20)->default('manual');  // manual | api | og
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('copy_count')->default(0);
            $table->timestamp('last_copied_at')->nullable();
            // Lower-cased title, nickname, notes, shop and tags; kept in sync by the model.
            $table->text('search_text')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'shop_id', 'item_id']);
            $table->index(['user_id', 'deleted_at', 'created_at']);
            $table->index(['user_id', 'copy_count']);
            $table->index(['user_id', 'last_copied_at']);
            $table->index(['user_id', 'is_favorite']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            DB::statement('CREATE INDEX products_search_text_trgm ON products USING gin (search_text gin_trgm_ops)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
