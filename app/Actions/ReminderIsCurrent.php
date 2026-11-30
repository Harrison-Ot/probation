<?php

namespace App\Actions;

use App\Models\Hearing;
use App\Models\ReminderEvent;
use App\Models\ReportTask;

class ReminderIsCurrent
{
    public function check(ReminderEvent $event): bool
    {
        $case = $event->caseRecord;
        if (! $case || $case->archived_at || $case->status !== 'Active') {
            return false;
        }
        if ($event->subject_type === 'report') {
            $subject = ReportTask::where('case_id', $case->id)->find($event->subject_id);

            return $subject && $subject->status !== 'Submitted' && $subject->due_date->toDateString() === $event->target_date->toDateString();
        }
        $subject = Hearing::where('case_id', $case->id)->find($event->subject_id);

        return $subject && $subject->status === 'Scheduled' && $subject->scheduled_date->toDateString() === $event->target_date->toDateString();
    }
}
