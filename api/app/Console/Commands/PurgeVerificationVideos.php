<?php

namespace App\Console\Commands;

use App\Models\VerificationVideo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeVerificationVideos extends Command
{
    protected $signature = 'videos:purge';

    protected $description = 'Delete verification videos older than the retention period';

    public function handle(): int
    {
        $cutoff = now()->subDays(config('verification.retention_days'));
        $count = 0;

        VerificationVideo::whereNotNull('path')->where('submitted_at', '<', $cutoff)->each(function ($video) use (&$count) {
            Storage::disk('local')->delete($video->path);
            $video->path = null;
            $video->status = 'purged';
            $video->save();
            $count++;
        });

        $this->info("Purged {$count} video(s).");

        return self::SUCCESS;
    }
}