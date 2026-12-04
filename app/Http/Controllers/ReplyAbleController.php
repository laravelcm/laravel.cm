<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Reply;
use App\Models\Thread;
use Illuminate\Http\RedirectResponse;

final class ReplyAbleController extends Controller
{
    public function __invoke(int $id, string $type): RedirectResponse
    {
        $reply = Reply::query()
            ->where('replyable_id', $id)
            ->where('replyable_type', $type)
            ->firstOrFail();

        $replyAble = $reply->replyAble;

        abort_unless($replyAble instanceof Thread || $replyAble instanceof Discussion, 404);

        return redirect(route_to_reply_able($replyAble));
    }
}
