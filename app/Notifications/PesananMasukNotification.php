<?php

namespace App\Notifications;

use App\Models\Pesanan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PesananMasukNotification extends Notification
{
    use Queueable;

    public function __construct(public Pesanan $pesanan)
    {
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
        $tanggalAcara = $this->pesanan->tanggal_acara
            ? date('d M Y', strtotime($this->pesanan->tanggal_acara))
            : '-';

        return (new MailMessage)
            ->subject('Konfirmasi Pesanan #' . $this->pesanan->kode_pesanan . ' - Nala Catering')
            ->greeting('Halo, ' . $this->pesanan->nama_pemesan . '!')
            ->line('Terima kasih telah melakukan pemesanan katering di Nala Catering.')
            ->line('Berikut rincian pesanan Anda:')
            ->line('Kode Pesanan: #' . $this->pesanan->kode_pesanan)
            ->line('Menu: ' . $this->pesanan->nama_menu . ' (' . $this->pesanan->jumlah_porsi . ' Porsi)')
            ->line('Total Tagihan: ' . $this->pesanan->formatted_total)
            ->line('Tanggal Acara: ' . $tanggalAcara)
            ->line('Status Saat Ini: ' . $this->pesanan->status)
            ->action('Lihat Nota Pemesanan', route('guest.nota', $this->pesanan->kode_pesanan))
            ->line('Tim kami akan segera memverifikasi pesanan Anda.')
            ->salutation('Salam hangat, Nala Catering');
    }
}
