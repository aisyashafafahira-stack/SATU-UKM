<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_category_id')->constrained('competition_categories')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('organizer', 200);
            $table->text('description')->nullable();
            // kampus, kota, provinsi, nasional, internasional
            $table->string('level', 20);
            $table->date('event_date');
            $table->date('event_end_date')->nullable();
            $table->date('registration_deadline');
            $table->string('registration_url', 500)->nullable();
            $table->text('requirements')->nullable();
            // true = tampil di halaman Guest
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitions');
    }
};
