<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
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

        Plan::create([
            ...$data,
            ...$this->planSettings($request, $data),
        ]);

        return redirect()->route('admin.plans.index')->with('status', 'Plan created.');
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

        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->orders()->exists() || $plan->licenses()->exists()) {
            return back()->with('error', 'This plan has orders or licenses. Set it inactive instead of deleting it.');
        }

        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', 'Plan deleted.');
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
