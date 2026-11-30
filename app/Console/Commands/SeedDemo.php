<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\CaseRecordSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

#[Signature('tracker:demo')]
#[Description('Create a synthetic local-only demo owner and examples when no account exists')]
class SeedDemo extends Command
{
    public function handle(): int
    {
        if (! app()->isLocal() || User::exists()) {
            $this->error('Demo setup requires a local environment with no existing users.');

            return self::FAILURE;
        }
        $password = Str::password(24);
        $recovery = Str::random(20);
        DB::transaction(function () use ($password, $recovery): void {
            DB::statement('LOCK TABLE users IN EXCLUSIVE MODE');
            abort_if(User::exists(), 409);
            $owner = new User(['name' => 'Demo Officer', 'email' => 'owner@example.test', 'password' => $password]);
            $owner->is_owner = true;
            $owner->email_verified_at = now();
            $owner->two_factor_secret = encrypt(app(TwoFactorAuthenticationProvider::class)->generateSecretKey());
            $owner->two_factor_recovery_codes = encrypt(json_encode([$recovery]));
            $owner->two_factor_confirmed_at = now();
            $owner->save();
            $this->call('db:seed', ['--class' => CaseRecordSeeder::class, '--no-interaction' => true]);
        });
        Storage::disk('local')->put('demo-credentials.txt', "Synthetic local demonstration only.\nEmail: owner@example.test\nPassword: {$password}\nOne-use MFA recovery code: {$recovery}\n");
        $this->info('Synthetic workspace created. Credentials are in storage/app/private/demo-credentials.txt.');

        return self::SUCCESS;
    }
}
