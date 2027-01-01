<?php

namespace App\Services;

use App\Http\Controllers\PageController;
use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\License;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Notifications\ForumReplyNotification;
use App\Notifications\LicenseActivityNotification;
use App\Notifications\LicenseLifecycleNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\TestEmailNotification;
use App\Notifications\TicketCreatedNotification;
use App\Notifications\TicketReplyNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function adminAddress(): string
    {
        $email = trim((string) config('billing.notification_email'));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $email;
        }

        return PageController::SUPPORT_EMAIL;
    }

    public function orderPaid(Order $order): void
    {
        $order->loadMissing('plan', 'license');

        $email = strtolower(trim((string) $order->customer_email));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new OrderPaidNotification($order)));
    }

    public function ticketCreated(SupportTicket $ticket, SupportTicketMessage $message): void
    {
        $ticket->loadMissing('user');

        $this->safe(fn () => Notification::route('mail', $this->adminAddress())
            ->notify(new TicketCreatedNotification($ticket, $message)));
    }

    public function ticketReply(SupportTicket $ticket, SupportTicketMessage $message, bool $toAdmin): void
    {
        $ticket->loadMissing('user');

        $email = $toAdmin
            ? $this->adminAddress()
            : strtolower(trim((string) ($ticket->user?->email ?? '')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new TicketReplyNotification($ticket, $message, $toAdmin)));
    }

    public function forumReply(ForumThread $thread, ForumReply $reply): void
    {
        if ($reply->user_id === $thread->user_id) {
            return;
        }

        $thread->loadMissing('user');

        $email = strtolower(trim((string) ($thread->user?->email ?? '')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $reply->loadMissing('user');

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new ForumReplyNotification($thread, $reply)));
    }

    public function licenseExpiring(License $license, int $days): void
    {
        $email = $this->customerEmail($license);

        if ($email === '') {
            return;
        }

        $type = match (true) {
            $days <= 1 => 'expiry_1',
            $days <= 3 => 'expiry_3',
            default => 'expiry_7',
        };

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new LicenseLifecycleNotification($license, $type, ['days' => $days])));
    }

    public function licenseExpired(License $license): void
    {
        $email = $this->customerEmail($license);

        if ($email === '') {
            return;
        }

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new LicenseLifecycleNotification($license, 'expired')));
    }

    public function licensePaymentFailed(License $license, string $status): void
    {
        $email = $this->customerEmail($license);

        if ($email === '') {
            return;
        }

        $this->safe(fn () => Notification::route('mail', $email)
            ->notify(new LicenseLifecycleNotification($license, 'payment_failed', ['status' => $status])));
    }

    public function licenseActivity(License $license, string $event, array $details = []): void
    {
        $this->safe(fn () => Notification::route('mail', $this->adminAddress())
            ->notify(new LicenseActivityNotification($license, $event, $details)));
    }

    private function customerEmail(License $license): string
    {
        $email = strtolower(trim((string) $license->customer_email));

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : '';
    }

    /**
     * Throws when the mail transport fails, so the settings page can show it.
     */
    public function sendTestEmail(string $email): void
    {
        Notification::route('mail', $email)->notify(new TestEmailNotification);
    }

    /**
     * An email failure must not block an order, a ticket or a reply.
     */
    private function safe(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::warning('Notification was not sent: '.$e->getMessage());
        }
    }
}
