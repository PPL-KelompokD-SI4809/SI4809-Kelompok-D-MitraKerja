<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\PasswordRecoveryLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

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

    public function hasValidToken(string $email, #[\SensitiveParameter] string $token): bool
    {
        $user = $this->eligibleAccount($email)->first();

        return $user !== null && Password::broker('users')->tokenExists($user, $token);
    }

    public function reset(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): bool
    {
        // Serialize token consumption and password updates for the same account.
        return DB::transaction(function () use ($email, $token, $password): bool {
            $user = $this->eligibleAccount($email)->lockForUpdate()->first();
            if ($user === null) {
                return false;
            }

            $status = Password::broker('users')->reset([
                'email' => $user->email,
                'role' => UserRole::values(),
                'token' => $token,
                'password' => $password,
            ], function (User $account, #[\SensitiveParameter] string $newPassword): void {
                $account->forceFill(['password' => Hash::make($newPassword)])
                    ->setRememberToken(Str::random(60));
                $account->saveOrFail();

                DB::afterCommit(fn () => event(new PasswordReset($account)));
            });

            return $status === Password::PASSWORD_RESET;
        }, 3);
    }

    /** @return Builder<User> */
    private function eligibleAccount(string $email): Builder
    {
        return User::query()->where('email', $email)->whereIn('role', UserRole::values());
    }
}
