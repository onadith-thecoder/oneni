<?php

namespace App\Console\Commands;

use App\Models\PolicyAcknowledgement;
use App\Models\Report;
use Illuminate\Console\Command;

/**
 * Keeps moderation data only as long as the Privacy Policy says (section 6):
 *  - the saved copy of a reported message is erased 30 days after the report is closed;
 *  - the report itself is deleted 12 months after it is closed;
 *  - the IP address and browser saved with an "I agree" to a policy update are erased after 12 months
 *    (the proof that the person agreed, with its date, stays).
 * Open reports are never touched.
 */
class PurgeModerationData extends Command
{
    protected $signature = 'moderation:purge';

    protected $description = 'Erase saved chat text, old closed reports and old agreement details after their retention period';

    public function handle(): int
    {
        $textCutoff = now()->subDays((int) config('oneni.report_text_days_after_close', 30));
        $reportCutoff = now()->subMonths((int) config('oneni.report_months_after_close', 12));

        $texts = Report::where('target_type', 'message')
            ->whereNotNull('target_snapshot')
            ->whereIn('status', ['resolved', 'dismissed'])
            ->where('handled_at', '<', $textCutoff)
            ->update(['target_snapshot' => null]);

        $reports = Report::whereIn('status', ['resolved', 'dismissed'])
            ->where('handled_at', '<', $reportCutoff)
            ->delete();

        $scrubbed = PolicyAcknowledgement::where('accepted_at', '<', $reportCutoff)
            ->where(fn ($q) => $q->whereNotNull('ip_address')->orWhereNotNull('user_agent'))
            ->update(['ip_address' => null, 'user_agent' => null]);

        $this->info("Erased {$texts} saved message texts, deleted {$reports} old reports and cleared {$scrubbed} old agreement details.");

        return self::SUCCESS;
    }
}
