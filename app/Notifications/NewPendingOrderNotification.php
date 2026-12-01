<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewPendingOrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Order $order
    ) {
        $this->tries = 3;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $amount = number_format((float) $this->order->amount, 0, ',', '.');

        $message = new MailMessage;
        $message->subject('Order pending baru #'.$this->order->id);
        $message->line('Ada order pending menunggu konfirmasi pembayaran manual.');
        $message->line('Nominal: Rp '.$amount);
        $message->action('Tinjau order', config('app.url').'/admin/orders');

        return $message;
    }
}
