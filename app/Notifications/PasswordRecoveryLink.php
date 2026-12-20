<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class PasswordRecoveryLink extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        return rtrim(config('app.url'), '/').route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false);
    }

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Tautan pemulihan kata sandi MitraKerja')
            ->greeting('Halo,')
            ->line('Kami menerima permintaan untuk memulihkan kata sandi akun MitraKerja Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line("Tautan ini berlaku selama {$minutes} menit dan dapat digunakan sekali.")
            ->line('Jika Anda tidak meminta pemulihan, abaikan email ini.');
    }
}
