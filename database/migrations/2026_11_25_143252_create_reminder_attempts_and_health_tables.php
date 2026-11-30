<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reminder_event_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('attempt');
            $table->string('category', 40);
            $table->timestamp('attempted_at');
        });
        Schema::create('system_health', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('status', 40)->default('Unknown');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_health');
        Schema::dropIfExists('reminder_attempts');
    }
};
