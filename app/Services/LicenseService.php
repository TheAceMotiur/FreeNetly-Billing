<?php

namespace App\Services;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseActivationEvent;
use App\Models\Order;
use App\Models\PanelNotice;
use App\Models\Plan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LicenseService
{
    private const KEY_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private NotificationService $notifications) {}

    public function issueForOrder(Order $order): License
    {
        $existing = License::where('order_id', $order->id)->first();

        if ($existing) {
            return $existing;
        }

        $plan = $order->plan;
        $expiresAt = match ($order->billing_cycle) {
            'monthly' => now()->addMonth(),
            'yearly' => now()->addYear(),
            'lifetime' => null,
            default => throw new RuntimeException('Unknown billing cycle.'),
        };

        return License::create([
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'license_key' => $this->generateKey(),
            'customer_email' => $order->customer_email,
            'status' => 'active',
            'expires_at' => $expiresAt,
            'max_ips' => $plan->max_ips,
        ]);
    }

    /**
     * Issue a license directly from the admin panel (no payment needed).
     */
    public function issueManual(Plan $plan, string $email, string $cycle): License
    {
        if (! $plan->supportsCycle($cycle)) {
            throw new RuntimeException('This plan does not support this billing cycle.');
        }

        return DB::transaction(function () use ($plan, $email, $cycle) {
            $order = Order::create([
                'order_number' => 'FN-ADM-'.strtoupper(uniqid()),
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'customer_name' => 'Issued by admin',
                'customer_email' => strtolower(trim($email)),
                'amount' => 0,
                'currency' => config('billing.currency', 'USD'),
                'status' => 'paid',
                'payment_method' => 'admin',
                'paid_at' => now(),
                'notes' => 'License issued by admin.',
            ]);

            return $this->issueForOrder($order);
        });
    }

    /**
     * Add one billing period to a license (used for subscription renewals
     * and admin extension).
     */
    public function extend(License $license, string $cycle): License
    {
        if ($cycle === 'lifetime') {
            $license->update(['expires_at' => null, 'status' => $license->status === 'revoked' ? 'revoked' : 'active']);

            return $license->refresh();
        }

        $base = $license->expires_at && $license->expires_at->isFuture()
            ? $license->expires_at->copy()
            : now();

        $license->update([
            'expires_at' => $cycle === 'yearly' ? $base->addYear() : $base->addMonth(),
            'status' => $license->status === 'revoked' ? 'revoked' : 'active',
        ]);

        return $license->refresh();
    }

    /**
     * Move a license (and its order) to a new billing cycle. The order cycle
     * is updated so later renewals add the right period.
     */
    public function applyCycleChange(License $license, string $cycle, ?CarbonInterface $expiresAt = null): License
    {
        return DB::transaction(function () use ($license, $cycle, $expiresAt) {
            $license = License::whereKey($license->id)->lockForUpdate()->firstOrFail();
            $order = $license->order;

            if ($order && $order->billing_cycle !== $cycle) {
                $order->update(['billing_cycle' => $cycle]);
            }

            if ($expiresAt !== null && $cycle !== 'lifetime' && $license->status !== 'revoked') {
                $license->update(['expires_at' => $expiresAt]);
            }

            return $license->refresh();
        });
    }

    public function generateKey(): string
    {
        $prefix = config('billing.license_prefix', 'FNET');

        do {
            $groups = [];

            for ($i = 0; $i < 4; $i++) {
                $group = '';

                for ($j = 0; $j < 4; $j++) {
                    $group .= self::KEY_ALPHABET[random_int(0, strlen(self::KEY_ALPHABET) - 1)];
                }

                $groups[] = $group;
            }

            $key = $prefix.'-'.implode('-', $groups);
        } while (License::where('license_key', $key)->exists());

        return $key;
    }

    public function find(string $key): ?License
    {
        return License::where('license_key', strtoupper(trim($key)))->first();
    }

    /**
     * Check a license. Optionally check that the server IP is activated on it.
     *
     * @return array{valid: bool, reason: ?string, license: ?License, activation: ?LicenseActivation}
     */
    public function validate(string $key, ?string $ip = null, ?string $instanceId = null, ?string $version = null, array $info = []): array
    {
        $license = $this->find($key);

        if (! $license) {
            return ['valid' => false, 'reason' => 'not_found', 'license' => null, 'activation' => null];
        }

        $check = ['last_checked_at' => now()];

        if ($ip !== null && trim($ip) !== '') {
            $check['last_checked_ip'] = $this->normalizeIp($ip);
        }

        $license->update($check);

        if ($license->status === 'revoked') {
            return ['valid' => false, 'reason' => 'revoked', 'license' => $license, 'activation' => null];
        }

        if ($license->isExpired()) {
            if ($license->status !== 'expired') {
                $license->update(['status' => 'expired']);
            }

            return ['valid' => false, 'reason' => 'expired', 'license' => $license, 'activation' => null];
        }

        if ($license->status !== 'active') {
            return ['valid' => false, 'reason' => 'inactive', 'license' => $license, 'activation' => null];
        }

        $activation = null;

        if ($ip !== null && trim($ip) !== '') {
            $ip = $this->normalizeIp($ip);
            $hasActivations = $license->activations()->exists();
            $activation = $license->activations()->where('ip_address', $ip)->first();

            if ($hasActivations && ! $activation) {
                return ['valid' => false, 'reason' => 'ip_not_activated', 'license' => $license, 'activation' => null];
            }

            if ($activation) {
                if ($instanceId !== null && $instanceId !== '' && $activation->instance_id !== null && $activation->instance_id !== '' && $activation->instance_id !== $instanceId) {
                    $this->recordEvent($license, $activation, 'instance_mismatch', [
                        'expected' => $activation->instance_id,
                        'seen' => $instanceId,
                    ]);

                    return ['valid' => false, 'reason' => 'instance_mismatch', 'license' => $license, 'activation' => $activation];
                }

                $wasUnbound = ($activation->instance_id === null || $activation->instance_id === '') && $instanceId !== null && $instanceId !== '';

                if ($wasUnbound) {
                    $activation->instance_id = $instanceId;
                }

                if ($activation->instance_secret === null || $activation->instance_secret === '') {
                    $activation->instance_secret = bin2hex(random_bytes(32));
                }

                if ($version !== null && trim($version) !== '') {
                    $activation->panel_version = mb_substr(trim($version), 0, 40);
                }

                if ($info !== []) {
                    $activation->panel_info = $info;
                }

                $activation->last_seen_at = now();
                $activation->save();

                if ($wasUnbound) {
                    $this->recordEvent($license, $activation, 'instance_bound', ['instance_id' => $instanceId]);
                }
            }
        }

        return ['valid' => true, 'reason' => null, 'license' => $license, 'activation' => $activation];
    }

    /**
     * Bind a server IP to a license.
     *
     * @return array{ok: bool, reason: ?string, license: ?License, activation: ?LicenseActivation}
     */
    public function activate(string $key, string $ip, ?string $domain = null, ?string $instanceId = null, ?string $version = null, array $info = []): array
    {
        $ip = $this->normalizeIp($ip);

        if (! $this->isValidIp($ip)) {
            return ['ok' => false, 'reason' => 'invalid_ip', 'license' => $this->find($key), 'activation' => null];
        }

        return DB::transaction(function () use ($key, $ip, $domain, $instanceId, $version, $info) {
            $check = $this->validate($key);

            if (! $check['valid']) {
                return ['ok' => false, 'reason' => $check['reason'], 'license' => $check['license'], 'activation' => null];
            }

            $license = License::whereKey($check['license']->id)->lockForUpdate()->firstOrFail();

            $existing = $license->activations()->where('ip_address', $ip)->first();

            if ($existing) {
                if ($instanceId !== null && $instanceId !== '' && $existing->instance_id !== null && $existing->instance_id !== '' && $existing->instance_id !== $instanceId) {
                    $this->recordEvent($license, $existing, 'instance_mismatch', [
                        'expected' => $existing->instance_id,
                        'seen' => $instanceId,
                    ]);

                    return ['ok' => false, 'reason' => 'instance_mismatch', 'license' => $license, 'activation' => $existing];
                }

                $wasUnbound = ($existing->instance_id === null || $existing->instance_id === '') && $instanceId !== null && $instanceId !== '';

                $existing->update([
                    'domain' => $domain ?? $existing->domain,
                    'instance_id' => $existing->instance_id ?: $instanceId,
                    'instance_secret' => $existing->instance_secret ?: bin2hex(random_bytes(32)),
                    'panel_version' => $version !== null && trim($version) !== '' ? mb_substr(trim($version), 0, 40) : $existing->panel_version,
                    'panel_info' => $info !== [] ? $info : $existing->panel_info,
                    'last_seen_at' => now(),
                ]);

                if ($wasUnbound) {
                    $this->recordEvent($license, $existing, 'instance_bound', ['instance_id' => $instanceId]);
                }

                return ['ok' => true, 'reason' => null, 'license' => $license, 'activation' => $existing];
            }

            if ($license->activations()->count() >= $license->max_ips) {
                return ['ok' => false, 'reason' => 'ip_limit_reached', 'license' => $license, 'activation' => null];
            }

            $activation = $license->activations()->create([
                'ip_address' => $ip,
                'domain' => $domain,
                'instance_id' => $instanceId,
                'instance_secret' => bin2hex(random_bytes(32)),
                'panel_version' => $version !== null && trim($version) !== '' ? mb_substr(trim($version), 0, 40) : null,
                'panel_info' => $info !== [] ? $info : null,
                'activated_at' => now(),
                'last_seen_at' => now(),
            ]);

            $this->recordEvent($license, $activation, 'activated', [
                'domain' => $domain,
                'instance_id' => $instanceId,
            ]);

            $this->notifications->licenseActivity($license, 'activated', [
                'ip' => $ip,
                'domain' => (string) $domain,
                'instance' => (string) $instanceId,
            ]);

            return ['ok' => true, 'reason' => null, 'license' => $license, 'activation' => $activation];
        });
    }

    public function deactivate(string $key, string $ip): array
    {
        $ip = $this->normalizeIp($ip);
        $license = $this->find($key);

        if (! $license) {
            return ['ok' => false, 'reason' => 'not_found', 'license' => null];
        }

        $activation = $license->activations()->where('ip_address', $ip)->first();

        if (! $activation) {
            return ['ok' => false, 'reason' => 'activation_not_found', 'license' => $license];
        }

        $this->recordEvent($license, $activation, 'deactivated', [
            'instance_id' => $activation->instance_id,
        ]);

        $activation->delete();

        $this->notifications->licenseActivity($license, 'deactivated', [
            'ip' => $ip,
        ]);

        return ['ok' => true, 'reason' => null, 'license' => $license];
    }

    /**
     * Move an activated IP to a new server IP (for example after the user
     * moves to a new server). The license limit stays the same.
     *
     * @return array{ok: bool, reason: ?string}
     */
    public function changeIp(License $license, string $oldIp, string $newIp): array
    {
        $oldIp = $this->normalizeIp($oldIp);
        $newIp = $this->normalizeIp($newIp);

        if (! $this->isValidIp($newIp)) {
            return ['ok' => false, 'reason' => 'invalid_ip'];
        }

        if ($oldIp === $newIp) {
            return ['ok' => true, 'reason' => null];
        }

        $activation = $license->activations()->where('ip_address', $oldIp)->first();

        if (! $activation) {
            return ['ok' => false, 'reason' => 'activation_not_found'];
        }

        if ($license->activations()->where('ip_address', $newIp)->exists()) {
            return ['ok' => false, 'reason' => 'ip_already_activated'];
        }

        $activation->update([
            'ip_address' => $newIp,
            'last_seen_at' => now(),
        ]);

        $this->recordEvent($license, $activation, 'ip_changed', [
            'old_ip' => $oldIp,
            'new_ip' => $newIp,
        ]);

        $this->notifications->licenseActivity($license, 'ip_changed', [
            'old_ip' => $oldIp,
            'new_ip' => $newIp,
        ]);

        return ['ok' => true, 'reason' => null];
    }

    public function revoke(License $license): void
    {
        $license->update(['status' => 'revoked']);
    }

    public function reactivate(License $license): void
    {
        $license->update([
            'status' => $license->isExpired() ? 'expired' : 'active',
        ]);
    }

    public function normalizeIp(string $ip): string
    {
        return trim($ip);
    }

    public function isValidIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * The text that is signed for a license answer. The panel builds the same
     * text from the answer and checks the signature.
     */
    public function signatureData(License $license): string
    {
        $license->loadMissing('plan');

        $status = $license->isExpired() && $license->status === 'active' ? 'expired' : $license->status;

        return implode('|', [
            $license->license_key,
            (string) $status,
            (string) ($license->plan?->slug ?? ''),
            (string) ($license->expires_at?->toIso8601String() ?? ''),
            (string) $license->max_ips,
            $license->plan && $license->plan->allows_api ? '1' : '0',
            $license->plan && $license->plan->allows_reseller ? '1' : '0',
        ]);
    }

    public function signature(License $license, LicenseActivation $activation): ?string
    {
        $secret = (string) ($activation->instance_secret ?? '');

        if ($secret === '') {
            return null;
        }

        return hash_hmac('sha256', $this->signatureData($license), $secret);
    }

    /**
     * Payload returned by the license API and license pages.
     */
    public function payload(License $license, ?LicenseActivation $activation = null, bool $includeSecret = false): array
    {
        $license->loadMissing('plan', 'activations');

        $payload = [
            'license_key' => $license->license_key,
            'status' => $license->isExpired() && $license->status === 'active' ? 'expired' : $license->status,
            'plan' => $license->plan->name,
            'plan_slug' => $license->plan->slug,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'max_ips' => $license->max_ips,
            'allows_api' => (bool) $license->plan->allows_api,
            'allows_reseller' => (bool) $license->plan->allows_reseller,
            'activated_ips' => $license->activations->pluck('ip_address')->values()->all(),
            'activations' => $license->activations->map(fn (LicenseActivation $a) => [
                'ip_address' => $a->ip_address,
                'domain' => $a->domain,
                'instance_id' => $a->instance_id,
                'panel_version' => $a->panel_version,
                'activated_at' => $a->activated_at?->toIso8601String(),
                'last_seen_at' => $a->last_seen_at?->toIso8601String(),
            ])->values()->all(),
            'features' => $license->plan->features ?? [],
            'notices' => PanelNotice::activePayload(),
        ];

        if ($activation !== null) {
            $payload['instance_id'] = $activation->instance_id;

            if ($includeSecret && $activation->instance_secret) {
                $payload['instance_secret'] = $activation->instance_secret;
            }

            $signature = $this->signature($license, $activation);

            if ($signature !== null) {
                $payload['signature'] = $signature;
            }
        }

        return $payload;
    }

    private function recordEvent(License $license, ?LicenseActivation $activation, string $event, array $details = []): void
    {
        LicenseActivationEvent::create([
            'license_id' => $license->id,
            'activation_id' => $activation?->id,
            'event' => $event,
            'ip_address' => $activation?->ip_address,
            'instance_id' => $activation?->instance_id,
            'details' => $details !== [] ? $details : null,
        ]);
    }
}
