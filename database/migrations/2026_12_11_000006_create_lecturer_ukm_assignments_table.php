<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecturer_ukm_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lecturer_id')->constrained('lecturers')->restrictOnDelete();
            $table->foreignId('ukm_id')->constrained('ukms')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['lecturer_id', 'ukm_id', 'start_date'], 'lecturer_ukm_start_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecturer_ukm_assignments');
    }
};
