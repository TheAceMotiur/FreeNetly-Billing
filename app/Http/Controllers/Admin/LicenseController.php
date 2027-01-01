<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivationEvent;
use App\Models\Plan;
use App\Services\BillingService;
use App\Services\LicenseService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LicenseController extends Controller
{
    public function __construct(private LicenseService $licenses) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        $licenses = $this->filteredQuery($filters)
            ->with('plan')
            ->withCount('activations')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'count' => $this->filteredQuery($filters)->count(),
            'usable' => $this->filteredQuery($filters)->where('status', 'active')
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })->count(),
        ];

        $plans = Plan::orderBy('sort_order')->get(['id', 'name']);
        $search = $filters['q'];

        return view('admin.licenses.index', compact('licenses', 'search', 'filters', 'summary', 'plans'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters)->with('plan')->withCount('activations')->latest();

        $filename = 'licenses-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['License key', 'Email', 'Plan', 'Status', 'Expires', 'Max IPs', 'Active IPs', 'Created']);

            foreach ($query->cursor() as $license) {
                $status = $license->isExpired() && $license->status === 'active' ? 'expired' : $license->status;

                fputcsv($out, [
                    $license->license_key,
                    $this->csvSafe($license->customer_email),
                    $this->csvSafe($license->plan?->name),
                    $status,
                    $license->expires_at?->format('Y-m-d') ?? 'Lifetime',
                    $license->max_ips,
                    $license->activations_count,
                    $license->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function syncSubscriptions(BillingService $billing): RedirectResponse
    {
        $counts = $billing->syncAllSubscriptions();

        return back()->with('status', 'Subscriptions checked: '.$counts['checked'].'. Licence dates updated: '.$counts['updated'].'. Revoked: '.$counts['revoked'].'. Failed: '.$counts['failed'].'.');
    }

    public function create(): View
    {
        $plans = $this->sellablePlans()->get();

        return view('admin.licenses.create', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'customer_email' => ['required', 'email', 'max:190'],
            'billing_cycle' => ['required', 'in:monthly,yearly,lifetime'],
        ]);

        $plan = $this->sellablePlans()->find($data['plan_id']);

        if (! $plan) {
            return back()->withInput()->with('error', 'This plan is not for sale. Pick Free or Pro.');
        }

        if (! in_array($data['billing_cycle'], ['monthly', 'yearly'], true)) {
            return back()->withInput()->with('error', 'Pick a monthly or yearly billing cycle.');
        }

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
        $events = LicenseActivationEvent::where('license_id', $license->id)->latest()->limit(40)->get();

        return view('admin.licenses.show', compact('license', 'events'));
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

    /**
     * Plans that can get a new manual license. Old Starter/Lifetime plans
     * stay out even before the cleanup migration runs on the live database.
     */
    private function sellablePlans(): Builder
    {
        return Plan::where('is_active', true)
            ->whereNotIn('slug', ['starter', 'lifetime'])
            ->orderBy('sort_order');
    }

    private function filteredQuery(array $filters): Builder
    {
        return License::query()
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $q->where(function ($inner) use ($filters) {
                    $inner->where('license_key', 'like', '%'.$filters['q'].'%')
                        ->orWhere('customer_email', 'like', '%'.$filters['q'].'%');
                });
            })
            ->when($filters['plan_id'], fn ($q) => $q->where('plan_id', $filters['plan_id']))
            ->when($filters['status'] === 'active', fn ($q) => $q->where('status', 'active')->where(function ($inner) {
                $inner->whereNull('expires_at')->orWhere('expires_at', '>', now());
            }))
            ->when($filters['status'] === 'expired', fn ($q) => $q->where(function ($inner) {
                $inner->where('status', 'expired')->orWhere(function ($sub) {
                    $sub->where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<=', now());
                });
            }))
            ->when($filters['status'] === 'revoked', fn ($q) => $q->where('status', 'revoked'))
            ->when($filters['status'] === 'pending', fn ($q) => $q->where('status', 'pending'));
    }

    /**
     * @return array{q: string, status: string|null, plan_id: int|null}
     */
    private function filters(Request $request): array
    {
        $status = $request->query('status');
        $status = in_array($status, ['active', 'expired', 'revoked', 'pending'], true) ? $status : null;

        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => $status,
            'plan_id' => $request->filled('plan_id') && ctype_digit((string) $request->query('plan_id')) ? (int) $request->query('plan_id') : null,
        ];
    }

    private function csvSafe(?string $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@'], true) ? "'".$value : $value;
    }
}
