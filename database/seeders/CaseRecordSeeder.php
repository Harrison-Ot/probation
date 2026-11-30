<?php

namespace Database\Seeders;

use App\Actions\RecordAudit;
use App\Models\CaseRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class CaseRecordSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            throw new \RuntimeException('Synthetic seed data is local/test only.');
        }
        $owner = User::where('is_owner', true)->sole();
        foreach ([-2, 1, 3, 7, 14, 22] as $i => $days) {
            $case = CaseRecord::firstOrCreate(['owner_id' => $owner->id, 'reference' => 'DEMO-2026-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)], ['court_label' => ['Example Central Court', 'Example North Court', 'Example West Court'][$i % 3], 'report_type' => $i % 2 === 0 ? 'Pre-sentence report' : 'Progress report', 'assignment_date' => now()->subDays(20)->toDateString(), 'priority' => $days < 2 ? 'Urgent' : 'Normal', 'status' => 'Active', 'operational_note' => 'Synthetic demonstration record. No real case information.']);
            if ($case->reportTasks()->exists()) {
                continue;
            }
            $hearing = $case->hearings()->create(['scheduled_date' => now()->timezone('Africa/Nairobi')->addDays($days + 3)->toDateString(), 'scheduled_time' => $i % 2 === 0 ? '09:00' : null, 'status' => 'Scheduled']);
            $task = $case->reportTasks()->create(['hearing_id' => $hearing->id, 'due_date' => now()->timezone('Africa/Nairobi')->addDays($days)->toDateString(), 'status' => ['In progress', 'Ready', 'Not started'][$i % 3]]);
            foreach (['Review assignment', 'Gather required information', 'Draft report', 'Check report', 'Submit report'] as $order => $title) {
                $task->checklistItems()->create(['title' => $title, 'sort_order' => $order, 'completed_at' => $order < $i % 4 ? now() : null]);
            }
            RecordAudit::write($owner->id, $case, 'case.created');
        }
    }
}
