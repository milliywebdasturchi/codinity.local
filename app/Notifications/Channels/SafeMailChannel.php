<?php

namespace App\Notifications\Channels;

use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SafeMailChannel extends MailChannel
{
    // With the sync queue an unreachable SMTP server must not break the action that was already saved.
    public function send($notifiable, Notification $notification)
    {
        try {
            return parent::send($notifiable, $notification);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return null;
        }
    }
}
