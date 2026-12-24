<?php

namespace App\Notifications;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketReplyNotification extends Notification
{
    public function __construct(
        public SupportTicket $ticket,
        public SupportTicketMessage $message,
        public bool $toAdmin,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->ticket->loadMissing('user');

        $prefix = $this->toAdmin ? 'New customer reply' : 'Support replied';

        return (new MailMessage)
            ->subject($prefix.' on ticket #'.$this->ticket->id.': '.$this->ticket->subject)
            ->view('emails.ticket-reply', [
                'ticket' => $this->ticket,
                'message' => $this->message,
                'toAdmin' => $this->toAdmin,
                'url' => $this->toAdmin
                    ? route('admin.tickets.show', $this->ticket)
                    : route('account.tickets.show', $this->ticket),
            ]);
    }
}
