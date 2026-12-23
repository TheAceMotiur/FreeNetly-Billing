<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $email = strtolower(trim($request->user()->email));

        $orders = Order::with('plan')
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        $licenses = License::with(['plan', 'activations'])
            ->whereRaw('LOWER(customer_email) = ?', [$email])
            ->latest()
            ->get();

        return view('account.index', [
            'user' => $request->user(),
            'orders' => $orders,
            'licenses' => $licenses,
        ]);
    }
}
