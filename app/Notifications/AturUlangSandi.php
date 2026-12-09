<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Notifications\Messages\MailMessage;

class AturUlangSandi extends ResetPasswordNotification
{
    /**
     * Build the branded password reset email.
     *
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        $menitBerlaku = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60,
        );

        return (new MailMessage)
            ->subject('Reset Password - '.config('app.name'))
            ->greeting('Halo!')
            ->line('Kami menerima permintaan reset password untuk akun Anda.')
            ->action('Reset Password', $url)
            ->line('Tautan ini berlaku selama '.$menitBerlaku.' menit.')
            ->line('Jika Anda tidak meminta reset password, abaikan email ini.')
            ->salutation('Salam, '.config('app.name'))
            ->markdown('emails.atur-ulang-sandi');
    }
}
