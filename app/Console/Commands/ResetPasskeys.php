<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Email;
use Illuminate\Console\Command;

/**
 * Recovery when every passkey of an account is lost (the admin area needs
 * one). Afterwards a magic-link sign-in may set up a new passkey. Only on the
 * server, e.g. in the Coolify terminal.
 */
class ResetPasskeys extends Command
{
    protected $signature = 'account:reset-passkeys {email : Email address of the account}';

    protected $description = 'Delete all passkeys of an account so a new one can be set up after a magic-link sign-in';

    public function handle(): int
    {
        $user = User::query()->where('email', Email::normalize((string) $this->argument('email')))->first();

        if ($user === null) {
            $this->error('No account with this email address.');

            return self::FAILURE;
        }

        $count = $user->passkeys()->count();

        if ($count === 0) {
            $this->info('The account has no passkeys.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Delete {$count} passkey(s) of this account?")) {
            return self::FAILURE;
        }

        $user->passkeys()->delete();
        $this->info('Passkeys deleted. Sign in with a magic link and set up a new passkey.');

        return self::SUCCESS;
    }
}
