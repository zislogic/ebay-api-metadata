<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ebay_meta_compat_by_spec', function (Blueprint $table): void {
            $table->id();
            $table->string('marketplace', 20);
            $table->string('category_id', 20);
            $table->json('specs_json');
            $table->json('compatibility_details_json');
            $table->timestamps();

            $table->index(['marketplace', 'category_id'], 'meta_compat_spec_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ebay_meta_compat_by_spec');
    }
};
