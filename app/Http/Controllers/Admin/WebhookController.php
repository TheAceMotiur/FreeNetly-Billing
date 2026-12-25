<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Webhooks\PolarWebhookController;
use App\Models\WebhookEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class WebhookController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, ['processed', 'failed'], true) ? $status : null;
        $type = trim((string) $request->query('type', ''));

        $events = WebhookEvent::query()
            ->when($status === 'processed', fn ($q) => $q->whereNotNull('processed_at'))
            ->when($status === 'failed', fn ($q) => $q->whereNull('processed_at'))
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $types = WebhookEvent::query()->whereNotNull('type')->distinct()->orderBy('type')->pluck('type');

        return view('admin.webhooks.index', compact('events', 'status', 'type', 'types'));
    }

    public function retry(WebhookEvent $event, PolarWebhookController $webhooks): RedirectResponse
    {
        try {
            $webhooks->retryEvent($event);
        } catch (Throwable $e) {
            return back()->with('error', 'Webhook retry failed: '.$e->getMessage());
        }

        return back()->with('status', 'Webhook event processed.');
    }
}
