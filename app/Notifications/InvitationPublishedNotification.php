<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public ?string $shareUrl = null
    ) {
        $this->tries = 3;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = new MailMessage;
        $message->subject('Undangan Anda sudah dipublikasikan');
        $message->line('Undangan untuk '.$this->invitation->groom_name.' & '.$this->invitation->bride_name.' sudah bisa dibuka oleh tamu.');

        if ($this->shareUrl) {
            $message->action('Buka undangan', $this->shareUrl);
        }

        $message->line('Kelola undangan di dashboard Anda kapan saja.');

        return $message;
    }
}
