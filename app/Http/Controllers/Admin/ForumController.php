<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ForumReply;
use App\Models\ForumThread;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('category');

        $threads = ForumThread::with('user')
            ->withCount('replies')
            ->when(in_array($category, array_keys(ForumThread::CATEGORIES), true), fn ($q) => $q->where('category', $category))
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.forum.index', [
            'threads' => $threads,
            'category' => $category,
        ]);
    }

    public function show(ForumThread $thread): View
    {
        $thread->load(['user', 'replies.user']);

        return view('admin.forum.show', [
            'thread' => $thread,
        ]);
    }

    public function update(Request $request, ForumThread $thread): RedirectResponse
    {
        $thread->update([
            'is_pinned' => $request->boolean('is_pinned'),
            'is_locked' => $request->boolean('is_locked'),
        ]);

        return redirect()
            ->route('admin.forum.show', $thread)
            ->with('status', 'Thread updated.');
    }

    public function destroy(ForumThread $thread): RedirectResponse
    {
        $thread->delete();

        return redirect()
            ->route('admin.forum.index')
            ->with('status', 'Thread deleted.');
    }

    public function destroyReply(ForumThread $thread, ForumReply $reply): RedirectResponse
    {
        abort_unless($reply->thread_id === $thread->id, 404);

        $reply->delete();

        return redirect()
            ->route('admin.forum.show', $thread)
            ->with('status', 'Reply deleted.');
    }
}
