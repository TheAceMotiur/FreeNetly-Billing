<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\LicenseNotification;
use App\Models\Order;
use App\Models\WebhookEvent;
use App\Services\BillingService;
use App\Services\LicenseService;
use App\Services\NotificationService;
use App\Services\PolarService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class PolarWebhookController extends Controller
{
    public function __construct(
        private PolarService $polar,
        private BillingService $billing,
        private LicenseService $licenses,
        private NotificationService $notifications,
    ) {}

    public function handle(Request $request): Response
    {
        $payload = $request->getContent();
        $webhookId = $request->header('webhook-id');

        if (! $this->polar->verifyWebhook(
            $payload,
            $webhookId,
            $request->header('webhook-timestamp'),
            $request->header('webhook-signature'),
        )) {
            Log::warning('Polar webhook rejected: bad signature', ['ip' => $request->ip()]);

            return response('', 403);
        }

        if (! $webhookId) {
            return response('', 403);
        }

        $existing = WebhookEvent::where('webhook_id', $webhookId)->first();

        if ($existing && $existing->processed_at !== null) {
            return response('', 202);
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! isset($event['type'])) {
            return response('', 400);
        }

        $webhookEvent = $existing ?? WebhookEvent::create([
            'webhook_id' => $webhookId,
            'type' => $event['type'],
            'payload' => $event,
        ]);

        try {
            $this->processEvent($webhookEvent);
            $webhookEvent->update(['processed_at' => now(), 'error' => null]);
        } catch (Throwable $e) {
            Log::error('Polar webhook failed', [
                'webhook_id' => $webhookId,
                'type' => $event['type'],
                'error' => $e->getMessage(),
            ]);

            // Keep the record and the error so Polar can retry and the admin can see it.
            $webhookEvent->update(['processed_at' => null, 'error' => $e->getMessage()]);

            return response('', 500);
        }

        return response('', 202);
    }

    /**
     * Process a stored webhook event again from Admin -> Webhooks.
     */
    public function retryEvent(WebhookEvent $event): void
    {
        $event->update(['error' => null]);

        try {
            $this->processEvent($event);
            $event->update(['processed_at' => now(), 'error' => null]);
        } catch (Throwable $e) {
            $event->update(['processed_at' => null, 'error' => $e->getMessage()]);

            throw $e;
        }
    }

    private function processEvent(WebhookEvent $webhookEvent): void
    {
        $payload = is_array($webhookEvent->payload) ? $webhookEvent->payload : [];
        $type = (string) ($webhookEvent->type ?? $payload['type'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        match ($type) {
            'order.paid' => $this->handleOrderPaid($data),
            'order.refunded' => $this->handleOrderRefunded($data),
            'refund.updated' => $this->handleRefundUpdated($data),
            'subscription.updated', 'subscription.canceled', 'subscription.uncanceled' => $this->handleSubscriptionUpdated($data, $type),
            'subscription.revoked' => $this->handleSubscriptionRevoked($data),
            default => null,
        };
    }

    private function handleOrderPaid(array $data): void
    {
        $orderNumber = data_get($data, 'metadata.order_number');

        if (! is_string($orderNumber) || $orderNumber === '') {
            Log::warning('Polar order.paid without order_number metadata', ['polar_order_id' => $data['id'] ?? null]);

            return;
        }

        $order = Order::with('license')->where('order_number', $orderNumber)->first();

        if (! $order) {
            Log::warning('Polar order.paid for unknown order', ['order_number' => $orderNumber]);

            return;
        }

        $polarOrderId = $data['id'] ?? null;
        $polarSubscriptionId = data_get($data, 'subscription.id');

        if (is_string($polarOrderId) && $order->polar_order_id === null) {
            $order->polar_order_id = $polarOrderId;
        }

        if (is_string($polarSubscriptionId) && $order->polar_subscription_id === null) {
            $order->polar_subscription_id = $polarSubscriptionId;
        }

        if ($order->isDirty()) {
            $order->save();
        }

        $notes = 'Paid via Polar'.(is_string($polarOrderId) ? ' (order '.$polarOrderId.')' : '').'.';

        if ($order->isPaid()) {
            // Renewal payment for a subscription: add one billing period.
            $this->billing->renew($order);

            return;
        }

        if ($order->isPending()) {
            $this->billing->markPaid($order, $notes);

            return;
        }

        // A cancelled or refunded order got a new Polar payment. Do not issue a
        // license automatically. Flag it for the admin so they can refund it.
        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            $message = 'Polar payment received after this order was '.$order->status.'. Check Polar and refund it if needed.';

            if (! str_contains((string) $order->notes, $message)) {
                $order->update(['notes' => trim(($order->notes ? $order->notes."\n" : '').$message)]);
            }

            Log::warning('Polar order.paid for inactive order', ['order_number' => $orderNumber, 'status' => $order->status]);
        }
    }

    private function handleOrderRefunded(array $data): void
    {
        $order = $this->findOrderForPolarData($data);

        if (! $order) {
            Log::warning('Polar order.refunded for unknown order', ['polar_order_id' => $data['id'] ?? null]);

            return;
        }

        $totalCents = null;
        $refundId = null;

        if (isset($data['refunded_amount']) && is_numeric($data['refunded_amount'])) {
            $totalCents = (int) round((float) $data['refunded_amount']);
        } elseif (is_array($data['refunds'] ?? null)) {
            $sum = 0;

            foreach ($data['refunds'] as $refund) {
                if (! is_array($refund)) {
                    continue;
                }

                $status = strtolower((string) ($refund['status'] ?? 'succeeded'));

                if (! in_array($status, ['succeeded', 'pending'], true)) {
                    continue;
                }

                $sum += (int) round((float) ($refund['amount'] ?? 0));
                $refundId = is_string($refund['id'] ?? null) ? $refund['id'] : $refundId;
            }

            $totalCents = $sum;
        }

        if ($totalCents === null || $totalCents <= 0) {
            return;
        }

        $newTotal = min((float) $order->amount, round($totalCents / 100, 2));

        $this->applyRefund($order, $newTotal, $refundId);
    }

    private function handleRefundUpdated(array $data): void
    {
        $status = strtolower((string) ($data['status'] ?? 'succeeded'));

        if (! in_array($status, ['succeeded', 'pending'], true)) {
            return;
        }

        $polarOrderId = $data['order_id'] ?? null;

        if (! is_string($polarOrderId) || $polarOrderId === '') {
            return;
        }

        $order = Order::with('license')->where('polar_order_id', $polarOrderId)->first();

        if (! $order) {
            Log::warning('Polar refund.updated for unknown order', ['polar_order_id' => $polarOrderId]);

            return;
        }

        $refundId = is_string($data['id'] ?? null) ? $data['id'] : null;

        // A status update for the same refund is already counted.
        if ($refundId !== null && $order->polar_refund_id === $refundId) {
            return;
        }

        $amountCents = (int) round((float) ($data['amount'] ?? 0));

        if ($amountCents <= 0) {
            return;
        }

        $newTotal = min((float) $order->amount, round((float) $order->refund_amount + $amountCents / 100, 2));

        $this->applyRefund($order, $newTotal, $refundId);
    }

    private function applyRefund(Order $order, float $newTotal, ?string $refundId): void
    {
        $newTotal = max(0, min((float) $order->amount, round($newTotal, 2)));
        $full = $newTotal >= (float) $order->amount - 0.001;

        $order->update([
            'polar_refund_id' => $refundId ?? $order->polar_refund_id,
            'refund_amount' => $newTotal,
            'refunded_at' => now(),
            'status' => $full ? 'refunded' : $order->status,
        ]);

        if (! $full) {
            return;
        }

        $license = $order->license;

        if ($license && $license->status !== 'revoked') {
            $this->licenses->revoke($license);
        }

        $subscriptionId = trim((string) $order->polar_subscription_id);

        if ($subscriptionId === '') {
            return;
        }

        $mode = match ($order->payment_method) {
            'polar_live' => 'live',
            'polar_sandbox' => 'sandbox',
            default => null,
        };

        try {
            $this->polar->revokeSubscription($subscriptionId, $mode);
        } catch (Throwable $e) {
            $order->update([
                'notes' => trim(($order->notes ? $order->notes."\n" : '').'Refund seen, but Polar subscription cancel failed: '.$e->getMessage()),
            ]);
        }
    }

    private function findOrderForPolarData(array $data): ?Order
    {
        $polarOrderId = $data['id'] ?? null;

        if (is_string($polarOrderId) && $polarOrderId !== '') {
            $order = Order::with('license')->where('polar_order_id', $polarOrderId)->first();

            if ($order) {
                return $order;
            }
        }

        $orderNumber = data_get($data, 'metadata.order_number');

        if (is_string($orderNumber) && $orderNumber !== '') {
            return Order::with('license')->where('order_number', $orderNumber)->first();
        }

        return null;
    }

    /**
     * Apply a subscription product change (monthly <-> yearly) or cancel state
     * to the license. Renewals repeat the same product ID, so they are skipped
     * here and stay handled by order.paid.
     */
    private function handleSubscriptionUpdated(array $data, string $eventType = 'subscription.updated'): void
    {
        $subscriptionId = $data['id'] ?? null;

        if (! is_string($subscriptionId) || $subscriptionId === '') {
            return;
        }

        $orders = Order::with(['plan', 'license'])->where('polar_subscription_id', $subscriptionId)->get();

        $status = strtolower((string) ($data['status'] ?? ''));

        if (in_array($status, ['past_due', 'unpaid', 'incomplete'], true)) {
            foreach ($orders as $order) {
                $license = $order->license;

                if (! $license || $license->status === 'revoked') {
                    continue;
                }

                if (LicenseNotification::claim($license, 'payment_failed', now()->toDateString())) {
                    $this->notifications->licensePaymentFailed($license, $status);
                }
            }
        }

        if ($eventType === 'subscription.canceled') {
            $end = $data['current_period_end'] ?? null;
            $expiresAt = is_string($end) && trim($end) !== '' ? Carbon::parse($end) : null;
            $message = 'Polar subscription is set to cancel at period end.';

            foreach ($orders as $order) {
                $license = $order->license;

                if ($license && $license->status !== 'revoked' && $expiresAt !== null) {
                    $license->update(['expires_at' => $expiresAt]);
                }

                if (! str_contains((string) $order->notes, $message)) {
                    $order->update(['notes' => trim(($order->notes ? $order->notes."\n" : '').$message)]);
                }
            }

            return;
        }

        if ($eventType === 'subscription.uncanceled') {
            return;
        }

        $productId = $data['product_id'] ?? null;

        if (! is_string($productId) || $productId === '') {
            return;
        }

        foreach ($orders as $order) {
            $license = $order->license;

            if (! $license || $license->status === 'revoked') {
                continue;
            }

            $cycle = $order->plan?->cycleForPolarProduct($productId);

            if ($cycle === null || $cycle === $order->billing_cycle) {
                continue;
            }

            $end = $data['current_period_end'] ?? null;
            $expiresAt = is_string($end) && trim($end) !== '' ? Carbon::parse($end) : null;

            $this->licenses->applyCycleChange($license, $cycle, $expiresAt);
        }
    }

    private function handleSubscriptionRevoked(array $data): void
    {
        $subscriptionId = $data['id'] ?? null;

        if (! is_string($subscriptionId) || $subscriptionId === '') {
            return;
        }

        $orders = Order::with('license')->where('polar_subscription_id', $subscriptionId)->get();

        foreach ($orders as $order) {
            $license = $order->license;

            if ($license && $license->status !== 'revoked') {
                $this->licenses->revoke($license);
            }

            // The paid subscription ended, so the order is no longer active.
            if ($order->status === 'paid') {
                $order->update([
                    'status' => 'cancelled',
                    'notes' => trim(($order->notes ? $order->notes."\n" : '').'Subscription revoked in Polar.'),
                ]);
            }
        }
    }
}
