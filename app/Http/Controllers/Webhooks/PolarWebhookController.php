<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Order;
use App\Models\WebhookEvent;
use App\Services\BillingService;
use App\Services\LicenseService;
use App\Services\PolarService;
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
            return response('', 403);
        }

        if (! $webhookId) {
            return response('', 403);
        }

        // Idempotency: Polar reuses the webhook-id on retries and redeliveries.
        if (WebhookEvent::where('webhook_id', $webhookId)->exists()) {
            return response('', 202);
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! isset($event['type'])) {
            return response('', 400);
        }

        $webhookEvent = WebhookEvent::create([
            'webhook_id' => $webhookId,
            'type' => $event['type'],
            'payload' => $event,
        ]);

        try {
            match ($event['type']) {
                'order.paid' => $this->handleOrderPaid($event['data'] ?? []),
                'subscription.updated' => $this->handleSubscriptionUpdated($event['data'] ?? []),
                'subscription.revoked' => $this->handleSubscriptionRevoked($event['data'] ?? []),
                default => null,
            };

            $webhookEvent->update(['processed_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Polar webhook failed', [
                'webhook_id' => $webhookId,
                'type' => $event['type'],
                'error' => $e->getMessage(),
            ]);

            // Remove the record so Polar can retry this delivery.
            $webhookEvent->delete();

            return response('', 500);
        }

        return response('', 202);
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
        }
    }

    /**
     * Apply a subscription product change (monthly <-> yearly) to the license.
     * Renewals repeat the same product ID, so they are skipped here and stay
     * handled by order.paid.
     */
    private function handleSubscriptionUpdated(array $data): void
    {
        $subscriptionId = $data['id'] ?? null;
        $productId = $data['product_id'] ?? null;

        if (! is_string($subscriptionId) || $subscriptionId === '' || ! is_string($productId) || $productId === '') {
            return;
        }

        $orders = Order::with(['plan', 'license'])->where('polar_subscription_id', $subscriptionId)->get();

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
            $expiresAt = is_string($end) && trim($end) !== '' ? \Carbon\Carbon::parse($end) : null;

            $this->licenses->applyCycleChange($license, $cycle, $expiresAt);
        }
    }

    private function handleSubscriptionRevoked(array $data): void
    {
        $subscriptionId = $data['id'] ?? null;

        if (! is_string($subscriptionId) || $subscriptionId === '') {
            return;
        }

        $orders = Order::where('polar_subscription_id', $subscriptionId)->get();

        foreach ($orders as $order) {
            $license = $order->license;

            if ($license && $license->status !== 'revoked') {
                $this->licenses->revoke($license);
            }
        }
    }
}
