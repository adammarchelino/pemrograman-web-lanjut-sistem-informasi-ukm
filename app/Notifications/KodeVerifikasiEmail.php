<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KodeVerifikasiEmail extends Notification
{
    use Queueable;

    public function __construct(public string $kode) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $nama = $notifiable instanceof User ? $notifiable->name : 'Pengguna SIP-UKM';

        return (new MailMessage)
            ->subject('Kode verifikasi akun SIP-UKM')
            ->greeting('Halo '.$nama.',')
            ->line('Masukkan kode berikut untuk memverifikasi alamat email akun SIP-UKM kamu:')
            ->line('**'.$this->kode.'**')
            ->line('Kode berlaku '.User::KODE_VERIFIKASI_BERLAKU_MENIT.' menit dan hanya dapat dipakai satu kali.')
            ->line('Jika kamu tidak merasa mendaftar akun SIP-UKM, abaikan email ini.')
            ->salutation('SIP-UKM Politeknik Negeri Banyuwangi');
    }
}
