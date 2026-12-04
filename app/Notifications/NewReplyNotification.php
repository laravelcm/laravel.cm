<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Contracts\ReplyInterface;
use App\Enums\NotificationType;
use App\Mail\NewReplyEmail;
use App\Models\Reply;
use App\Models\Subscribe;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\Notification;

final class NewReplyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Reply $reply,
        public Subscribe $subscription
    ) {}

    public function via(mixed $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(User $notifiable): NewReplyEmail
    {
        return new NewReplyEmail($this->reply, $this->subscription)
            ->to($notifiable->email, $notifiable->name);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $replyAble = $this->reply->replyAble;

        throw_unless($replyAble instanceof ReplyInterface, ModelNotFoundException::class);

        return [
            'type' => NotificationType::Reply->value,
            'reply' => $this->reply->id,
            'replyable_id' => $this->reply->replyable_id,
            'replyable_type' => $this->reply->replyable_type,
            'replyable_subject' => $replyAble->replyAbleSubject(),
        ];
    }
}
