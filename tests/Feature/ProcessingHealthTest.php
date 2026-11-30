<?php

use App\Actions\ProcessingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

test('a stopped scheduler or worker is visible and triggers a direct independent alert', function () {
    Http::preventStrayRequests();
    Http::fake(['https://monitor.example.test/alert' => Http::response([], 200)]);
    config(['tracker.health_alert_url' => 'https://monitor.example.test/alert']);
    DB::table('system_health')->insert(['key' => 'scheduler', 'last_seen_at' => now()->subMinutes(10), 'status' => 'OK']);
    expect(app(ProcessingHealth::class)->report()['issues'])->toContain('scheduler heartbeat is missing or stale', 'worker heartbeat is missing or stale');
    $this->artisan('tracker:health', ['--alert' => true])->assertSuccessful();
    Http::assertSent(fn ($request) => $request->url() === 'https://monitor.example.test/alert' && $request['message'] === 'Background processing or recovery health needs attention. Sign in to review.');
});

test('missing external destination is reported instead of claiming monitoring success', function () {
    config(['tracker.health_alert_url' => null]);
    $this->artisan('tracker:health', ['--alert' => true])->assertFailed();
});
