<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Plan;
use App\Services\BillingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(private BillingService $billing) {}

    public function index(Request $request): View
    {
        // Also clean up old unpaid orders when the admin opens the list.
        $this->billing->cancelStalePendingOrders();

        $status = $request->query('status');
        $status = in_array($status, ['pending', 'paid', 'cancelled'], true) ? $status : null;

        $orders = $this->filteredQuery($request, $status)
            ->with(['plan', 'license'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'count' => $this->filteredQuery($request, $status)->count(),
            'paid_total' => (float) $this->filteredQuery($request, $status)->where('status', 'paid')->sum('amount'),
        ];

        $plans = Plan::orderBy('sort_order')->get(['id', 'name']);
        $filters = $this->filters($request);

        return view('admin.orders.index', compact('orders', 'status', 'summary', 'plans', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $status = $request->query('status');
        $status = in_array($status, ['pending', 'paid', 'cancelled'], true) ? $status : null;
        $query = $this->filteredQuery($request, $status)->with('plan')->latest();

        $filename = 'orders-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Customer', 'Email', 'Plan', 'Cycle', 'Amount', 'Status', 'Created']);

            foreach ($query->cursor() as $order) {
                fputcsv($out, [
                    $order->order_number,
                    $this->csvSafe($order->customer_name),
                    $this->csvSafe($order->customer_email),
                    $this->csvSafe($order->plan?->name),
                    $order->billing_cycle,
                    number_format((float) $order->amount, 2, '.', ''),
                    $order->status,
                    $order->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Order $order): View
    {
        $order->load('plan', 'license.activations');

        return view('admin.orders.show', compact('order'));
    }

    public function markPaid(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->billing->markPaid($order, $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order marked as paid. License issued.');
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->billing->cancel($order, $data['notes'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order cancelled.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        if ($order->status !== 'cancelled') {
            return back()->with('error', 'Only cancelled orders can be deleted.');
        }

        DB::transaction(function () use ($order) {
            $order->load('license.activations');

            if ($order->license) {
                $order->license->activations()->delete();
                $order->license->delete();
            }

            $order->delete();
        });

        return redirect()->route('admin.orders.index')->with('status', 'Cancelled order deleted.');
    }

    private function filteredQuery(Request $request, ?string $status): Builder
    {
        $filters = $this->filters($request);

        return Order::query()
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $q->where(function ($inner) use ($filters) {
                    $inner->where('order_number', 'like', '%'.$filters['q'].'%')
                        ->orWhere('customer_email', 'like', '%'.$filters['q'].'%')
                        ->orWhere('customer_name', 'like', '%'.$filters['q'].'%');
                });
            })
            ->when($filters['plan_id'], fn ($q) => $q->where('plan_id', $filters['plan_id']))
            ->when($filters['from'], fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'], fn ($q) => $q->whereDate('created_at', '<=', $filters['to']));
    }

    /**
     * @return array{q: string, plan_id: int|null, from: string|null, to: string|null}
     */
    private function filters(Request $request): array
    {
        $date = fn ($value) => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;

        return [
            'q' => trim((string) $request->query('q', '')),
            'plan_id' => $request->filled('plan_id') && ctype_digit((string) $request->query('plan_id')) ? (int) $request->query('plan_id') : null,
            'from' => $date($request->query('from')),
            'to' => $date($request->query('to')),
        ];
    }

    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
