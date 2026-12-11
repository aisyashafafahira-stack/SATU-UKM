<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('achievement_id')->constrained('achievements')->restrictOnDelete();
            $table->foreignId('verifier_id')->constrained('users')->restrictOnDelete();
            // pengurus atau dosen
            $table->string('stage', 20);
            // disetujui, perlu_revisi, ditolak
            $table->string('decision', 20);
            $table->string('from_status', 30);
            $table->string('to_status', 30);
            $table->timestamp('verified_at')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifications');
    }
};
