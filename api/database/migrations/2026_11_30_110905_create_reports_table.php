<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->enum('target_type', ['post', 'comment']);
            $t->unsignedBigInteger('target_id');
            $t->string('reason', 500);
            $t->enum('status', ['open', 'resolved', 'dismissed'])->default('open');
            $t->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('handled_at')->nullable();
            $t->timestamps();

            $t->unique(['reporter_id', 'target_type', 'target_id']); // one report per person per item
            $t->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};