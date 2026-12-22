<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Plan;
use App\Services\BillingService;
use App\Services\PolarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        private BillingService $billing,
        private PolarService $polar,
    ) {}

    public function create(Request $request, Plan $plan): View|RedirectResponse
    {
        $cycle = $request->query('cycle', 'monthly');

        if (! $plan->is_active || ! $plan->supportsCycle($cycle)) {
            return redirect()->route('pricing')->with('error', 'This plan or billing cycle is not available.');
        }

        $gateway = $this->gateway();
        $amount = $plan->priceFor($cycle);

        if ((float) $amount > 0 && $gateway === 'polar' && ! $this->polar->isConfigured()) {
            return redirect()->route('pricing')->with('error', 'Polar is not configured yet. Add your Polar access token first.');
        }

        return view('checkout.create', [
            'plan' => $plan,
            'cycle' => $cycle,
            'amount' => $amount,
            'gateway' => $gateway,
        ]);
    }

    public function store(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate([
            'billing_cycle' => ['required', 'in:monthly,yearly,lifetime'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:190'],
        ]);

        $gateway = $this->gateway();

        try {
            $order = $this->billing->createOrder(
                $plan,
                $data['billing_cycle'],
                $data['customer_name'],
                $data['customer_email'],
                $gateway,
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ((float) $order->amount <= 0) {
            try {
                $this->billing->markPaid($order, 'Free plan. No payment needed.');
            } catch (RuntimeException $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }

            return redirect()->route('orders.show', $order->order_number)
                ->with('status', 'Your free license is ready.');
        }

        if ($gateway === 'polar') {
            try {
                $session = $this->polar->createCheckoutSession($order);

                return redirect()->away($session['url']);
            } catch (RuntimeException $e) {
                return redirect()->route('orders.show', $order->order_number)
                    ->with('error', 'Could not start Polar checkout: '.$e->getMessage().' Use the Pay button to try again.');
            }
        }

        return redirect()->route('orders.show', $order->order_number);
    }

    public function show(string $orderNumber): View
    {
        $order = Order::with(['plan', 'license.activations'])->where('order_number', $orderNumber)->firstOrFail();

        return view('checkout.show', [
            'order' => $order,
            'gateway' => $this->gateway(),
            'bank' => config('billing.bank_details'),
            'polarReady' => $order->isPending() && $this->polar->canCheckout($order),
        ]);
    }

    public function pay(string $orderNumber): RedirectResponse
    {
        $order = Order::with('plan')->where('order_number', $orderNumber)->firstOrFail();

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order->order_number);
        }

        if (! $order->isPending()) {
            return back()->with('error', 'This order is not pending.');
        }

        if ($this->gateway() === 'polar') {
            try {
                $session = $this->polar->createCheckoutSession($order);
            } catch (RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }

            return redirect()->away($session['url']);
        }

        if ($this->gateway() !== 'demo') {
            abort(403, 'Online payment is not enabled.');
        }

        try {
            $this->billing->markPaid($order, 'Paid with demo gateway.');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.show', $order->order_number)->with('status', 'Payment received. Your license is ready.');
    }

    private function gateway(): string
    {
        return (string) config('billing.payment_gateway', 'manual');
    }
}
