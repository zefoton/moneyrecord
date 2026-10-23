<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Creates or promotes the owner (superadmin) account.
 *
 * The superadmin cannot be deleted, suspended, or demoted through the UI, so
 * this command is the only way to recover access if it is ever lost.
 */
class MakeSuperAdmin extends Command
{
    protected $signature = 'moneyrecord:make-superadmin
        {email : Email of the account}
        {--password= : Set a new password (otherwise it is left unchanged)}
        {--name= : Full name, if the account has to be created}
        {--username= : Specific username, if creating a new account}';

    protected $description = 'Create or promote a superadmin (owner) account';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->components->error("Email tidak valid: {$email}");

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user === null) {
            $username = $this->option('username') ?: $this->uniqueUsername($email);
            $password = $this->option('password');

            if (blank($password)) {
                $this->components->error('Akun belum ada. Wajib menentukan --password.');

                return self::FAILURE;
            }

            $user = new User;
            $user->email = $email;
            $user->username = $username;
            $user->nama_lengkap = $this->option('name') ?: explode('@', $email)[0];
            $user->password = $password;
            $user->email_verified_at = now();
            $user->onboarding_completed_at = now();
        } elseif (filled($this->option('password'))) {
            $user->password = $this->option('password');
            $this->components->info('Password diperbarui.');
        }

        $user->role = UserRole::SuperAdmin;
        $user->is_suspended = false;
        $user->suspension_reason = null;
        $user->suspended_until = null;
        $user->banned_at = null;
        $user->banned_reason = null;
        $user->save();

        $this->components->info('Super admin siap:');
        $this->components->twoColumnDetail('  email', $user->email);
        $this->components->twoColumnDetail('  username', $user->username);
        $this->components->twoColumnDetail('  role', $user->roleEnum()->label());
        $this->newLine();
        $this->components->warn('Akun ini tidak bisa dihapus, dinonaktifkan, atau diturunkan.');
        $this->components->info('Masuk ke panel admin di /admin');

        return self::SUCCESS;
    }

    private function uniqueUsername(string $email): string
    {
        $base = \Illuminate\Support\Str::slug(explode('@', $email)[0]) ?: 'admin';
        $username = substr($base, 0, 45);
        $i = 1;

        while (User::where('username', $username)->exists()) {
            $username = substr($base, 0, 42).'-'.(++$i);
        }

        return $username;
    }
}
