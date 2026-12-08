<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row each time the admin announces a Privacy Policy change (php artisan policy:announce).
        Schema::create('policy_updates', function (Blueprint $t) {
            $t->id();
            $t->string('policy_version', 10);
            $t->date('policy_reviewed');
            $t->string('summary', 300);          // "what changed", shown in the email and the popup
            $t->timestamp('announced_at');
        });

        // Proof that a person pressed "I agree" to a policy update. Kept as consent proof,
        // so the row stays (without the user link) if the account is deleted.
        Schema::create('policy_acknowledgements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('policy_update_id')->constrained('policy_updates')->cascadeOnDelete();
            $t->timestamp('accepted_at');
            $t->string('ip_address', 45)->nullable();   // scrubbed after 12 months by moderation:purge
            $t->string('user_agent', 255)->nullable();  // scrubbed after 12 months by moderation:purge

            $t->unique(['user_id', 'policy_update_id']);
        });

        // Who was already emailed about an announcement, so a re-run never sends twice.
        Schema::create('policy_update_emails', function (Blueprint $t) {
            $t->id();
            $t->foreignId('policy_update_id')->constrained('policy_updates')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('sent_at');

            $t->unique(['policy_update_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_update_emails');
        Schema::dropIfExists('policy_acknowledgements');
        Schema::dropIfExists('policy_updates');
    }
};
