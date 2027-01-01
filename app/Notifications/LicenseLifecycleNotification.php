<?php

namespace App\Notifications;

use App\Models\License;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LicenseLifecycleNotification extends Notification
{
    public function __construct(
        public License $license,
        public string $type,
        public array $extra = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->license->loadMissing('plan', 'order');

        $subject = match ($this->type) {
            'expiry_7' => 'Your OneNetly license ends in 7 days',
            'expiry_3' => 'Your OneNetly license ends in 3 days',
            'expiry_1' => 'Your OneNetly license ends in 1 day',
            'expired' => 'Your OneNetly license has expired',
            'payment_failed' => 'Your OneNetly payment did not go through',
            default => 'OneNetly license notice',
        };

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.license-lifecycle', [
                'license' => $this->license,
                'plan' => $this->license->plan,
                'type' => $this->type,
                'extra' => $this->extra,
                'billingUrl' => route('account.billing'),
                'pricingUrl' => route('pricing'),
            ]);
    }
}
