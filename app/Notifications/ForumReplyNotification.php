<?php

namespace App\Notifications;

use App\Models\ForumTopic;
use App\Notifications\Concerns\SendsEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ForumReplyNotification extends Notification implements ShouldQueue
{
    use SendsEmail;

    public function __construct(private readonly ForumTopic $topic) {}

    public function emailCategory(): string
    {
        return 'forum';
    }

    protected function emailLine(array $data): string
    {
        return __('ui.notification_forum_reply', ['topic' => $data['topic_title']]);
    }

    public function toDatabase($notifiable): array
    {
        return [
            'event' => 'forum_reply',
            'topic_title' => $this->topic->title,
            'url' => route('forum.show', $this->topic, false),
        ];
    }
}
