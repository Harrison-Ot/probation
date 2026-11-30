<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('tracker:owner {email} {--name=Owner}')]
#[Description('Provision the only owner using a hidden password prompt')]
class ProvisionOwner extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (User::exists()) {
            $this->error('An account already exists. Additional accounts are not permitted.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Run interactively so the password can be entered securely.');

            return self::FAILURE;
        }

        $data = ['email' => strtolower($this->argument('email')), 'name' => $this->option('name'), 'password' => $this->secret('Owner password (12+ characters)')];
        $validator = Validator::make($data, ['email' => ['required', 'email', 'max:255'], 'name' => ['required', 'string', 'max:100'], 'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($data): User {
            DB::statement('LOCK TABLE users IN EXCLUSIVE MODE');
            abort_if(User::exists(), 409, 'An owner already exists.');
            $user = new User($data);
            $user->is_owner = true;
            $user->save();

            return $user;
        });
        $user->sendEmailVerificationNotification();
        $this->info('Owner created. Verify the email, sign in, and configure MFA before accessing cases.');

        return self::SUCCESS;
    }
}
