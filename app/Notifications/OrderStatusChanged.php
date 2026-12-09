<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use App\Support\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Order $order) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $o = $this->order->loadMissing('product');
        $mail = (new MailMessage)->greeting('Halo '.$notifiable->name.',');

        if ($o->status === OrderStatus::Diverifikasi) {
            return $mail->subject('Pembayaran diverifikasi '.$o->invoice_number)
                ->line('Pembayaran untuk '.$o->product->title.' sudah diverifikasi. Akses Anda sudah aktif.')
                ->line('Invoice terlampir.')
                ->action('Mulai belajar', route('dashboard'))
                ->attachData(Invoice::pdf($o), $o->invoice_number.'.pdf', ['mime' => 'application/pdf']);
        }

        return $mail->subject('Pembayaran ditolak '.$o->invoice_number)
            ->line('Bukti pembayaran untuk '.$o->product->title.' ditolak.')
            ->line('Catatan admin: '.($o->reject_note ?: '-'))
            ->action('Lihat pesanan', route('orders.show', $o));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Pesanan '.$this->order->invoice_number.' '.strtolower($this->order->status->label()).'.',
            'url' => route('orders.show', $this->order, false),
        ];
    }
}
