<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Thread;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramChannel;
use NotificationChannels\Telegram\TelegramMessage;

final class PostThreadToTelegram extends Notification
{
    use Queueable;

    public function via(mixed $notifiable): array
    {
        return [TelegramChannel::class];
    }

    public function toTelegram(Thread $notifiable): TelegramMessage
    {
        return TelegramMessage::create()
            ->to('@laravelcm')
            ->content($notifiable->subject().' '.route('forum.show', $notifiable));
    }
}
