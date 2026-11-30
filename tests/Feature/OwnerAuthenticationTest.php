<?php

use App\Models\User;
use PragmaRX\Google2FA\Google2FA;

test('public account registration is unavailable', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', ['email' => 'stranger@example.com'])->assertNotFound();
});

test('non owner cannot log in', function () {
    $user = User::factory()->create(['is_owner' => false]);
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('owner login requires a valid second factor', function () {
    config(['fortify.mfa_enabled' => true]);
    $user = User::factory()->withMfa()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    $this->post(route('two-factor.login.store'), ['code' => 'invalid'])->assertSessionHasErrors('code');
    $this->assertGuest();
    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));
    $this->post(route('two-factor.login.store'), ['code' => $code])->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
});

test('recovery code is consumed after use', function () {
    config(['fortify.mfa_enabled' => true]);
    $user = User::factory()->withMfa()->create();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'synthetic-recovery-code'])->assertRedirect(route('dashboard', absolute: false));
    expect($user->fresh()->recoveryCodes())->not->toContain('synthetic-recovery-code');
    $this->post(route('logout'));
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->post(route('two-factor.login.store'), ['recovery_code' => 'synthetic-recovery-code'])->assertSessionHasErrors('recovery_code');
    $this->assertGuest();
});

test('provisioning refuses an additional owner', function () {
    User::factory()->create();
    $this->artisan('tracker:owner', ['email' => 'second@example.com'])->assertFailed();
    expect(User::count())->toBe(1);
});

test('MFA disabled allows password login with a saved authenticator', function () {
    config(['fortify.mfa_enabled' => false]);
    $owner = User::factory()->withMfa()->create();
    $secret = $owner->two_factor_secret;

    $this->post(route('login.store'), ['email' => $owner->email, 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($owner);
    $this->get(route('dashboard'))->assertOk();
    expect($owner->fresh()->two_factor_secret)->toBe($secret);
});

test('MFA disabled allows a verified owner without an authenticator to access cases', function () {
    config(['fortify.mfa_enabled' => false]);
    $owner = User::factory()->create();

    $this->actingAs($owner)->get(route('cases.index'))->assertOk();
});
