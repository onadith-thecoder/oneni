<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('documents:purge')->daily();
Schedule::command('videos:purge')->daily();
Schedule::command('audit:purge')->daily();

\Illuminate\Support\Facades\Schedule::command('moderation:purge')->daily();
