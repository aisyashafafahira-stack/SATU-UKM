<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('ukm_id')->constrained('ukms')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->foreignId('management_period_id')->constrained('management_periods')->restrictOnDelete();
            // menunggu, aktif, ditolak, nonaktif
            $table->string('status', 20)->default('menunggu')->index();
            $table->date('joined_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            // Satu mahasiswa hanya punya satu baris per UKM per periode.
            $table->unique(['student_id', 'ukm_id', 'management_period_id'], 'membership_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
