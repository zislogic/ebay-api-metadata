<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebay_meta_compat_prop_values', function (Blueprint $table): void {
            $table->id();
            $table->string('marketplace', 20);
            $table->string('category_id', 20);
            $table->string('property_name', 255);
            $table->json('filter_json')->nullable();
            $table->string('value', 255);
            $table->timestamps();

            $table->unique(
                ['marketplace', 'category_id', 'property_name', 'value'],
                'meta_compat_values_unique',
            );
            $table->index(['marketplace', 'category_id', 'property_name'], 'meta_compat_values_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebay_meta_compat_prop_values');
    }
};
