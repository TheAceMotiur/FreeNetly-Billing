<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class BillingService
{
    public function __construct(
        private LicenseService $licenses,
        private NotificationService $notifications,
        private PolarService $polar,
    ) {}

    public function createOrder(Plan $plan, string $cycle, string $name, string $email, string $paymentMethod = 'polar_sandbox'): Order
    {
        if (! $plan->is_active || ! $plan->supportsCycle($cycle)) {
            throw new RuntimeException('This plan or billing cycle is not available.');
        }

        return Order::create([
            'order_number' => $this->newOrderNumber(),
            'plan_id' => $plan->id,
            'billing_cycle' => $cycle,
            'customer_name' => $name,
            'customer_email' => strtolower(trim($email)),
            'amount' => $plan->priceFor($cycle),
            'currency' => config('billing.currency', 'USD'),
            'status' => 'pending',
            'payment_method' => $paymentMethod,
        ]);
    }

    /**
     * Mark an order as paid and issue its license. Safe to call twice.
     */
    public function markPaid(Order $order, ?string $notes = null): Order
    {
        $wasPaid = $order->isPaid();

        $order = DB::transaction(function () use ($order, $notes) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->isPaid()) {
                return $order;
            }

            if ($order->status !== 'pending') {
                throw new RuntimeException('Only pending orders can be marked as paid.');
            }

            $order->update([
                'status' => 'paid',
                'paid_at' => now(),
                'notes' => $notes ?? $order->notes,
            ]);

            $this->licenses->issueForOrder($order);

            return $order->refresh();
        });

        if (! $wasPaid && $order->isPaid()) {
            $this->notifications->orderPaid($order);
        }

        return $order;
    }

    /**
     * Handle a renewal payment for an order that is already paid.
     * Adds one billing period to the existing license.
     */
    public function renew(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $license = $order->license;

            if (! $license) {
                return $this->markPaid($order);
            }

            if ($license->status !== 'revoked') {
                $this->licenses->extend($license, $order->billing_cycle);
            }

            if (! $order->paid_at) {
                $order->update(['status' => 'paid', 'paid_at' => now()]);
            }

            return $order->refresh();
        });
    }

    /**
     * Cancel a pending or paid order. A paid order also cancels its Polar
     * subscription first. When Polar fails, the order stays as it is so the
     * admin can try again. Cancelling a paid order revokes its license.
     */
    public function cancel(Order $order, ?string $notes = null, bool $force = false): Order
    {
        if (! in_array($order->status, ['pending', 'paid', 'refunded'], true)) {
            throw new RuntimeException('This order cannot be cancelled.');
        }

        $subscriptionId = trim((string) $order->polar_subscription_id);
        $polarError = null;

        if ($order->status !== 'pending' && $subscriptionId !== '') {
            $mode = match ($order->payment_method) {
                'polar_live' => 'live',
                'polar_sandbox' => 'sandbox',
                default => null,
            };

            try {
                $this->polar->revokeSubscription($subscriptionId, $mode);
            } catch (RuntimeException $e) {
                // Sandbox has no real money. Allow local cancel when Polar fails,
                // and allow live orders to force it when the admin asks.
                if ($order->payment_method === 'polar_sandbox' || $force) {
                    $polarError = $e->getMessage();
                } else {
                    throw $e;
                }
            }
        }

        return DB::transaction(function () use ($order, $notes, $polarError) {
            $order = Order::with('license')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $orderNotes = $notes ?? $order->notes;

            if ($polarError !== null) {
                $orderNotes = trim(($orderNotes ? $orderNotes."\n" : '').'Polar cancel failed: '.$polarError);
            }

            $order->update([
                'status' => $order->status === 'refunded' ? 'refunded' : 'cancelled',
                'notes' => $orderNotes,
            ]);

            if ($order->license && $order->license->status !== 'revoked') {
                $this->licenses->revoke($order->license);
            }

            return $order->refresh();
        });
    }

    /**
     * Refund a paid order in Polar. A full refund also marks the order refunded,
     * revokes its license and cancels its Polar subscription. A partial refund
     * keeps the order active. The amount is in cents and excludes tax.
     */
    public function refund(Order $order, int $amountCents, string $reason, ?string $comment = null): Order
    {
        $order = $order->fresh();

        if (! $order || ! in_array($order->status, ['paid', 'cancelled', 'refunded'], true)) {
            throw new RuntimeException('Only paid or cancelled orders can be refunded.');
        }

        $alreadyRefunded = (float) $order->refund_amount;
        $orderAmount = (float) $order->amount;
        $remaining = max(0, (int) round(($orderAmount - $alreadyRefunded) * 100));

        if ($amountCents < 1 || $amountCents > $remaining) {
            throw new RuntimeException('The refund amount must be between $0.01 and $'.number_format($remaining / 100, 2).'.');
        }

        $refund = $this->polar->refundOrder($order, $amountCents, $reason, $comment);
        $newTotal = round($alreadyRefunded + $amountCents / 100, 2);
        $full = $newTotal >= $orderAmount - 0.001;

        $order = DB::transaction(function () use ($order, $refund, $newTotal, $full) {
            $order = Order::with('license')->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $order->update([
                'polar_refund_id' => is_string($refund['id'] ?? null) ? $refund['id'] : $order->polar_refund_id,
                'refund_amount' => $newTotal,
                'refunded_at' => now(),
                'status' => $full ? 'refunded' : $order->status,
            ]);

            if ($full && $order->license && $order->license->status !== 'revoked') {
                $this->licenses->revoke($order->license);
            }

            return $order->refresh();
        });

        $subscriptionId = trim((string) $order->polar_subscription_id);

        if ($full && $subscriptionId !== '') {
            $mode = match ($order->payment_method) {
                'polar_live' => 'live',
                'polar_sandbox' => 'sandbox',
                default => null,
            };

            try {
                $this->polar->revokeSubscription($subscriptionId, $mode);
            } catch (RuntimeException $e) {
                $order->update([
                    'notes' => trim(($order->notes ? $order->notes."\n" : '').'Refund created, but Polar subscription cancel failed: '.$e->getMessage()),
                ]);
            }
        }

        return $order->refresh();
    }

    /**
     * Read a subscription from Polar and apply its period end to the license.
     *
     * @return array<string, mixed>
     */
    public function syncSubscription(Order $order, string $subscriptionId, ?string $mode = null): array
    {
        $data = $this->polar->getSubscription($subscriptionId, $mode);
        $end = $data['current_period_end'] ?? null;

        if (is_string($end) && trim($end) !== '') {
            $license = $order->license;

            if ($license && $license->status !== 'revoked') {
                $license->update(['expires_at' => \Carbon\Carbon::parse($end)]);
            }
        }

        return $data;
    }

    /**
     * Read every active paid subscription from Polar and make license end
     * dates match. This repairs licenses when a renewal webhook was lost.
     *
     * @return array{checked: int, updated: int, revoked: int, failed: int}
     */
    public function syncAllSubscriptions(): array
    {
        $counts = ['checked' => 0, 'updated' => 0, 'revoked' => 0, 'failed' => 0];

        $orders = Order::with('license')
            ->whereNotNull('polar_subscription_id')
            ->where('polar_subscription_id', '!=', '')
            ->where('status', 'paid')
            ->get();

        foreach ($orders as $order) {
            $license = $order->license;

            if (! $license || $license->status === 'revoked') {
                continue;
            }

            $counts['checked']++;
            $mode = match ($order->payment_method) {
                'polar_live' => 'live',
                'polar_sandbox' => 'sandbox',
                default => null,
            };

            try {
                $data = $this->polar->getSubscription(trim((string) $order->polar_subscription_id), $mode);
            } catch (RuntimeException $e) {
                $counts['failed']++;
                Log::warning('Subscription sync failed', ['order' => $order->order_number, 'error' => $e->getMessage()]);

                continue;
            }

            $status = strtolower((string) ($data['status'] ?? 'active'));

            if (in_array($status, ['canceled', 'revoked'], true)) {
                if ($license->status !== 'revoked') {
                    $this->licenses->revoke($license);
                    $counts['revoked']++;
                }

                $order->update([
                    'status' => 'cancelled',
                    'notes' => trim(($order->notes ? $order->notes."\n" : '').'Polar subscription ended. Synced from Polar.'),
                ]);

                continue;
            }

            $end = $data['current_period_end'] ?? null;

            if (is_string($end) && trim($end) !== '') {
                $expiresAt = \Carbon\Carbon::parse($end);

                if (! $license->expires_at || ! $license->expires_at->equalTo($expiresAt)) {
                    $license->update(['expires_at' => $expiresAt]);
                    $counts['updated']++;
                }
            }
        }

        return $counts;
    }

    /**
     * Cancel pending unpaid orders older than the configured number of days.
     * A setting of 0 turns this off.
     */
    public function cancelStalePendingOrders(?int $days = null): int
    {
        if ($days === null) {
            $value = Setting::getValue('pending_order_cancel_days');
            $days = ($value === null || $value === '') ? 7 : (int) $value;
        }

        if ($days <= 0) {
            return 0;
        }

        $orders = Order::where('status', 'pending')
            ->where('created_at', '<=', now()->subDays($days))
            ->get();

        $count = 0;

        foreach ($orders as $order) {
            try {
                $this->cancel($order, 'Cancelled automatically after '.$days.' days without payment.');
                $count++;
            } catch (RuntimeException) {
                // Keep this order pending so the next run can try again.
            }
        }

        return $count;
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'FN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
