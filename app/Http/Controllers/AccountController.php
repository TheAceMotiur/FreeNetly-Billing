<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\Order;
use App\Services\PolarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $email = $this->email($request);

        $orders = Order::with('plan')
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        $licenses = License::with(['plan', 'order', 'activations'])
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        $stats = [
            'licenses' => $licenses->count(),
            'active_licenses' => $licenses->filter->isUsable()->count(),
            'orders' => $orders->count(),
            'spent' => $orders->where('status', 'paid')->sum('amount'),
        ];

        return view('account.index', [
            'user' => $request->user(),
            'orders' => $orders->take(5),
            'licenses' => $licenses->take(5),
            'stats' => $stats,
        ]);
    }

    public function licenses(Request $request): View
    {
        $licenses = License::with(['plan', 'order', 'activations'])
            ->whereRaw('LOWER(customer_email) = ?', [$this->email($request)])
            ->latest()
            ->get();

        return view('account.licenses', [
            'user' => $request->user(),
            'licenses' => $licenses,
        ]);
    }

    public function orders(Request $request): View
    {
        $orders = Order::with('plan')
            ->whereRaw('LOWER(customer_email) = ?', [$this->email($request)])
            ->latest()
            ->paginate(10);

        return view('account.orders', [
            'user' => $request->user(),
            'orders' => $orders,
        ]);
    }

    public function billing(Request $request): View
    {
        $email = $this->email($request);

        $licenses = License::with(['plan', 'order', 'activations'])
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        $orders = Order::with('plan')
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        $nextRenewal = $licenses
            ->filter(fn (License $license) => $license->isUsable() && $license->expires_at !== null)
            ->sortBy('expires_at')
            ->first();

        return view('account.billing', [
            'user' => $request->user(),
            'licenses' => $licenses,
            'orders' => $orders,
            'nextRenewal' => $nextRenewal,
        ]);
    }

    public function billingPortal(Request $request, PolarService $polar): RedirectResponse
    {
        try {
            $url = $polar->customerPortalUrl(
                $this->email($request),
                (string) $request->user()->name,
                route('account.billing'),
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'The billing portal could not be opened: '.$e->getMessage());
        }

        return redirect()->away($url);
    }

    public function profile(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $user->update(['name' => $data['name']]);

        return redirect()->route('account.profile')->with('status', 'Your profile is updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);

        return redirect()->route('account.profile')->with('status', 'Your password is updated.');
    }

    private function email(Request $request): string
    {
        return strtolower(trim($request->user()->email));
    }
}
