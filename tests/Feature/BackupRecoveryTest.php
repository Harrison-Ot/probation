<?php

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

test('backup encrypts data and rejects restoring an unknown or missing snapshot', function () {
    Storage::fake('local');
    Process::preventStrayProcesses();
    Process::fake(['*pg_dump*' => 'Synthetic SQL with private fixture content']);
    $this->artisan('tracker:backup')->assertSuccessful();
    $path = Storage::disk('local')->files('backups')[0];
    $encrypted = Storage::disk('local')->get($path);
    expect($encrypted)->not->toContain('Synthetic SQL');
    $payload = json_decode(Crypt::decryptString($encrypted), true);
    expect($payload['manifest']['cases']['count'])->toBe(0);
    expect(rtrim($payload['sql']))->toBe('Synthetic SQL with private fixture content');
    $this->artisan('tracker:restore-drill', ['backup' => 'backups/missing.enc'])->assertFailed();
});
