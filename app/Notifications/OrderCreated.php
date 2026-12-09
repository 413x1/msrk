<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\User;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderCreated extends Notification implements ShouldQueue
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
        $o = $this->order->loadMissing('product', 'bankAccount');

        return (new MailMessage)
            ->subject('Instruksi pembayaran '.$o->invoice_number)
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Pesanan '.$o->product->title.' sudah dibuat.')
            ->line('Silakan transfer '.Format::rupiah($o->amount).' ke '.$o->bankAccount->bank_name.' '.$o->bankAccount->account_number.' a.n. '.$o->bankAccount->holder_name.'.')
            ->line('Unggah bukti transfer sebelum '.Format::dateTime($o->expires_at).'. Lewat dari itu pesanan kedaluwarsa.')
            ->action('Unggah bukti transfer', route('orders.show', $o));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'message' => 'Pesanan '.$this->order->invoice_number.' dibuat. Unggah bukti transfer dalam 1 jam.',
            'url' => route('orders.show', $this->order, false),
        ];
    }
}
