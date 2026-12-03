<?php

namespace App\Notifications;

use App\Models\Challenge;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SubmissionReviewNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Challenge $challenge,
        private readonly string $decision,
        private readonly int $score
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'event' => 'submission_review',
            'challenge_title' => $this->challenge->title,
            'decision' => $this->decision,
            'score' => $this->score,
            'url' => route('challenges.show', $this->challenge, false),
        ];
    }
}
