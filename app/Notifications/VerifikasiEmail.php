<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

class VerifikasiEmail extends VerifyEmailNotification
{
    /**
     * Build the verification URL with a host-independent signature.
     *
     * @param  mixed  $notifiable
     */
    protected function verificationUrl($notifiable): string
    {
        $relativeUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes((int) config('auth.verification.expire', 1440)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
            false,
        );

        $baseUrl = (string) config('app.url');

        if (! app()->runningInConsole() && app()->bound('request')) {
            $baseUrl = request()->getSchemeAndHttpHost();
        }

        return rtrim($baseUrl, '/').$relativeUrl;
    }

    /**
     * Build the branded verification email.
     *
     * @param  string  $url
     */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Email - '.config('app.name'))
            ->greeting('Halo!')
            ->line('Silakan klik tombol di bawah untuk memverifikasi alamat email Anda.')
            ->action('Verifikasi Email', $url)
            ->line('Jika Anda tidak membuat akun, tidak ada tindakan lebih lanjut yang diperlukan.')
            ->salutation('Salam, '.config('app.name'))
            ->markdown('emails.verifikasi-email');
    }
}
