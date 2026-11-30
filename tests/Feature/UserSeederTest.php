<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

test('database seeding creates one local owner with privately saved credentials and MFA still required', function () {
    config(['fortify.mfa_enabled' => true]);
    Storage::fake('local');

    $this->seed(DatabaseSeeder::class);

    $owner = User::sole();
    expect($owner->email)->toBe('owner@example.test');
    expect($owner->is_owner)->toBeTrue();
    expect($owner->email_verified_at)->not->toBeNull();
    expect($owner->two_factor_confirmed_at)->toBeNull();
    $credentials = Storage::disk('local')->get('user-credentials.txt');
    preg_match('/^Password: (.+)$/m', $credentials, $matches);
    expect(Hash::check($matches[1], $owner->password))->toBeTrue();
    $this->actingAs($owner)->get(route('dashboard'))->assertRedirect(route('mfa.edit'));
});

test('rerunning the user seeder preserves the existing account password and MFA', function () {
    Storage::fake('local');
    $owner = User::factory()->withMfa()->create(['email' => 'existing@example.test']);
    $passwordHash = $owner->password;
    $secret = $owner->two_factor_secret;

    $this->seed(UserSeeder::class);
    $this->seed(UserSeeder::class);

    expect(User::count())->toBe(1);
    expect($owner->fresh()->email)->toBe('existing@example.test');
    expect($owner->fresh()->password)->toBe($passwordHash);
    expect($owner->fresh()->two_factor_secret)->toBe($secret);
    Storage::disk('local')->assertMissing('user-credentials.txt');
});

test('user seeding refuses production', function () {
    $this->app->instance('env', 'production');

    expect(fn () => app(UserSeeder::class)->run())->toThrow(RuntimeException::class, 'The user seeder is local/test only.');
    $this->assertDatabaseCount('users', 0);
});
