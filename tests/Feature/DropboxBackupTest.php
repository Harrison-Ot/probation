<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    config(['services.dropbox' => [
        'app_key' => 'test-key',
        'app_secret' => 'test-secret',
        'refresh_token' => 'test-refresh',
    ]]);
});

test('backup uploads only the encrypted snapshot using a refreshed Dropbox token', function () {
    Storage::fake('local');
    Process::preventStrayProcesses();
    Process::fake(['*pg_dump*' => 'Private synthetic SQL']);
    Http::preventStrayRequests();
    $uploaded = null;
    Http::fake([
        'https://api.dropbox.com/oauth2/token' => Http::response(['access_token' => 'test-access']),
        'https://content.dropboxapi.com/2/files/upload' => function (Request $request) use (&$uploaded) {
            $arguments = json_decode($request->header('Dropbox-API-Arg')[0], true);
            $uploaded = $request->body();

            return Http::response(['name' => basename($arguments['path']), 'size' => strlen($uploaded)]);
        },
    ]);

    $this->artisan('tracker:backup', ['--dropbox' => true])->assertSuccessful();

    $path = Storage::disk('local')->files('backups')[0];
    $encrypted = Storage::disk('local')->get($path);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.dropbox.com/oauth2/token'
        && $request['grant_type'] === 'refresh_token'
        && $request['refresh_token'] === 'test-refresh'
        && $request['client_id'] === 'test-key'
        && $request['client_secret'] === 'test-secret');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://content.dropboxapi.com/2/files/upload'
        && $request->hasHeader('Authorization', 'Bearer test-access')
        && json_decode($request->header('Dropbox-API-Arg')[0], true)['path'] === '/'.basename($path));
    expect($uploaded)->toBe($encrypted);
    expect($encrypted)->not->toContain('Private synthetic SQL');
    expect(json_decode(Crypt::decryptString($encrypted), true)['sql'])->toContain('Private synthetic SQL');
    $this->assertDatabaseMissing('system_health', ['key' => 'backup']);
});

test('upload can be retried using the same encrypted backup without creating a snapshot', function () {
    Storage::fake('local');
    $path = 'backups/tracker-retry.enc';
    Storage::disk('local')->put($path, 'encrypted-fixture');
    Process::preventStrayProcesses();
    Http::preventStrayRequests();
    Http::fake([
        'https://api.dropbox.com/oauth2/token' => Http::response(['access_token' => 'test-access']),
        'https://content.dropboxapi.com/2/files/upload' => Http::response(['name' => 'tracker-retry.enc', 'size' => 17]),
    ]);

    $this->artisan('tracker:dropbox-upload', ['backup' => $path])->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->url() === 'https://content.dropboxapi.com/2/files/upload'
        && json_decode($request->header('Dropbox-API-Arg')[0], true)['mode'] === 'overwrite');
    Process::assertNothingRan();
    expect(Storage::disk('local')->get($path))->toBe('encrypted-fixture');
});

test('Dropbox failures return failure and retain the newly created local backup', function (string $failure) {
    Storage::fake('local');
    Process::preventStrayProcesses();
    Process::fake(['*pg_dump*' => 'Synthetic SQL']);
    Http::preventStrayRequests();
    Http::fake([
        'https://api.dropbox.com/oauth2/token' => $failure === 'authorization'
            ? Http::response(['error' => 'invalid_grant'], 400)
            : ($failure === 'connection' ? Http::failedConnection() : Http::response(['access_token' => 'test-access'])),
        'https://content.dropboxapi.com/2/files/upload' => $failure === 'metadata'
            ? Http::response(['name' => 'wrong.enc', 'size' => 1])
            : Http::response(['error_summary' => 'insufficient_space'], 409),
    ]);

    $this->artisan('tracker:backup', ['--dropbox' => true])->assertFailed();

    expect(Storage::disk('local')->files('backups'))->toHaveCount(1);
    $this->assertDatabaseHas('system_health', ['key' => 'backup_created', 'status' => 'Local only']);
    $this->assertDatabaseMissing('system_health', ['key' => 'backup']);
    if (in_array($failure, ['authorization', 'connection'], true)) {
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/files/upload'));
    } else {
        Http::assertSentCount(2);
    }
})->with(['authorization', 'connection', 'upload', 'metadata']);

test('upload refuses missing credentials and paths outside encrypted tracker backups', function (string $path, bool $credentials) {
    Storage::fake('local');
    Storage::disk('local')->put('.env', 'private-secret');
    Storage::disk('local')->put('backups/tracker-empty.enc', '');
    Http::preventStrayRequests();
    Http::fake();
    if (! $credentials) {
        config(['services.dropbox.refresh_token' => null]);
    }

    $this->artisan('tracker:dropbox-upload', ['backup' => $path])->assertFailed();

    Http::assertNothingSent();
})->with([
    ['backups/tracker-missing.enc', true],
    ['backups/../.env', true],
    ['.env', true],
    ['backups/tracker-empty.enc', true],
    ['backups/tracker-missing.enc', false],
]);
