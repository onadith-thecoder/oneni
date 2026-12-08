<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Lets a member report a chat message. A copy of the message text is saved with the report
// (so the author cannot erase the evidence) and is purged by `php artisan moderation:purge`.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE reports MODIFY target_type ENUM('post','comment','message') NOT NULL");

        Schema::table('reports', function (Blueprint $t) {
            $t->string('category', 20)->nullable()->after('reason');          // spam, harassment, ...
            $t->unsignedBigInteger('room_id')->nullable()->after('target_id'); // chat reports: which room
            $t->foreignId('target_author_id')->nullable()->after('room_id')->constrained('users')->nullOnDelete();
            $t->text('target_snapshot')->nullable();                           // copy of the message text
            $t->timestamp('target_sent_at')->nullable();
            $t->boolean('content_removed')->default(false);
            $t->string('removal_category', 20)->nullable();
            $t->string('admin_note', 300)->nullable();
            $t->timestamp('author_notified_at')->nullable();

            $t->index(['category', 'status']);
        });
    }

    public function down(): void
    {
        DB::table('reports')->where('target_type', 'message')->delete();

        Schema::table('reports', function (Blueprint $t) {
            $t->dropIndex(['category', 'status']);
            $t->dropConstrainedForeignId('target_author_id');
            $t->dropColumn(['category', 'room_id', 'target_snapshot', 'target_sent_at', 'content_removed', 'removal_category', 'admin_note', 'author_notified_at']);
        });

        DB::statement("ALTER TABLE reports MODIFY target_type ENUM('post','comment') NOT NULL");
    }
};
