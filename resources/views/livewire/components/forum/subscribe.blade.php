<div>
    @can('unsubscribe', $thread)
        <flux:button
            class="w-full"
            wire:click="unsubscribe"
        >
            {{ __('pages/forum.unsubscribe_thread') }}
        </flux:button>
    @elsecan('subscribe', $thread)
        <flux:button
            class="w-full"
            wire:click="subscribe"
        >
            {{ __('pages/forum.subscribe_thread') }}
        </flux:button>
    @endcan
</div>
