<?php

namespace App\Http\Controllers;

use App\Models\ForumThread;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ForumController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $category = $request->query('category');

        $threads = ForumThread::with('user')
            ->withCount('replies')
            ->when(in_array($category, array_keys(ForumThread::CATEGORIES), true), fn ($q) => $q->where('category', $category))
            ->orderByDesc('is_pinned')
            ->orderByDesc('last_reply_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('forum.index', [
            'threads' => $threads,
            'category' => $category,
        ]);
    }

    public function show(ForumThread $thread): View
    {
        $thread->increment('views');
        $thread->load(['user', 'replies.user']);

        return view('forum.show', [
            'thread' => $thread,
        ]);
    }

    public function create(): View
    {
        return view('forum.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:'.implode(',', array_keys(ForumThread::CATEGORIES))],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $thread = ForumThread::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'body' => $data['body'],
            'last_reply_at' => now(),
        ]);

        return redirect()
            ->route('forum.show', $thread)
            ->with('status', 'Your thread is posted in the forum.');
    }

    public function reply(Request $request, ForumThread $thread): RedirectResponse
    {
        if ($thread->isLocked()) {
            return back()->with('error', 'This thread is locked. Open a new thread for a new question.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $reply = $thread->replies()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        $thread->update(['last_reply_at' => now()]);

        $this->notifications->forumReply($thread, $reply);

        return redirect()
            ->route('forum.show', $thread)
            ->with('status', 'Your reply is posted.');
    }
}
