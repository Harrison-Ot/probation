<?php

namespace App\Actions;

use App\Models\ReminderEvent;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ProcessingHealth
{
    /** @return array{issues:array<int,string>,heartbeats:array<string,mixed>,oldest_queue_age:int,failed_jobs:int,failed_reminders:int,external_alert_configured:bool} */
    public function report(): array
    {
        $heartbeats = DB::table('system_health')->pluck('last_seen_at', 'key')->all();
        $issues = [];
        foreach (['scheduler', 'worker'] as $key) {
            if (empty($heartbeats[$key]) || CarbonImmutable::parse($heartbeats[$key])->lt(now()->subMinutes(3))) {
                $issues[] = $key.' heartbeat is missing or stale';
            }
        }
        $oldest = DB::table('jobs')->min('created_at');
        $age = $oldest ? max(0, now()->getTimestamp() - (int) $oldest) : 0;
        $failedJobs = DB::table('failed_jobs')->count();
        $failedReminders = ReminderEvent::where('status', 'Failed')->count();
        if ($age > 600) {
            $issues[] = 'Queued work has waited more than 10 minutes';
        }
        if ($failedJobs || $failedReminders) {
            $issues[] = 'Background deliveries need review';
        }
        if (empty($heartbeats['backup']) || CarbonImmutable::parse($heartbeats['backup'])->lt(now()->subDays(2))) {
            $issues[] = 'A recent verified backup is not recorded';
        }

        return ['issues' => $issues, 'heartbeats' => $heartbeats, 'oldest_queue_age' => $age, 'failed_jobs' => $failedJobs, 'failed_reminders' => $failedReminders, 'external_alert_configured' => (bool) config('tracker.health_alert_url')];
    }
}
