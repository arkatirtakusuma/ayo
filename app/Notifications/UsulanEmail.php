<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UsulanEmail extends Notification
{
    use Queueable;

    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $kodeAyo = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->judul)
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna AYO'))
            ->line($this->pesan);

        if ($this->kodeAyo) {
            $mail->action('Lihat Usulan', url('/usulan/' . $this->kodeAyo));
        }

        return $mail->salutation('AYO — Aspirasi YOgyakarta');
    }
}