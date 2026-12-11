<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competition_ukm_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->cascadeOnDelete();
            $table->foreignId('ukm_category_id')->constrained('ukm_categories')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['competition_id', 'ukm_category_id'], 'comp_ukmcat_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_ukm_category');
    }
};
