<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewRsvpNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
        public Rsvp $rsvp
    ) {
        $this->tries = 3;
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $attendanceLabel = match ($this->rsvp->attendance) {
            'hadir' => 'Hadir',
            'tidak_hadir' => 'Tidak hadir',
            default => 'Ragu',
        };

        $message = new MailMessage;
        $message->subject('RSVP baru untuk undangan '.$this->invitation->groom_name.' & '.$this->invitation->bride_name);
        $message->line($this->rsvp->name.' mengisi RSVP: '.$attendanceLabel.'.');
        $message->line('Jumlah tamu: '.($this->rsvp->guests ?? 1));

        if ($this->rsvp->message) {
            $message->line('Ucapan: "'.$this->rsvp->message.'"');
        }

        $message->action('Lihat semua RSVP', config('app.url').'/invitation/rsvps');

        return $message;
    }
}
