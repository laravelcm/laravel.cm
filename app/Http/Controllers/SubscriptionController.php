<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Subscribe;
use App\Models\Thread;
use Illuminate\Http\RedirectResponse;

final class SubscriptionController extends Controller
{
    public function unsubscribe(Subscribe $subscription): RedirectResponse
    {
        /** @var Thread $thread */
        $thread = $subscription->subscribeAble;

        $subscription->delete();

        session()->flash('status', __('Vous êtes maintenant désabonné de ce sujet.'));

        return to_route('forum.show', $thread->slug);
    }

    public function redirect(int $id, string $type): RedirectResponse
    {
        $subscribe = Subscribe::query()
            ->where('subscribeable_id', $id)
            ->where('subscribeable_type', $type)
            ->firstOrFail();

        $subscribeAble = $subscribe->subscribeAble;

        abort_unless($subscribeAble instanceof Thread || $subscribeAble instanceof Discussion, 404);

        return redirect(route_to_reply_able($subscribeAble));
    }
}
