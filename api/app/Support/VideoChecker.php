<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;

class VideoChecker
{
    /** @return array{status: string, details: array} status is passed, flagged or not_run */
    public static function run(string $absolutePath): array
    {
        try {
            $result = Process::timeout(60)->run([
                config('verification.python'),
                config('verification.script'),
                $absolutePath,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return ['status' => 'not_run', 'details' => ['error' => 'The checker could not start.']];
        }

        // the script prints one JSON line, libraries may print warnings before it
        $lines = array_filter(array_map('trim', explode("\n", $result->output())));
        $data = json_decode((string) end($lines), true);

        if (! $result->successful() || ! is_array($data) || ! array_key_exists('passed', $data)) {
            return ['status' => 'not_run', 'details' => ['error' => 'The checker failed.']];
        }

        return ['status' => $data['passed'] ? 'passed' : 'flagged', 'details' => $data];
    }
}