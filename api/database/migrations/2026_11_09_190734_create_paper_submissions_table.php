<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('paper_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users');
            $table->foreignId('supervisor_id')->constrained('users');
            $table->enum('method', ['attachment', 'zip', 'drive_link']);
            $table->string('file_name')->nullable();
            $table->string('drive_link')->nullable();
            $table->timestamp('sent_at')->useCurrent();
            $table->enum('delivery_status', ['queued', 'sent', 'failed'])->default('queued');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paper_submissions');
    }
};
