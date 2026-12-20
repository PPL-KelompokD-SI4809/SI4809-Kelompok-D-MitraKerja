<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\PasswordRecoveryLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

class PasswordRecovery
{
    public function sendLink(string $email): void
    {
        DB::transaction(function () use ($email): void {
            $user = $this->eligibleAccount($email)->lockForUpdate()->first();

            if ($user !== null) {
                Password::broker('users')->sendResetLink(
                    ['email' => $user->email, 'role' => UserRole::values()],
                    fn (User $account, string $token) => $account->notify(new PasswordRecoveryLink($token)),
                );
            }
        });
    }

    /** @return Builder<User> */
    private function eligibleAccount(string $email): Builder
    {
        return User::query()->where('email', $email)->whereIn('role', UserRole::values());
    }
}
