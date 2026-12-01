<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Invitation $invitation
    ) {
        $this->tries = 3;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $expiredAt = $this->invitation->expired_at?->format('d M Y') ?? '-';

        $message = new MailMessage;
        $message->subject('Undangan Anda akan segera berakhir');
        $message->line('Undangan untuk '.$this->invitation->groom_name.' & '.$this->invitation->bride_name.' akan berakhir pada '.$expiredAt.'.');
        $message->line('Perpanjang masa aktifnya bila acara masih berlangsung.');
        $message->action('Perpanjang undangan', config('app.url').'/invitation/edit');

        return $message;
    }
}
