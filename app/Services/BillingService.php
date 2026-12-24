<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BillingService
{
    public function __construct(
        private LicenseService $licenses,
        private NotificationService $notifications,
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

    public function cancel(Order $order, ?string $notes = null): Order
    {
        if (! $order->isPending()) {
            throw new RuntimeException('Only pending orders can be cancelled.');
        }

        $order->update([
            'status' => 'cancelled',
            'notes' => $notes ?? $order->notes,
        ]);

        return $order->refresh();
    }

    private function newOrderNumber(): string
    {
        do {
            $number = 'FN-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
