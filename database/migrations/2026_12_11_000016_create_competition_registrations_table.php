<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competition_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->constrained('competitions')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            // UKM yang diwakili mahasiswa
            $table->foreignId('ukm_id')->constrained('ukms')->restrictOnDelete();
            // menunggu, terverifikasi, ditolak, dibatalkan
            $table->string('status', 20)->default('menunggu')->index();
            $table->timestamp('registered_at')->useCurrent();
            $table->text('note')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['competition_id', 'student_id'], 'registration_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_registrations');
    }
};
