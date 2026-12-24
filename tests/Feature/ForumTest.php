<?php

namespace Tests\Feature;

use App\Models\ForumReply;
use App\Models\ForumThread;
use App\Models\User;
use App\Notifications\ForumReplyNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_the_forum_but_not_post(): void
    {
        $thread = $this->createThread();

        $this->get('/forum')->assertOk()->assertSee($thread->title);
        $this->get(route('forum.show', $thread))->assertOk()->assertSee($thread->body);

        $this->get(route('forum.create'))->assertRedirect(route('login'));
        $this->post(route('forum.store'), [
            'title' => 'New thread',
            'category' => 'general',
            'body' => 'Hello forum.',
        ])->assertRedirect(route('login'));
        $this->post(route('forum.reply', $thread), ['body' => 'Reply'])->assertRedirect(route('login'));
    }

    public function test_customer_can_create_a_thread_and_reply(): void
    {
        $user = User::factory()->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);

        $this->actingAs($user)->get(route('forum.create'))->assertOk();

        $this->actingAs($user)->post(route('forum.store'), [
            'title' => 'How do I move my license?',
            'category' => 'license',
            'body' => 'I moved to a new server.',
        ])->assertRedirect();

        $thread = ForumThread::firstOrFail();
        $this->assertSame('license', $thread->category);
        $this->assertSame('How do I move my license?', $thread->title);

        $this->actingAs($user)->get('/forum')->assertOk()->assertSee('How do I move my license?');
        $this->actingAs($user)->get(route('forum.show', $thread))->assertOk()->assertSee('I moved to a new server.');

        $this->post(route('forum.reply', $thread), [
            'body' => 'I found the Change IP button.',
        ])->assertRedirect(route('forum.show', $thread));

        $this->assertDatabaseHas('forum_replies', [
            'thread_id' => $thread->id,
            'user_id' => $user->id,
            'body' => 'I found the Change IP button.',
        ]);
        $this->actingAs($user)->get(route('forum.show', $thread))->assertSee('I found the Change IP button.');
    }

    public function test_thread_author_is_notified_when_another_user_replies(): void
    {
        Notification::fake();

        $author = User::factory()->create(['email' => 'author@example.com']);
        $other = User::factory()->create(['email' => 'other@example.com']);
        $thread = $this->createThread($author);
        $thread->update(['is_locked' => false]);

        $this->actingAs($author)->post(route('forum.reply', $thread), ['body' => 'My own follow-up.'])->assertRedirect();
        Notification::assertNotSentTo($author, ForumReplyNotification::class);

        $this->actingAs($other)->post(route('forum.reply', $thread), ['body' => 'Here is an answer.'])->assertRedirect();

        Notification::assertSentOnDemand(
            ForumReplyNotification::class,
            fn (ForumReplyNotification $notification, array $channels, object $notifiable) => ($notifiable->routes['mail'] ?? null) === 'author@example.com'
                && $notification->thread->is($thread),
        );
    }

    public function test_locked_thread_rejects_new_replies(): void
    {
        $user = User::factory()->create();
        $thread = $this->createThread(User::factory()->create(), ['is_locked' => true]);

        $this->actingAs($user)->post(route('forum.reply', $thread), [
            'body' => 'This must not post.',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('forum_replies', ['body' => 'This must not post.']);
    }

    public function test_admin_can_pin_lock_delete_threads_and_delete_replies(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $thread = $this->createThread($user);
        $reply = $thread->replies()->create([
            'user_id' => $user->id,
            'body' => 'A reply to moderate.',
        ]);

        $this->actingAs($user)->get('/admin/forum')->assertForbidden();
        $this->actingAs($user)->get(route('admin.forum.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.forum.index'))->assertOk()->assertSee($thread->title);
        $this->actingAs($admin)->get(route('admin.forum.show', $thread))->assertOk()->assertSee('A reply to moderate.');

        $this->actingAs($admin)->put(route('admin.forum.update', $thread), [
            'is_pinned' => '1',
            'is_locked' => '1',
        ])->assertRedirect(route('admin.forum.show', $thread));
        $this->assertTrue($thread->fresh()->isPinned());
        $this->assertTrue($thread->fresh()->isLocked());

        $this->actingAs($admin)->delete(route('admin.forum.replies.destroy', [$thread, $reply]))
            ->assertRedirect(route('admin.forum.show', $thread));
        $this->assertDatabaseMissing('forum_replies', ['id' => $reply->id]);

        $this->actingAs($admin)->delete(route('admin.forum.destroy', $thread))
            ->assertRedirect(route('admin.forum.index'));
        $this->assertDatabaseMissing('forum_threads', ['id' => $thread->id]);
    }

    private function createThread(?User $user = null, array $overrides = []): ForumThread
    {
        $user ??= User::factory()->create();

        $thread = ForumThread::create(array_merge([
            'user_id' => $user->id,
            'category' => 'general',
            'title' => 'Welcome to the forum',
            'body' => 'Ask your FreeNetly questions here.',
            'last_reply_at' => now(),
        ], $overrides));

        $thread->replies()->create([
            'user_id' => $user->id,
            'body' => 'First reply.',
        ]);

        return $thread;
    }
}
