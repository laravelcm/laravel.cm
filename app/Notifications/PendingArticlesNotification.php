<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Article;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;
use NotificationChannels\Telegram\TelegramChannel;
use NotificationChannels\Telegram\TelegramMessage;

final class PendingArticlesNotification extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Article>  $pendingArticles
     */
    public function __construct(public Collection $pendingArticles) {}

    public function via(mixed $notifiable): array
    {
        return [TelegramChannel::class];
    }

    public function toTelegram(): TelegramMessage
    {
        $message = $this->content();

        return TelegramMessage::create()
            ->to(config()->string('services.telegram-bot-api.channel'))
            ->content($message);
    }

    private function content(): string
    {
        $heading = "*Articles soumis en attente d'approbation!*";
        $messages = $heading.'

';

        foreach ($this->pendingArticles as $article) {
            $messages .= __(
                "[@:username](:profile_url) a soumit l'article [:title](:url) le: :date\n\n",
                [
                    'username' => $article->user->username,
                    'profile_url' => route('profile', $article->user->username),
                    'title' => $article->title,
                    'url' => route('articles.show', $article->slug),
                    'date' => $article->submitted_at?->translatedFormat('d M Y'),
                ]
            );
        }

        return $messages;
    }
}
