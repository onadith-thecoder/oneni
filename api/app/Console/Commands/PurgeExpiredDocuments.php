<?php

namespace App\Console\Commands;

use App\Models\VerificationDocument;
use App\Support\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredDocuments extends Command
{
    protected $signature = 'documents:purge';

    protected $description = 'Delete verification documents whose delete_after date has passed';

    public function handle(): int
    {
        $expired = VerificationDocument::whereNotNull('delete_after')
            ->whereDate('delete_after', '<', now()->toDateString())
            ->get();

        foreach ($expired as $document) {
            Storage::disk('local')->delete($document->file_path);
            $document->delete();
        }

        if ($expired->isNotEmpty()) {
            Audit::log('documents.purged', null, null, ['count' => $expired->count()]);
        }

        $this->info("Purged {$expired->count()} document(s).");

        return self::SUCCESS;
    }
}