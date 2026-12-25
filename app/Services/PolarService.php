<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PolarService
{
    public function mode(): string
    {
        return config('billing.payment_gateway') === 'polar_live' ? 'live' : 'sandbox';
    }

    /**
     * @return array{access_token?: string, webhook_secret?: string, api_url?: string}
     */
    public function config(?string $mode = null): array
    {
        return (array) config('billing.polar.'.($mode ?? $this->mode()), []);
    }

    public function isConfigured(): bool
    {
        return trim((string) ($this->config()['access_token'] ?? '')) !== '';
    }

    public function isWebhookConfigured(): bool
    {
        return trim((string) ($this->config()['webhook_secret'] ?? '')) !== '';
    }

    public function canCheckout(Order $order): bool
    {
        return $this->isConfigured() && $order->plan->polarProductFor($order->billing_cycle) !== null;
    }

    /**
     * Create a Polar checkout session for an order and return it.
     *
     * @return array{id: string, url: string}
     */
    public function createCheckoutSession(Order $order): array
    {
        $productId = $order->plan->polarProductFor($order->billing_cycle);
        $polar = $this->config();

        if (! $this->isConfigured() || $productId === null) {
            throw new RuntimeException('Polar checkout is not set up for this plan.');
        }

        $successUrl = route('orders.show', $order->order_number).'?checkout_id={CHECKOUT_ID}';

        $payload = [
            'products' => [$productId],
            'customer_name' => $order->customer_name,
            'metadata' => [
                'order_number' => $order->order_number,
            ],
            'success_url' => $successUrl,
            'return_url' => route('orders.show', $order->order_number),
        ];

        // Polar locks the email field when the session uses an existing
        // customer. Create or find the customer first so the buyer cannot
        // change the email on the checkout page.
        $customerId = $this->findOrCreateCustomerId((string) $order->customer_email, (string) $order->customer_name, $polar);

        if ($customerId !== null) {
            $payload['customer_id'] = $customerId;
        } else {
            $payload['customer_email'] = $order->customer_email;
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->post(rtrim((string) ($polar['api_url'] ?? ''), '/').'/checkouts/', $payload);

        if ($response->failed()) {
            $message = $response->json('detail')
                ?? $response->json('error')
                ?? 'Polar checkout request failed (HTTP '.$response->status().').';

            if (is_array($message)) {
                $message = json_encode($message);
            }

            throw new RuntimeException((string) $message);
        }

        $data = $response->json();
        $id = $data['id'] ?? null;
        $url = $data['url'] ?? null;

        if (! is_string($id) || ! is_string($url) || $url === '') {
            throw new RuntimeException('Polar returned an unexpected checkout response.');
        }

        $order->update(['polar_checkout_id' => $id]);

        return ['id' => $id, 'url' => $url];
    }

    /**
     * Find the Polar customer for this email, or create one. Return null when
     * Polar does not return a customer ID so checkout can still continue.
     *
     * @param  array{access_token?: string, api_url?: string}  $polar
     */
    private function findOrCreateCustomerId(string $email, string $name, array $polar): ?string
    {
        $email = strtolower(trim($email));
        $apiUrl = rtrim((string) ($polar['api_url'] ?? ''), '/');
        $token = (string) ($polar['access_token'] ?? '');

        if ($email === '' || $apiUrl === '' || $token === '') {
            return null;
        }

        $existing = Http::withToken($token)
            ->acceptJson()
            ->get($apiUrl.'/customers/', ['email' => $email, 'limit' => 1]);

        if ($existing->successful()) {
            foreach ((array) $existing->json('items', []) as $customer) {
                $customerId = $customer['id'] ?? null;
                $customerEmail = strtolower(trim((string) ($customer['email'] ?? '')));

                if (is_string($customerId) && $customerId !== '' && $customerEmail === $email) {
                    return $customerId;
                }
            }
        }

        $created = Http::withToken($token)
            ->acceptJson()
            ->post($apiUrl.'/customers/', [
                'email' => $email,
                'name' => $name !== '' ? $name : null,
            ]);

        $customerId = $created->json('id');

        if ($created->successful() && is_string($customerId) && $customerId !== '') {
            return $customerId;
        }

        // Another request may have created the same customer at the same time.
        $retry = Http::withToken($token)
            ->acceptJson()
            ->get($apiUrl.'/customers/', ['email' => $email, 'limit' => 1]);

        foreach ((array) $retry->json('items', []) as $customer) {
            $customerId = $customer['id'] ?? null;
            $customerEmail = strtolower(trim((string) ($customer['email'] ?? '')));

            if (is_string($customerId) && $customerId !== '' && $customerEmail === $email) {
                return $customerId;
            }
        }

        return null;
    }

    /**
     * Move a Polar subscription to another product (for example monthly to
     * yearly). Polar resets the billing cycle and invoices the prorated
     * difference immediately when the interval changes.
     *
     * @return array<string, mixed>
     */
    public function updateSubscriptionProduct(string $subscriptionId, string $productId): array
    {
        $polar = $this->config();

        if (! $this->isConfigured()) {
            throw new RuntimeException('Polar is not configured yet.');
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->patch(rtrim((string) ($polar['api_url'] ?? ''), '/').'/subscriptions/'.rawurlencode($subscriptionId), [
                'product_id' => $productId,
                'proration_behavior' => 'invoice',
            ]);

        if ($response->failed()) {
            $message = $response->json('detail')
                ?? $response->json('error')
                ?? 'Polar subscription update failed (HTTP '.$response->status().').';

            if (is_array($message)) {
                $message = json_encode($message);
            }

            throw new RuntimeException((string) $message);
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Polar returned an unexpected subscription response.');
        }

        return $data;
    }

    /**
     * Revoke (cancel immediately) a Polar subscription. A subscription that is
     * already cancelled or missing counts as done.
     */
    public function revokeSubscription(string $subscriptionId, ?string $mode = null): void
    {
        $polar = $this->config($mode);

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar is not configured for this order.');
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->delete(rtrim((string) ($polar['api_url'] ?? ''), '/').'/subscriptions/'.rawurlencode($subscriptionId));

        // Polar returns 403 when the subscription is already cancelled.
        if ($response->failed() && ! in_array($response->status(), [403, 404], true)) {
            $message = $response->json('detail')
                ?? $response->json('error')
                ?? 'Polar could not cancel the subscription (HTTP '.$response->status().').';

            if (is_array($message)) {
                $message = json_encode($message);
            }

            throw new RuntimeException((string) $message);
        }
    }

    private function isConfiguredFor(array $polar): bool
    {
        return trim((string) ($polar['access_token'] ?? '')) !== '';
    }

    /**
     * Verify the Polar webhook signature (Standard Webhooks, plus the older
     * Polar HMAC scheme for secrets generated before 8 September 2026).
     *
     * The webhook URL is the same for sandbox and live, so both saved secrets
     * are checked.
     */
    public function verifyWebhook(string $payload, ?string $webhookId, ?string $timestamp, ?string $signature): bool
    {
        if (! $webhookId || ! $timestamp || ! $signature) {
            return false;
        }

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $signedContent = $webhookId.'.'.$timestamp.'.'.$payload;

        foreach (['live', 'sandbox'] as $mode) {
            $secret = trim((string) ($this->config($mode)['webhook_secret'] ?? ''));

            if ($secret !== '' && $this->signatureMatches($secret, $signedContent, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function signatureMatches(string $secret, string $signedContent, string $signature): bool
    {
        $keys = [];
        $rawSecret = $secret;

        if (substr($secret, 0, 6) === 'whsec_') {
            $rawSecret = substr($secret, 6);
        }

        $decoded = base64_decode($rawSecret, true);

        if ($decoded !== false) {
            $keys[] = $decoded;
        }

        $keys[] = $secret;

        foreach (preg_split('/\s+/', trim($signature)) ?: [] as $part) {
            $part = trim($part);

            if (substr($part, 0, 3) === 'v1,') {
                $part = substr($part, 3);
            }

            foreach ($keys as $key) {
                $expected = base64_encode(hash_hmac('sha256', $signedContent, $key, true));

                if (hash_equals($expected, $part)) {
                    return true;
                }
            }
        }

        return false;
    }
}
