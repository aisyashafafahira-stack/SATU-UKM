<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            // peserta, panitia, pemateri, dst
            $table->string('participation_role', 50)->default('peserta');
            // terdaftar, hadir, tidak_hadir
            $table->string('attendance_status', 20)->default('terdaftar');
            $table->timestamps();

            $table->unique(['activity_id', 'student_id'], 'activity_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_participants');
    }
};
