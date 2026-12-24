<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketCreatedNotification extends Notification
{
    public function __construct(
        public SupportTicket $ticket,
        public SupportTicketMessage $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->ticket->loadMissing('user');

        return (new MailMessage)
            ->subject('New support ticket #'.$this->ticket->id.': '.$this->ticket->subject)
            ->view('emails.ticket-created', [
                'ticket' => $this->ticket,
                'message' => $this->message,
                'url' => route('admin.tickets.show', $this->ticket),
            ]);
    }
}
