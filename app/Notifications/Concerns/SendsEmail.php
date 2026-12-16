<?php

namespace App\Notifications\Concerns;

use App\Notifications\Channels\SafeMailChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;

trait SendsEmail
{
    use Queueable;

    /** Preference key: submissions, projects or forum. */
    abstract public function emailCategory(): string;

    abstract protected function emailLine(array $data): string;

    public function via($notifiable): array
    {
        return $notifiable->wantsEmail($this->emailCategory())
            ? ['database', SafeMailChannel::class]
            : ['database'];
    }

    // The in-app notification appears at once; only the e-mail waits for a queue worker.
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function toMail($notifiable): MailMessage
    {
        $data = $this->toDatabase($notifiable);
        $line = $this->emailLine($data);

        return (new MailMessage)
            ->subject($line)
            ->greeting(__('ui.mail_greeting', ['name' => $notifiable->name]))
            ->line($line)
            ->action(__('ui.mail_open'), url($data['url']))
            ->line(__('ui.mail_settings_hint'))
            ->salutation('Codinity');
    }
}
