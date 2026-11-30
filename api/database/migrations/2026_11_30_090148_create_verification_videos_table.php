<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_videos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete(); // one row per user
            $t->string('challenge_code', 6);
            $t->timestamp('challenge_expires_at');
            $t->string('status', 20)->default('challenged'); // challenged | processing | submitted | purged
            $t->string('path')->nullable();
            $t->string('mime', 50)->nullable();
            $t->unsignedInteger('size_kb')->nullable();
            $t->string('auto_status', 20)->nullable();        // passed | flagged | not_run
            $t->json('auto_check')->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_videos');
    }
};