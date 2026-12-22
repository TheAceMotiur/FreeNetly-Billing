<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Plan;
use App\Services\LicenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class LicenseController extends Controller
{
    public function __construct(private LicenseService $licenses) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $licenses = License::with('plan')
            ->withCount('activations')
            ->when($search !== '', function ($q) use ($search) {
                $q->where('license_key', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.licenses.index', compact('licenses', 'search'));
    }

    public function create(): View
    {
        $plans = Plan::orderBy('sort_order')->get();

        return view('admin.licenses.create', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'customer_email' => ['required', 'email', 'max:190'],
            'billing_cycle' => ['required', 'in:monthly,yearly,lifetime'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);

        try {
            $license = $this->licenses->issueManual($plan, $data['customer_email'], $data['billing_cycle']);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.licenses.show', $license)->with('status', 'License issued.');
    }

    public function show(License $license): View
    {
        $license->load('plan', 'order', 'activations');

        return view('admin.licenses.show', compact('license'));
    }

    public function revoke(License $license): RedirectResponse
    {
        $this->licenses->revoke($license);

        return back()->with('status', 'License revoked.');
    }

    public function reactivate(License $license): RedirectResponse
    {
        $this->licenses->reactivate($license);

        return back()->with('status', 'License reactivated.');
    }

    public function extend(Request $request, License $license): RedirectResponse
    {
        $data = $request->validate([
            'billing_cycle' => ['required', 'in:monthly,yearly,lifetime'],
        ]);

        $this->licenses->extend($license, $data['billing_cycle']);

        return back()->with('status', 'License extended.');
    }

    public function changeActivationIp(Request $request, License $license, int $activation): RedirectResponse
    {
        $data = $request->validate([
            'new_ip' => ['required', 'ip', 'max:45'],
        ]);

        $current = $license->activations()->whereKey($activation)->firstOrFail();

        $result = $this->licenses->changeIp($license, $current->ip_address, $data['new_ip']);

        if (! $result['ok']) {
            $message = match ($result['reason']) {
                'invalid_ip' => 'The new IP address is not valid.',
                'ip_already_activated' => 'The new IP address is already activated on this license.',
                default => 'The IP address could not be changed.',
            };

            return back()->with('error', $message);
        }

        return back()->with('status', 'Server IP changed to '.$data['new_ip'].'.');
    }

    public function removeActivation(License $license, int $activation): RedirectResponse
    {
        $license->activations()->whereKey($activation)->delete();

        return back()->with('status', 'IP removed from license.');
    }
}
