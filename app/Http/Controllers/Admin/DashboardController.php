<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'paid_orders' => Order::where('status', 'paid')->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'active_licenses' => License::where('status', 'active')->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->count(),
            'revenue' => Order::where('status', 'paid')->sum('amount'),
            'customers' => User::where('is_admin', false)->count(),
            'open_tickets' => SupportTicket::where('status', 'open')->count(),
            'expiring_soon' => License::where('status', 'active')
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(30)])
                ->count(),
        ];

        $recentOrders = Order::with('plan')->latest()->limit(6)->get();
        $recentLicenses = License::with('plan')->latest()->limit(6)->get();
        $activePlans = Plan::where('is_active', true)->count();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'recentLicenses', 'activePlans'));
    }
}
