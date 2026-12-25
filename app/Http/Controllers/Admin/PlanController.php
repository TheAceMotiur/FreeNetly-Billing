<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\PolarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function __construct(private PolarService $polar) {}

    public function index(): View
    {
        $plans = Plan::whereNotIn('slug', ['starter', 'lifetime'])
            ->orderBy('sort_order')
            ->orderBy('price_monthly')
            ->get();

        return view('admin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('admin.plans.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $plan = Plan::create([
            ...$data,
            ...$this->planSettings($request, $data),
        ]);

        if ($request->boolean('sync_polar')) {
            $error = $this->syncPlanToPolar($plan);

            if ($error !== null) {
                return redirect()->route('admin.plans.edit', $plan)->with('error', 'Plan created, but Polar sync failed: '.$error);
            }
        }

        return redirect()->route('admin.plans.index')->with('status', 'Plan created.'.($request->boolean('sync_polar') ? ' Products synced to Polar.' : ''));
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.edit', compact('plan'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $this->validated($request, $plan);

        $plan->update([
            ...$data,
            ...$this->planSettings($request, $data),
        ]);

        if ($request->boolean('sync_polar')) {
            $error = $this->syncPlanToPolar($plan);

            if ($error !== null) {
                return redirect()->route('admin.plans.edit', $plan)->with('error', 'Plan saved, but Polar sync failed: '.$error);
            }
        }

        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.'.($request->boolean('sync_polar') ? ' Products synced to Polar.' : ''));
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->orders()->exists() || $plan->licenses()->exists()) {
            return back()->with('error', 'This plan has orders or licenses. Set it inactive instead of deleting it.');
        }

        $productIds = array_filter([
            $plan->polar_product_monthly,
            $plan->polar_product_yearly,
            $plan->polar_product_lifetime,
        ]);

        $plan->delete();

        $warning = null;

        foreach ($productIds as $productId) {
            try {
                $this->polar->deleteProduct($productId);
            } catch (\Throwable $e) {
                $warning = $e->getMessage();
            }
        }

        if ($warning) {
            return redirect()->route('admin.plans.index')->with('error', 'Plan deleted, but Polar cleanup failed: '.$warning);
        }

        return redirect()->route('admin.plans.index')->with('status', 'Plan and Polar products deleted.');
    }

    public function syncPolar(Plan $plan): RedirectResponse
    {
        $error = $this->syncPlanToPolar($plan);

        if ($error !== null) {
            return back()->with('error', 'Polar sync failed: '.$error);
        }

        return back()->with('status', 'Plan products synced to Polar.');
    }

    /**
     * Create or update Polar products for every paid cycle. Return an error
     * message on failure, or null when all cycles are synced.
     */
    private function syncPlanToPolar(Plan $plan): ?string
    {
        $fields = [
            'monthly' => 'polar_product_monthly',
            'yearly' => 'polar_product_yearly',
        ];

        foreach ($fields as $cycle => $field) {
            $price = $plan->priceFor($cycle);

            if ($price === null || (float) $price <= 0) {
                continue;
            }

            try {
                $productId = $this->polar->syncProduct($plan, $cycle);
            } catch (\RuntimeException $e) {
                return ucfirst($cycle).': '.$e->getMessage();
            }

            $plan->update([$field => $productId]);
        }

        return null;
    }

    private function validated(Request $request, ?Plan $plan = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price_monthly' => ['required', 'numeric', 'min:0', 'max:999999'],
            'price_yearly' => ['required', 'numeric', 'min:0', 'max:999999'],
            'price_lifetime' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'max_ips' => ['required', 'integer', 'min:1', 'max:1000'],
            'allows_api' => ['nullable', 'boolean'],
            'allows_reseller' => ['nullable', 'boolean'],
            'features' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'polar_product_monthly' => ['nullable', 'string', 'max:255'],
            'polar_product_yearly' => ['nullable', 'string', 'max:255'],
            'polar_product_lifetime' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function planSettings(Request $request, array $data): array
    {
        $settings = [
            'features' => $this->featuresFrom($request),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $data['sort_order'] ?? 0,
        ];

        // Keep the form usable if an old database missed the feature migration.
        if (Schema::hasColumn('plans', 'allows_api')) {
            $settings['allows_api'] = $request->boolean('allows_api');
        }

        if (Schema::hasColumn('plans', 'allows_reseller')) {
            $settings['allows_reseller'] = $request->boolean('allows_reseller');
        }

        return $settings;
    }

    private function featuresFrom(Request $request): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $request->input('features', '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        $i = 2;

        while (Plan::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
