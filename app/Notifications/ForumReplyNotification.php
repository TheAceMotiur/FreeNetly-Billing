<?php

namespace App\Notifications;

use App\Models\ForumReply;
use App\Models\ForumThread;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ForumReplyNotification extends Notification
{
    public function __construct(
        public ForumThread $thread,
        public ForumReply $reply,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->thread->loadMissing('user');
        $this->reply->loadMissing('user');

        return (new MailMessage)
            ->subject('New reply on your forum thread: '.$this->thread->title)
            ->view('emails.forum-reply', [
                'thread' => $this->thread,
                'reply' => $this->reply,
                'url' => route('forum.show', $this->thread),
            ]);
    }
}
