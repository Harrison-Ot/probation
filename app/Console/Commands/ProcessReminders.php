<?php

namespace App\Console\Commands;

use App\Actions\GenerateReminders;
use App\Jobs\DeliverReminderBatch;
use App\Models\CaseRecord;
use App\Models\ReminderEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('tracker:reminders')]
#[Description('Generate current reminders and queue one private digest per owner')]
class ProcessReminders extends Command
{
    public function handle(GenerateReminders $generator): int
    {
        DB::table('system_health')->updateOrInsert(['key' => 'scheduler'], ['last_seen_at' => now(), 'status' => 'OK']);
        CaseRecord::whereNull('archived_at')->where('status', 'Active')->chunkById(100, function ($cases) use ($generator): void {
            foreach ($cases as $case) {
                $generator->forCase($case);
            }
        });
        $events = ReminderEvent::where('status', 'Pending')->where('scheduled_at', '<=', now())->with('caseRecord:id,owner_id')->get();
        foreach ($events->groupBy(fn ($event) => $event->caseRecord->owner_id) as $ownerId => $group) {
            DeliverReminderBatch::dispatch((int) $ownerId, $group->pluck('id')->all());
        }
        $this->info('Current reminders processed.');

        return self::SUCCESS;
    }
}
