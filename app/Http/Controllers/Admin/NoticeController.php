<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PanelNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    public function index(): View
    {
        return view('admin.notices.index', [
            'notices' => PanelNotice::latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
            'level' => ['required', 'in:'.implode(',', PanelNotice::LEVELS)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PanelNotice::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'level' => $data['level'],
            'is_active' => $request->boolean('is_active', true),
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
        ]);

        return redirect()->route('admin.notices.index')->with('status', 'Notice saved.');
    }

    public function toggle(PanelNotice $notice): RedirectResponse
    {
        $notice->update(['is_active' => ! $notice->is_active]);

        return back()->with('status', $notice->is_active ? 'Notice is active.' : 'Notice is hidden.');
    }

    public function destroy(PanelNotice $notice): RedirectResponse
    {
        $notice->delete();

        return back()->with('status', 'Notice removed.');
    }
}
