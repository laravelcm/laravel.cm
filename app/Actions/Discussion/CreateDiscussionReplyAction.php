<?php

declare(strict_types=1);

namespace App\Actions\Discussion;

use App\Events\CommentWasAdded;
use App\Gamify\Points\ReplyCreated;
use App\Models\Discussion;
use App\Models\Reply;
use App\Models\User;

final class CreateDiscussionReplyAction
{
    public function __invoke(string $body, User $user, Discussion $discussion): Reply
    {
        $reply = new Reply(['body' => $body]);
        $reply->authoredBy($user);
        $reply->to($discussion);
        $reply->save();

        $user->givePoint(new ReplyCreated($reply, $user));

        event(new CommentWasAdded($reply, $discussion));

        return $reply;
    }
}
