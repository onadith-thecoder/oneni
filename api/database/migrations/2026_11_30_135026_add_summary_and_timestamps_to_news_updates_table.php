<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_updates', function (Blueprint $t) {
            $t->string('summary', 300)->default('')->after('title');
            $t->timestamps();            // created_at, updated_at (nullable for old rows)
            $t->index('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('news_updates', function (Blueprint $t) {
            $t->dropIndex(['published_at']);
            $t->dropColumn('summary');
            $t->dropTimestamps();
        });
    }
};