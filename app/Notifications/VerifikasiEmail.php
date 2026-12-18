<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifikasiEmail extends Notification
{
    public function __construct(
        public readonly string $kode,
        public readonly int $berlakuDetik = 60,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $menitBerlaku = max(1, (int) ceil($this->berlakuDetik / 60));

        return (new MailMessage)
            ->subject('Kode Verifikasi Email - '.config('app.name'))
            ->greeting('Halo!')
            ->line('Gunakan kode verifikasi berikut untuk memverifikasi alamat email Anda.')
            ->line('Kode ini berlaku selama '.$menitBerlaku.' menit.')
            ->line('Jangan bagikan kode ini kepada siapa pun.')
            ->line('Jika Anda tidak merasa membuat akun, abaikan email ini.')
            ->salutation('Salam, '.config('app.name'))
            ->markdown('emails.verifikasi-email', [
                'kode' => $this->kode,
                'menitBerlaku' => $menitBerlaku,
            ]);
    }
}
