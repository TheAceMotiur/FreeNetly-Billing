<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Order;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request): View
    {
        // Keep old unpaid orders cleaned up even when cron is not active.
        $this->billing->cancelStalePendingOrders();

        $ranges = [
            '7' => 'Last 7 days',
            '30' => 'Last 30 days',
            '90' => 'Last 90 days',
            'all' => 'All time',
        ];

        $range = (string) $request->query('range', '30');

        if (! array_key_exists($range, $ranges)) {
            $range = '30';
        }

        $since = $range === 'all' ? null : now()->subDays((int) $range);
        $rangeLabel = $ranges[$range];

        $rangePaid = Order::query()
            ->where('status', 'paid')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since));

        $stats = [
            'revenue' => (float) (clone $rangePaid)->sum('amount'),
            'paid_orders' => (clone $rangePaid)->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'active_licenses' => License::where('status', 'active')->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->count(),
            'customers' => User::where('is_admin', false)->count(),
            'new_customers' => User::where('is_admin', false)
                ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
                ->count(),
            'open_tickets' => SupportTicket::where('status', 'open')->count(),
            'expiring_soon' => License::where('status', 'active')
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [now(), now()->addDays(30)])
                ->count(),
        ];

        // Revenue for the last 6 months. Group in PHP so SQLite and MySQL match.
        $monthStart = now()->startOfMonth()->subMonths(5);
        $sixMonthOrders = Order::where('status', 'paid')
            ->where('created_at', '>=', $monthStart)
            ->get(['amount', 'created_at']);

        $monthlyRevenue = [];

        for ($i = 0; $i < 6; $i++) {
            $month = $monthStart->copy()->addMonths($i);
            $monthlyRevenue[$month->format('Y-m')] = [
                'label' => $month->format('M Y'),
                'total' => 0.0,
            ];
        }

        foreach ($sixMonthOrders as $order) {
            $key = $order->created_at?->format('Y-m');

            if ($key !== null && isset($monthlyRevenue[$key])) {
                $monthlyRevenue[$key]['total'] += (float) $order->amount;
            }
        }

        $maxMonthly = max(array_column($monthlyRevenue, 'total')) ?: 1;

        // Top plans by paid revenue in the selected range.
        $planTotals = [];

        foreach ((clone $rangePaid)->get(['plan_id', 'amount']) as $order) {
            $planId = $order->plan_id ?? 0;
            $planTotals[$planId] ??= ['orders' => 0, 'total' => 0.0];
            $planTotals[$planId]['orders']++;
            $planTotals[$planId]['total'] += (float) $order->amount;
        }

        arsort($planTotals);

        $topPlans = collect(array_slice($planTotals, 0, 5, true))->map(function ($row, $planId) {
            return [
                'name' => Plan::whereKey($planId)->value('name') ?? 'Deleted plan',
                'orders' => $row['orders'],
                'total' => $row['total'],
            ];
        })->values();

        $recentOrders = Order::with('plan')->latest()->limit(6)->get();
        $recentLicenses = License::with('plan')->latest()->limit(6)->get();
        $activePlans = Plan::where('is_active', true)->count();

        return view('admin.dashboard', compact(
            'stats',
            'recentOrders',
            'recentLicenses',
            'activePlans',
            'ranges',
            'range',
            'rangeLabel',
            'monthlyRevenue',
            'maxMonthly',
            'topPlans',
        ));
    }
}
