<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consent_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 30);          // privacy_policy | verification_files
            $table->string('policy_version', 10);
            $table->string('method', 20)->default('signup');
            $table->timestamp('accepted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'purpose']);
        });

        Schema::create('guardian_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('guardian_name', 120);
            $table->string('guardian_email', 255);
            $table->string('token_hash', 64)->unique();   // sha256 of the emailed token
            $table->timestamp('expires_at');
            $table->timestamp('consented_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_consents');
        Schema::dropIfExists('consent_records');
    }
};