<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeUser extends Notification
{
    use Queueable;

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Selamat Datang, ' . $notifiable->name . '!')
            ->greeting('Halo, ' . $notifiable->name . '!')
            ->line('Akun Anda berhasil dibuat pada Nala Catering.')
            ->line('Berikut informasi akun Anda:')
            ->line('Nama: ' . $notifiable->name)
            ->line('Email: ' . $notifiable->email)
            ->line('Role: ' . ($notifiable->role ?? 'Pelanggan'))
            ->action('Login ke Nala Catering', route('login'))
            ->line('Silakan login menggunakan alamat email tersebut.')
            ->salutation('Salam, Nala Catering');
    }
}
