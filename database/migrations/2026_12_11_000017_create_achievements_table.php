<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('ukm_id')->constrained('ukms')->restrictOnDelete();
            // Boleh kosong: prestasi dari lomba di luar katalog
            $table->foreignId('competition_id')->nullable()->constrained('competitions')->restrictOnDelete();
            $table->string('title', 200);
            $table->string('organizer', 200);
            // peserta, juara, panitia, delegasi
            $table->string('participation_type', 30);
            // kampus, kota, provinsi, nasional, internasional
            $table->string('level', 20);
            $table->string('result', 100)->nullable();
            $table->date('achievement_date');
            $table->text('description')->nullable();
            // menunggu_pengurus, menunggu_dosen, disetujui, perlu_revisi, ditolak
            $table->string('status', 30)->default('menunggu_pengurus')->index();
            // true = tampil sebagai sorotan di halaman Guest (hanya jika disetujui)
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('achievements');
    }
};
