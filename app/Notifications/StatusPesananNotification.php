<?php

namespace App\Notifications;

use App\Models\Pesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StatusPesananNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Pesanan $pesanan,
        public string $oldStatus
    ) {
    }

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
        $pesanStatus = match ($this->pesanan->status) {
            'Dikonfirmasi' => 'Pesanan Anda telah dikonfirmasi oleh admin dan masuk jadwal persiapan kami.',
            'Diproses'     => 'Pesanan Anda sedang diproses / disiapkan oleh tim dapur Nala Catering.',
            'Selesai'      => 'Pesanan Anda telah selesai. Terima kasih telah mempercayakan acara Anda kepada Nala Catering!',
            'Dibatalkan'   => 'Mohon maaf, pesanan Anda berstatus Dibatalkan. Silakan hubungi admin untuk informasi lebih lanjut.',
            default        => 'Status pesanan Anda diperbarui menjadi ' . $this->pesanan->status . '.',
        };

        return (new MailMessage)
            ->subject('Update Status Pesanan #' . $this->pesanan->kode_pesanan . ' (' . $this->pesanan->status . ')')
            ->greeting('Halo, ' . $this->pesanan->nama_pemesan . '!')
            ->line('Status pesanan katering Anda di Nala Catering telah diperbarui oleh Admin.')
            ->line('Kode Pesanan: #' . $this->pesanan->kode_pesanan)
            ->line('Menu: ' . $this->pesanan->nama_menu . ' (' . $this->pesanan->jumlah_porsi . ' Porsi)')
            ->line('Perubahan Status: ' . $this->oldStatus . ' -> ' . $this->pesanan->status)
            ->line($pesanStatus)
            ->action('Lihat Detail Nota', route('guest.nota', $this->pesanan->kode_pesanan))
            ->salutation('Salam hangat, Nala Catering');
    }
}
