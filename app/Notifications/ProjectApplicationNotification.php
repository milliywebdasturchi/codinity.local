<?php

namespace App\Notifications;

use App\Models\Project;
use App\Notifications\Concerns\SendsEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ProjectApplicationNotification extends Notification implements ShouldQueue
{
    use SendsEmail;

    public function __construct(
        private readonly string $event,
        private readonly Project $project
    ) {}

    public function emailCategory(): string
    {
        return 'projects';
    }

    protected function emailLine(array $data): string
    {
        return __('ui.notification_'.$data['event'], ['project' => $data['project_title']]);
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
