<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

test('case workspace requires verified owner with confirmed MFA', function () {
    config(['fortify.mfa_enabled' => true]);
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    $user->forceFill(['email_verified_at' => now()])->save();
    $this->get(route('dashboard'))->assertRedirect(route('mfa.edit'));
});

test('non owner is denied settings access', function () {
    $user = User::factory()->create(['is_owner' => false]);
    $this->actingAs($user)->get(route('profile.edit'))->assertForbidden();
});

test('responses enforce private caching and nonce based script security', function () {
    $response = $this->get(route('login'));
    $response->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
    $response->assertSee('nonce=', false);
});

test('revoking devices deletes only this owners other sessions', function () {
    $user = User::factory()->create();
    $other = User::factory()->create(['is_owner' => false]);
    foreach ([$user, $other] as $account) {
        DB::table('sessions')->insert(['id' => 'session-'.$account->id, 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
    }
    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->delete(route('sessions.destroy'), ['password' => 'password'])->assertRedirect();
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertDatabaseHas('sessions', ['user_id' => $other->id]);
});

test('private local credentials and backup paths are not served over HTTP', function () {
    $this->get('/storage/demo-credentials.txt')->assertNotFound();
    $this->get('/storage/backups/example.enc')->assertNotFound();
});
