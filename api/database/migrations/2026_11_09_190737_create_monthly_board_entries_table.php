<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('monthly_board_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('monthly_boards')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained();
            $table->unsignedTinyInteger('rank');
            $table->unsignedTinyInteger('score');
            $table->unique(['board_id', 'rank']);
            $table->unique(['board_id', 'post_id']);
        });
        DB::statement('ALTER TABLE monthly_board_entries ADD CONSTRAINT chk_board_score CHECK (score BETWEEN 0 AND 10)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthly_board_entries');
    }
};
