<?php

use App\Models\AuditEvent;
use App\Models\CaseRecord;
use App\Models\Hearing;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('a case reference is unique per owner and history prevents deletion', function () {
    $case = CaseRecord::factory()->create();
    expect(fn () => DB::transaction(fn () => CaseRecord::factory()->create(['owner_id' => $case->owner_id, 'reference' => $case->reference])))->toThrow(QueryException::class);
    Hearing::factory()->create(['case_id' => $case->id]);
    expect(fn () => DB::transaction(fn () => $case->delete()))->toThrow(QueryException::class);
});

test('case notes are encrypted and audit history cannot be edited', function () {
    $case = CaseRecord::factory()->create(['operational_note' => 'Synthetic note']);
    expect(DB::table('cases')->where('id', $case->id)->value('operational_note'))->not->toContain('Synthetic note');
    expect($case->fresh()->operational_note)->toBe('Synthetic note');
    $event = AuditEvent::factory()->create(['case_id' => $case->id]);
    expect(fn () => $event->update(['event_type' => 'overwritten']))->toThrow(LogicException::class);
});

test('tracker schema can roll back and migrate on an isolated database', function () {
    $migration = require database_path('migrations/2026_11_25_140443_create_tracker_tables.php');
    $reliability = require collect(glob(database_path('migrations/*create_reminder_attempts_and_health_tables.php')))->first();
    $reliability->down();
    $migration->down();
    expect(Schema::hasTable('cases'))->toBeFalse();
    $migration->up();
    $reliability->up();
    $case = CaseRecord::factory()->create();
    $this->assertModelExists($case);
});
