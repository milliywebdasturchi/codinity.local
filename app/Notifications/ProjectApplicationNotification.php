<?php

namespace App\Notifications;

use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ProjectApplicationNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $event,
        private readonly Project $project
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'event' => $this->event,
            'project_title' => $this->project->title,
            'url' => route('projects.show', $this->project, false),
        ];
    }
}
