<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The user seeder is local/test only. Use tracker:owner to provision the production owner.');
        }

        $created = DB::transaction(function (): bool {
            DB::statement('LOCK TABLE users IN EXCLUSIVE MODE');

            if (User::exists()) {
                return false;
            }

            $password = Str::password(24);
            $user = User::factory()->create([
                'name' => 'Demo Officer',
                'email' => 'owner@example.test',
                'password' => $password,
                'is_owner' => true,
            ]);

            $saved = Storage::disk('local')->put('user-credentials.txt', "Local demonstration only.\nEmail: {$user->email}\nPassword: {$password}\nSign in with your email and password. MFA is required only when enabled.\n");

            if (! $saved) {
                throw new RuntimeException('Could not save the generated credentials to private storage.');
            }

            return true;
        });

        $this->command?->info($created
            ? 'Owner seeded. Credentials: storage/app/private/user-credentials.txt. MFA follows the application configuration.'
            : 'An account already exists; its credentials were preserved.');
    }
}
