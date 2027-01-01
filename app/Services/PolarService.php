<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Plan;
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
     * Create a Polar customer session and return the customer portal URL.
     * The portal lets the customer update the card, see invoices, cancel or
     * resume a subscription.
     */
    public function customerPortalUrl(string $email, string $name, string $returnUrl): string
    {
        $polar = $this->config();

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar is not configured yet.');
        }

        $customerId = $this->findOrCreateCustomerId($email, $name, $polar);

        if ($customerId === null) {
            throw new RuntimeException('The Polar customer could not be found or created.');
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->post(rtrim((string) ($polar['api_url'] ?? ''), '/').'/customer-sessions/', [
                'customer_id' => $customerId,
                'return_url' => $returnUrl,
            ]);

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response, 'Polar customer portal request failed'));
        }

        $url = $response->json('customer_portal_url');

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Polar returned an unexpected customer portal response.');
        }

        return $url;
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
     * Create or update the Polar product for one plan billing cycle.
     * Returns the Polar product ID.
     */
    public function syncProduct(Plan $plan, string $cycle): string
    {
        $polar = $this->config();

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar is not configured. Add your Polar access token in Admin -> Settings first.');
        }

        $price = $plan->priceFor($cycle);

        if ($price === null || (float) $price <= 0) {
            throw new RuntimeException('Set a price above 0 before syncing this cycle to Polar.');
        }

        $baseUrl = rtrim((string) ($polar['api_url'] ?? ''), '/');
        $token = (string) ($polar['access_token'] ?? '');
        $existingId = $plan->polarProductFor($cycle);
        $interval = match ($cycle) {
            'monthly' => 'month',
            'yearly' => 'year',
            default => null,
        };
        $name = mb_substr($plan->name.' — '.Plan::cycleLabel($cycle), 0, 64);
        $description = $plan->displayDescription() ?: null;
        $prices = [[
            'amount_type' => 'fixed',
            'price_amount' => (int) round((float) $price * 100),
        ]];

        if ($existingId !== null) {
            $response = Http::withToken($token)
                ->acceptJson()
                ->patch($baseUrl.'/products/'.rawurlencode($existingId), [
                    'name' => $name,
                    'description' => $description,
                    'prices' => $prices,
                ]);
        } else {
            $payload = [
                'name' => $name,
                'description' => $description,
                'prices' => $prices,
            ];

            if ($interval !== null) {
                $payload['recurring_interval'] = $interval;
                $payload['recurring_interval_count'] = 1;
            }

            $response = Http::withToken($token)
                ->acceptJson()
                ->post($baseUrl.'/products/', $payload);
        }

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response, 'Polar product sync failed'));
        }

        $id = $response->json('id');

        if (! is_string($id) || $id === '') {
            throw new RuntimeException('Polar returned an unexpected product response.');
        }

        return $id;
    }

    /**
     * Delete a Polar product. If Polar says the product is in use, archive it
     * instead so old subscriptions keep working.
     */
    public function deleteProduct(string $productId): void
    {
        $polar = $this->config();

        if (! $this->isConfiguredFor($polar)) {
            return;
        }

        $baseUrl = rtrim((string) ($polar['api_url'] ?? ''), '/');
        $token = (string) ($polar['access_token'] ?? '');
        $url = $baseUrl.'/products/'.rawurlencode($productId);
        $response = Http::withToken($token)->acceptJson()->delete($url);

        if ($response->successful() || $response->status() === 404) {
            return;
        }

        if (in_array($response->status(), [403, 409, 422], true)) {
            $archive = Http::withToken($token)->acceptJson()->patch($url, ['is_archived' => true]);

            if ($archive->successful()) {
                return;
            }

            throw new RuntimeException($this->errorMessage($archive, 'Polar product could not be archived'));
        }

        throw new RuntimeException($this->errorMessage($response, 'Polar product could not be deleted'));
    }

    /**
     * Create a refund for a Polar order. The amount is in cents and excludes tax.
     *
     * @return array<string, mixed>
     */
    public function refundOrder(Order $order, int $amountCents, string $reason, ?string $comment = null): array
    {
        $mode = $this->modeForOrder($order);
        $polar = $this->config($mode);

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar is not configured for this order.');
        }

        if (! $order->polar_order_id) {
            throw new RuntimeException('This order has no Polar order ID. Only orders paid through Polar can be refunded there.');
        }

        $payload = [
            'order_id' => $order->polar_order_id,
            'amount' => $amountCents,
            'reason' => $reason,
        ];

        if ($comment !== null && trim($comment) !== '') {
            $payload['comment'] = trim($comment);
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->post(rtrim((string) ($polar['api_url'] ?? ''), '/').'/refunds/', $payload);

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response, 'Polar refund failed'));
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Polar returned an unexpected refund response.');
        }

        return $data;
    }

    /**
     * Read a subscription from Polar.
     *
     * @return array<string, mixed>
     */
    public function getSubscription(string $subscriptionId, ?string $mode = null): array
    {
        $polar = $this->config($mode);

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar is not configured for this order.');
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->get(rtrim((string) ($polar['api_url'] ?? ''), '/').'/subscriptions/'.rawurlencode($subscriptionId));

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response, 'Polar subscription lookup failed'));
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new RuntimeException('Polar returned an unexpected subscription response.');
        }

        return $data;
    }

    /**
     * Test the API token for a mode and return basic connection info.
     *
     * @return array{mode: string, products: int, webhook_secret: bool}
     */
    public function testConnection(?string $mode = null): array
    {
        $mode = $mode ?? $this->mode();
        $polar = $this->config($mode);

        if (! $this->isConfiguredFor($polar)) {
            throw new RuntimeException('Polar '.$mode.' access token is not set.');
        }

        $response = Http::withToken((string) ($polar['access_token'] ?? ''))
            ->acceptJson()
            ->get(rtrim((string) ($polar['api_url'] ?? ''), '/').'/products/?limit=1');

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response, 'Polar connection test failed'));
        }

        $data = $response->json();
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];

        return [
            'mode' => $mode,
            'products' => count($items),
            'webhook_secret' => trim((string) ($polar['webhook_secret'] ?? '')) !== '',
        ];
    }

    private function modeForOrder(Order $order): ?string
    {
        return match ($order->payment_method) {
            'polar_live' => 'live',
            'polar_sandbox' => 'sandbox',
            default => null,
        };
    }

    private function errorMessage($response, string $fallback): string
    {
        $message = $response->json('detail')
            ?? $response->json('error')
            ?? $fallback.' (HTTP '.$response->status().').';

        if (is_array($message)) {
            $message = json_encode($message);
        }

        return (string) $message;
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
