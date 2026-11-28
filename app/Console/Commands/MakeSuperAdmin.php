<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

final class MakeSuperAdmin extends Command
{
    protected $signature = 'kada:make-super-admin {email} {--name=} {--password=}';

    protected $description = 'Create a platform admin, or promote an existing user to one';

    public function handle(): int
    {
        $email = Str::lower($this->argument('email'));
        $user = User::whereRaw('lower(email) = ?', [$email])->first();

        if ($user === null) {
            $password = $this->option('password') ?: $this->secret('Password for the new account');
            if (strlen((string) $password) < 8) {
                $this->error('The password must be at least 8 characters.');

                return self::FAILURE;
            }

            $user = User::create([
                'name' => $this->option('name') ?: Str::before($email, '@'),
                'email' => $email,
                'password' => $password,
            ]);
        }

        $user->forceFill(['is_super_admin' => true])->save();
        $this->info("{$user->email} is now a platform admin.");

        return self::SUCCESS;
    }
}
