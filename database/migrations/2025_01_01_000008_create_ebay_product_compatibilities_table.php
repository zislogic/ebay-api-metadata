<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebay_meta_product_compat', function (Blueprint $table): void {
            $table->id();
            $table->string('marketplace', 20);
            $table->string('identifier_type', 10);
            $table->string('identifier_value', 50);
            $table->json('filter_json')->nullable();
            $table->string('make', 100)->nullable();
            $table->string('model', 100)->nullable();
            $table->string('year', 20)->nullable();
            $table->string('trim', 100)->nullable();
            $table->string('engine', 100)->nullable();
            $table->string('submodel', 100)->nullable();
            $table->json('note_details_json')->nullable();
            $table->json('raw_response_json');
            $table->timestamps();

            $table->unique(
                ['marketplace', 'identifier_type', 'identifier_value', 'make', 'model', 'year', 'trim', 'engine'],
                'meta_product_compat_unique',
            );
            $table->index(['marketplace', 'identifier_type', 'identifier_value'], 'meta_product_compat_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebay_meta_product_compat');
    }
};
