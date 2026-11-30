<?php

namespace App\Actions;

use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;

class GenerateReminders
{
    public function forCase(CaseRecord $case): void
    {
        if ($case->archived_at || $case->status !== 'Active') {
            return;
        }
        $owner = User::findOrFail($case->owner_id);
        $settings = Setting::forUser($owner);
        $now = CarbonImmutable::now('Africa/Nairobi');
        foreach ($case->reportTasks()->where('status', '!=', 'Submitted')->get() as $task) {
            $target = $task->due_date->toDateString();
            $this->schedule($case, 'report', $task->id, $target, $settings->report_offsets, $settings, $owner, $now);
            if ($target < $now->toDateString()) {
                $this->event($case, 'report', $task->id, $target, 'overdue-'.$now->toDateString(), $this->atPreferredTime($now->toDateString(), $settings), $settings, $owner);
            }
            if ($target <= $now->addDay()->toDateString()) {
                $this->event($case, 'report', $task->id, $target, 'urgent-entry', $now, $settings, $owner, true);
            }
        }
        foreach ($case->hearings()->where('status', 'Scheduled')->get() as $hearing) {
            $target = $hearing->scheduled_date->toDateString();
            $this->schedule($case, 'hearing', $hearing->id, $target, $settings->hearing_offsets, $settings, $owner, $now);
            if ($target >= $now->toDateString() && $target <= $now->addDay()->toDateString()) {
                $this->event($case, 'hearing', $hearing->id, $target, 'urgent-entry', $now, $settings, $owner, true);
            }
        }
    }

    /** @param array<int,int> $offsets */
    private function schedule(CaseRecord $case, string $type, int $id, string $target, array $offsets, Setting $settings, User $owner, CarbonImmutable $now): void
    {
        foreach ($offsets as $offset) {
            $date = CarbonImmutable::parse($target, 'Africa/Nairobi')->subDays((int) $offset)->toDateString();
            $scheduled = $this->atPreferredTime($date, $settings);
            if ($scheduled >= $now) {
                $this->event($case, $type, $id, $target, 'before-'.$offset, $scheduled, $settings, $owner);
            }
        }
    }

    private function atPreferredTime(string $date, Setting $settings): CarbonImmutable
    {
        $time = substr($settings->preferred_time, 0, 5);
        $start = substr($settings->quiet_start, 0, 5);
        $end = substr($settings->quiet_end, 0, 5);
        $scheduled = CarbonImmutable::parse($date.' '.$time, 'Africa/Nairobi');
        $quiet = $start > $end ? ($time >= $start || $time < $end) : ($time >= $start && $time < $end);
        if ($quiet) {
            $scheduled = CarbonImmutable::parse($date.' '.$end, 'Africa/Nairobi');
            if ($start > $end && $time >= $start) {
                $scheduled = $scheduled->addDay();
            }
        }

        return $scheduled;
    }

    private function event(CaseRecord $case, string $type, int $id, string $target, string $rule, CarbonImmutable $scheduled, Setting $settings, User $owner, bool $immediate = false): void
    {
        $channels = ['in_app'];
        if ($settings->email_enabled && $owner->hasVerifiedEmail() && $settings->verified_destination === $owner->email) {
            $channels[] = 'email';
        }
        foreach ($channels as $channel) {
            $identity = ['subject_type' => $type, 'subject_id' => $id, 'rule_key' => $rule, 'target_date' => $target, 'channel' => $channel];
            $event = ReminderEvent::firstOrCreate($identity, ['case_id' => $case->id, 'scheduled_at' => $scheduled->utc(), 'status' => $immediate && $channel === 'in_app' ? 'Sent' : 'Pending', 'sent_at' => $immediate && $channel === 'in_app' ? now() : null]);
            if ($event->status === 'Cancelled') {
                $event->update(['status' => $immediate && $channel === 'in_app' ? 'Sent' : 'Pending', 'scheduled_at' => $scheduled->utc(), 'sent_at' => $immediate && $channel === 'in_app' ? now() : null]);
            }
        }
    }
}
