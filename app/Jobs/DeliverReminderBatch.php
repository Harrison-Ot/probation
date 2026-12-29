<?php

namespace App\Jobs;

use App\Actions\ReminderIsCurrent;
use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\DeadlineDigest;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class DeliverReminderBatch implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public int $timeout = 60;

    public int $uniqueFor = 600;

    /** @var array<int,int> */
    public array $backoff = [60, 300, 900];

    /** @param array<int,int> $eventIds */
    public function __construct(public int $ownerId, public array $eventIds) {}

    public function uniqueId(): string
    {
        $ids = $this->eventIds;
        sort($ids);

        return $this->ownerId.'-'.hash('sha256', json_encode($ids, JSON_THROW_ON_ERROR));
    }

    public function handle(ReminderIsCurrent $current): void
    {
        DB::table('system_health')->updateOrInsert(['key' => 'worker'], ['last_seen_at' => now(), 'status' => 'OK']);
        $failure = DB::transaction(function () use ($current): ?Throwable {
            $owner = User::findOrFail($this->ownerId);
            $settings = Setting::forUser($owner);
            CaseRecord::whereIn('id', ReminderEvent::whereIn('id', $this->eventIds)->pluck('case_id'))->orderBy('id')->lockForUpdate()->get();
            $events = ReminderEvent::whereIn('id', $this->eventIds)->where('status', 'Pending')->where('scheduled_at', '<=', now())->orderBy('id')->lockForUpdate()->get();
            $email = collect();
            foreach ($events as $event) {
                if ($event->caseRecord->owner_id !== $owner->id || ! $current->check($event) || $event->acknowledged_at) {
                    $event->update(['status' => 'Cancelled']);

                    continue;
                }
                if ($event->channel === 'email' && (! $settings->email_enabled || ! $owner->hasVerifiedEmail() || $settings->verified_destination !== $owner->email)) {
                    $event->update(['status' => 'Cancelled']);

                    continue;
                }
                if ($event->channel === 'in_app') {
                    $this->recordAttempt($event, 'delivered');
                    $event->update(['status' => 'Sent', 'sent_at' => now()]);
                } else {
                    $email->push($event);
                }
            }
            if ($email->isEmpty()) {
                return null;
            }
            try {
                Notification::sendNow($owner, new DeadlineDigest($email->load('caseRecord')));
                foreach ($email as $event) {
                    $this->recordAttempt($event, 'delivered');
                    $event->update(['status' => 'Sent', 'sent_at' => now(), 'failure_category' => null]);
                }
                DB::table('system_health')->updateOrInsert(['key' => 'delivery'], ['last_seen_at' => now(), 'status' => 'OK']);
            } catch (Throwable $exception) {
                $code = (int) $exception->getCode();
                $permanent = in_array($code, [535, 550, 551, 552, 553, 554], true);
                foreach ($email as $event) {
                    $this->recordAttempt($event, $permanent ? 'permanent_provider_failure' : 'transient_provider_failure');
                    $event->update(['status' => $permanent ? 'Failed' : 'Pending', 'failure_category' => $permanent ? 'permanent_provider_failure' : 'transient_provider_failure']);
                }

                return $permanent ? null : $exception;
            }

            return null;
        });
        if ($failure) {
            throw $failure;
        }
    }

    private function recordAttempt(ReminderEvent $event, string $category): void
    {
        $event->increment('attempts');
        DB::table('reminder_attempts')->insert(['reminder_event_id' => $event->id, 'attempt' => $event->attempts, 'category' => $category, 'attempted_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        ReminderEvent::whereIn('id', $this->eventIds)->where('status', 'Pending')->update(['status' => 'Failed', 'failure_category' => 'retries_exhausted']);
    }
}
