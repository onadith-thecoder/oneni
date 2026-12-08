<?php

namespace App\Console\Commands;

use App\Mail\PolicyUpdatedMail;
use App\Models\PolicyUpdate;
use App\Models\PolicyUpdateEmail;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Run this AFTER you changed the policy text and config/privacy.php (policy_reviewed).
 *   php artisan policy:announce --summary="We added how reported chat messages are handled."
 * It saves the announcement (this starts the popup for every approved account that has not agreed),
 * and emails every approved, verified account. A second run never emails the same person twice.
 */
class AnnouncePolicyUpdate extends Command
{
    protected $signature = 'policy:announce
        {--summary= : One or two sentences about what changed (10 to 300 characters)}
        {--resume : Do not create a new announcement; email the people the latest one has not reached yet}
        {--dry-run : Only show how many people would be emailed}';

    protected $description = 'Announce a Privacy Policy update: start the popup and email approved accounts';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        if ($this->option('resume')) {
            $update = PolicyUpdate::orderByDesc('id')->first();
            if (! $update) {
                $this->error('There is no announcement to resume.');

                return self::FAILURE;
            }
        } else {
            $summary = trim((string) $this->option('summary'));
            if (mb_strlen($summary) < 10 || mb_strlen($summary) > 300 || preg_match('/<[^>]*>/', $summary)) {
                $this->error('Give --summary="..." with 10 to 300 characters and no < > tags.');

                return self::FAILURE;
            }
            $update = null;
        }

        $reviewed = (string) config('privacy.policy_reviewed');
        $alreadyEmailed = $update ? PolicyUpdateEmail::where('policy_update_id', $update->id)->pluck('user_id') : collect();

        $recipients = User::where('account_status', 'approved')
            ->whereNotNull('email_verified_at')
            ->whereNotNull('email')
            ->whereNotIn('id', $alreadyEmailed);

        if ($dry) {
            $this->info('Would email '.$recipients->count().' approved accounts. Nothing was saved or sent.');

            return self::SUCCESS;
        }

        if (! $update) {
            $update = PolicyUpdate::forceCreate([
                'policy_version' => (string) config('privacy.policy_version'),
                'policy_reviewed' => $reviewed,
                'summary' => $summary,
                'announced_at' => now(),
            ]);
            $this->info("Announcement #{$update->id} saved. The popup now shows for approved accounts.");
        }

        $reviewedOn = $update->policy_reviewed->format('j F Y');
        $url = rtrim((string) config('oneni.frontend_url'), '/').'/privacy';
        $privacyEmail = (string) (config('oneni.privacy_email') ?: config('mail.from.address'));
        $sent = 0;
        $failed = [];

        $recipients->orderBy('id')->each(function (User $user) use ($update, $reviewedOn, $url, $privacyEmail, &$sent, &$failed) {
            try {
                Mail::to($user->email)->send(new PolicyUpdatedMail(
                    personName: (string) $user->display_name,
                    reviewedOn: $reviewedOn,
                    summary: $update->summary,
                    policyUrl: $url,
                    privacyEmail: $privacyEmail,
                ));
                PolicyUpdateEmail::forceCreate(['policy_update_id' => $update->id, 'user_id' => $user->id, 'sent_at' => now()]);
                $sent++;
            } catch (Throwable $e) {
                $failed[] = $user->id;
                Log::warning('Policy update email failed.', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        });

        $this->info("Emailed {$sent} people.");
        if ($failed) {
            $this->warn(count($failed).' emails failed (see storage/logs). Run: php artisan policy:announce --resume');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
