<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\LicenseService;
use App\Services\PolarService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class LicenseLookupController extends Controller
{
    public function __construct(
        private LicenseService $licenses,
        private PolarService $polar,
    ) {}

    public function index(): View
    {
        return view('licenses.index');
    }

    public function view(Request $request): View|RedirectResponse
    {
        $key = (string) $request->query('license_key', '');
        $email = (string) $request->query('customer_email', '');
        $license = $this->findOwnedLicense($key, $email);

        if (! $license) {
            return redirect()->route('licenses.index');
        }

        $license->load('plan', 'activations', 'order');

        return view('licenses.show', compact('license'));
    }

    public function show(Request $request): View
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'customer_email' => ['required', 'email', 'max:190'],
        ]);

        $license = $this->findOwnedLicense($data['license_key'], $data['customer_email']);

        if (! $license) {
            return view('licenses.index', [
                'error' => 'No license matches this key and email.',
                'license_key' => $data['license_key'],
                'customer_email' => $data['customer_email'],
            ]);
        }

        $license->load('plan', 'activations', 'order');

        return view('licenses.show', compact('license'));
    }

    /**
     * Move an activated server IP to a new IP from the website.
     */
    public function changeIp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'customer_email' => ['required', 'email', 'max:190'],
            'old_ip' => ['required', 'ip', 'max:45'],
            'new_ip' => ['required', 'ip', 'max:45'],
        ]);

        $license = $this->findOwnedLicense($data['license_key'], $data['customer_email']);

        if (! $license) {
            return redirect()->route('licenses.index')->with('error', 'No license matches this key and email.');
        }

        $result = $this->licenses->changeIp($license, $data['old_ip'], $data['new_ip']);

        if (! $result['ok']) {
            $message = match ($result['reason']) {
                'invalid_ip' => 'The new IP address is not valid.',
                'activation_not_found' => 'That IP address is not activated on this license.',
                'ip_already_activated' => 'The new IP address is already activated on this license.',
                default => 'The IP address could not be changed.',
            };

            return back()->with('error', $message);
        }

        return redirect()->route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ])->with('status', 'Server IP changed to '.$data['new_ip'].'.');
    }

    /**
     * Switch a license between monthly and yearly. Polar changes the
     * subscription product and invoices the prorated difference now.
     */
    public function switchCycle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'customer_email' => ['required', 'email', 'max:190'],
            'cycle' => ['required', 'in:monthly,yearly'],
        ]);

        $license = $this->findOwnedLicense($data['license_key'], $data['customer_email']);

        if (! $license) {
            return redirect()->route('licenses.index')->with('error', 'No license matches this key and email.');
        }

        $license->load('plan', 'order');
        $target = $data['cycle'];

        if ($license->switchCycleTarget() !== $target) {
            return back()->with('error', 'This license cannot switch to '.Plan::cycleLabel($target).' now. Only active monthly and yearly subscriptions can switch.');
        }

        if (! $this->polar->isConfigured()) {
            return back()->with('error', 'Polar is not configured yet. Contact support.');
        }

        $order = $license->order;
        $productId = $license->plan->polarProductFor($target);

        try {
            $subscription = $this->polar->updateSubscriptionProduct((string) $order->polar_subscription_id, (string) $productId);
        } catch (RuntimeException $e) {
            return back()->with('error', 'Could not change the billing cycle: '.$e->getMessage());
        }

        $end = $subscription['current_period_end'] ?? null;
        $expiresAt = is_string($end) && trim($end) !== '' ? Carbon::parse($end) : null;

        $this->licenses->applyCycleChange($license, $target, $expiresAt);

        $label = Plan::cycleLabel($target);

        return redirect()->route('licenses.view', [
            'license_key' => $license->license_key,
            'customer_email' => $license->customer_email,
        ])->with('status', 'Billing cycle changed to '.$label.'. Polar charged or credited the prorated difference and started a new billing period.');
    }

    private function findOwnedLicense(string $key, string $email): ?\App\Models\License
    {
        $license = $this->licenses->find($key);

        if ($license && strcasecmp($license->customer_email, trim($email)) === 0) {
            return $license;
        }

        return null;
    }
}
