<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebay_meta_item_conditions', function (Blueprint $table): void {
            $table->id();
            $table->string('marketplace_id', 20);
            $table->string('category_id', 20);
            $table->string('category_tree_id', 20)->nullable();
            $table->boolean('item_condition_required')->default(false);
            $table->json('item_conditions');
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['marketplace_id', 'category_id'], 'meta_item_cond_mkt_cat_unique');
            $table->index('marketplace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebay_meta_item_conditions');
    }
};
