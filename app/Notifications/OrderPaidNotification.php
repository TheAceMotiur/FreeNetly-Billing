<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaidNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing('plan', 'license');

        return (new MailMessage)
            ->subject('Your FreeNetly license is ready ('.$this->order->order_number.')')
            ->view('emails.order-paid', [
                'order' => $this->order,
                'plan' => $this->order->plan,
                'license' => $this->order->license,
                'orderUrl' => route('orders.show', $this->order->order_number),
                'accountUrl' => route('account.index'),
                'installUrl' => route('docs.show', 'install'),
            ]);
    }
}
