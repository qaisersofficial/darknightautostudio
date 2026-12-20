<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates a staff account, or gets a locked-out one back in. Run it from a PC
 * against the live database, because the host has no shell. The password is only
 * ever typed, hidden: it can't be passed as an option, where it would be logged.
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create a staff account for /admin, or reset its password and two-factor login';

    public function handle(): int
    {
        $email = mb_strtolower(trim(text('Email address', required: true)));

        if (Validator::make(['email' => $email], ['email' => ['email:rfc', 'max:254']])->fails()) {
            $this->components->error('That is not an email address.');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        if ($user !== null && ! confirm('This account exists. Set a new password and turn off its two-factor login?', default: false)) {
            $this->components->info('Nothing changed.');

            return self::SUCCESS;
        }

        $name = $user !== null ? $user->name : trim(text('Name', required: true));
        $password = password('Password (at least '.User::PASSWORD_LENGTH.' characters)', required: true);

        if (mb_strlen($password) < User::PASSWORD_LENGTH) {
            $this->components->error('Use at least '.User::PASSWORD_LENGTH.' characters.');

            return self::FAILURE;
        }

        if ($password !== password('The same password again', required: true)) {
            $this->components->error('The two passwords differ. Nothing changed.');

            return self::FAILURE;
        }

        $user ??= new User(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password]);
        $user->app_authentication_secret = null;
        $user->app_authentication_recovery_codes = null;
        $user->remember_token = null;
        $user->save();

        $this->components->info('Saved. Sign in at /admin, where you will set up two-factor login.');

        return self::SUCCESS;
    }
}
