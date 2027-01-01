<?php

namespace App\Notifications;

use App\Models\License;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseActivityNotification extends Notification
{
    public function __construct(
        public License $license,
        public string $event,
        public array $details = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->license->loadMissing('plan');

        return (new MailMessage)
            ->subject('OneNetly license activity: '.$this->event)
            ->view('emails.license-activity', [
                'license' => $this->license,
                'plan' => $this->license->plan,
                'event' => $this->event,
                'details' => $this->details,
                'adminUrl' => route('admin.licenses.show', $this->license),
            ]);
    }
}
