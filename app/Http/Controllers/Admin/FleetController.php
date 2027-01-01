<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LicenseActivation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FleetController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $stale = $request->query('filter') === 'stale';

        $query = LicenseActivation::with(['license.plan'])
            ->when($q !== '', function ($inner) use ($q) {
                $inner->where(function ($sub) use ($q) {
                    $sub->where('ip_address', 'like', '%'.$q.'%')
                        ->orWhere('domain', 'like', '%'.$q.'%')
                        ->orWhere('instance_id', 'like', '%'.$q.'%')
                        ->orWhereHas('license', function ($licenseQuery) use ($q) {
                            $licenseQuery->where('license_key', 'like', '%'.$q.'%')
                                ->orWhere('customer_email', 'like', '%'.$q.'%');
                        });
                });
            })
            ->when($stale, function ($inner) {
                $inner->where(function ($sub) {
                    $sub->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subDay());
                });
            })
            ->orderByRaw('last_seen_at IS NULL')
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id');

        $activations = $query->paginate(25)->withQueryString();

        $stats = [
            'total' => LicenseActivation::count(),
            'online' => LicenseActivation::where('last_seen_at', '>=', now()->subDay())->count(),
            'stale' => LicenseActivation::where(function ($inner) {
                $inner->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subDay());
            })->count(),
            'versions' => LicenseActivation::whereNotNull('panel_version')
                ->select('panel_version')
                ->distinct()
                ->orderBy('panel_version')
                ->pluck('panel_version')
                ->all(),
        ];

        return view('admin.fleet.index', [
            'activations' => $activations,
            'stats' => $stats,
            'q' => $q,
            'stale' => $stale,
        ]);
    }
}
