<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('reference', 80);
            $table->string('court_label', 150);
            $table->string('report_type', 80);
            $table->date('assignment_date');
            $table->enum('status', ['Active', 'Closed'])->default('Active');
            $table->enum('priority', ['Normal', 'High', 'Urgent'])->default('Normal');
            $table->text('operational_note')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->unique(['owner_id', 'reference']);
            $table->index(['owner_id', 'archived_at']);
        });
        Schema::create('hearings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->restrictOnDelete();
            $table->date('scheduled_date')->index();
            $table->time('scheduled_time')->nullable();
            $table->enum('status', ['Scheduled', 'Adjourned', 'Completed', 'Cancelled'])->default('Scheduled');
            $table->text('outcome_note')->nullable();
            $table->foreignId('supersedes_hearing_id')->nullable()->constrained('hearings')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('report_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->restrictOnDelete();
            $table->foreignId('hearing_id')->nullable()->constrained('hearings')->restrictOnDelete();
            $table->date('due_date')->index();
            $table->enum('status', ['Not started', 'In progress', 'Ready', 'Submitted'])->default('Not started');
            $table->timestamp('submitted_at')->nullable();
            $table->string('submission_method', 100)->nullable();
            $table->timestamps();
        });
        Schema::create('checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_task_id')->constrained()->restrictOnDelete();
            $table->string('title', 150);
            $table->timestamp('completed_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('reminder_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('case_id')->constrained('cases')->restrictOnDelete();
            $table->enum('subject_type', ['report', 'hearing']);
            $table->unsignedBigInteger('subject_id');
            $table->string('rule_key', 50);
            $table->date('target_date');
            $table->enum('channel', ['in_app', 'email']);
            $table->timestamp('scheduled_at')->index();
            $table->enum('status', ['Pending', 'Sent', 'Cancelled', 'Failed'])->default('Pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('failure_category', 80)->nullable();
            $table->timestamps();
            $table->unique(['subject_type', 'subject_id', 'rule_key', 'target_date', 'channel'], 'reminder_event_identity');
            $table->index(['status', 'scheduled_at']);
        });
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('case_id')->nullable()->constrained('cases')->restrictOnDelete();
            $table->string('event_type', 80);
            $table->string('changed_field', 80)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at')->index();
        });
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->time('preferred_time')->default('08:00');
            $table->json('report_offsets');
            $table->json('hearing_offsets');
            $table->time('quiet_start')->default('20:00');
            $table->time('quiet_end')->default('07:00');
            $table->boolean('email_enabled')->default(false);
            $table->string('verified_destination')->nullable();
            $table->unsignedSmallInteger('snooze_hours')->default(24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'audit_events', 'reminder_events', 'checklist_items', 'report_tasks', 'hearings', 'cases'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
