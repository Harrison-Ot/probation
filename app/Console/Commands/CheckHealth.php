<?php

namespace App\Console\Commands;

use App\Actions\ProcessingHealth;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

#[Signature('tracker:health {--alert : Send a generic alert directly to the configured independent HTTPS webhook}')]
#[Description('Inspect scheduler, worker, queue and backup health outside the job pipeline')]
class CheckHealth extends Command
{
    public function handle(ProcessingHealth $health): int
    {
        $report = $health->report();
        $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        if (! $this->option('alert') || $report['issues'] === []) {
            return $report['issues'] === [] ? self::SUCCESS : self::FAILURE;
        }
        $url = config('tracker.health_alert_url');
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            $this->error('An independent HTTPS alert destination is not configured.');

            return self::FAILURE;
        }
        $response = Http::timeout(10)->post($url, ['service' => 'probation-tracker', 'status' => 'attention_required', 'message' => 'Background processing or recovery health needs attention. Sign in to review.']);

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
