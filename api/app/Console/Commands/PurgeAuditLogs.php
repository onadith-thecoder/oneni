<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeAuditLogs extends Command
{
    protected $signature = 'audit:purge';

    protected $description = 'Delete audit logs older than the retention period and stale guardian requests';

    public function handle(): int
    {
        $cutoff = now()->subMonths((int) config('privacy.audit_retention_months'));

        $logs = DB::table('audit_logs')->where('created_at', '<', $cutoff)->delete();
        $guardians = DB::table('guardian_consents')
            ->whereNull('consented_at')
            ->where('expires_at', '<', now()->subDays(30))
            ->delete();

        $this->info("Deleted {$logs} old audit logs and {$guardians} stale guardian requests.");

        return self::SUCCESS;
    }
}