<div class="flex flex-col h-full overflow-hidden rounded-xl bg-white shadow-xl ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
    <div class="p-6 space-y-1">
        <div class="flex items-start justify-between gap-3">
            <flux:heading size="lg">
                {{ __('global.navigation.notifications') }}
                <flux:badge size="sm" class="ml-2">{{ $this->unreadNotificationsCount }}</flux:badge>
            </flux:heading>
            <x-livewire-slide-over::close-icon />
        </div>

        @if ($notifications->isNotEmpty())
            <button
                type="button"
                wire:click="markAllAsRead"
                class="inline-flex items-center text-sm font-medium text-amber-500 hover:underline hover:decoration-1 hover:decoration-dotted dark:text-amber-400 dark:hover:text-amber-500"
            >
                {{ __('notifications.database.mark_all_as_read_action') }}
            </button>
        @endif
    </div>
    <div class="flex flex-col flex-1 p-1.5 border-t border-line bg-dotted after:border-0">
        <div class="bg-white divide-y divide-gray-200 dark:divide-white/10 flex-1 rounded-lg ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10 overflow-y-auto">
            @forelse ($notifications as $date => $groupedNotifications)
                <div class="p-4">
                    <flux:text size="sm" class="font-medium text-gray-500 dark:text-gray-400">
                        {{ $date }}
                    </flux:text>
                    <div class="mt-2 space-y-2 divide-y divide-dotted divide-gray-200 dark:divide-white/10">
                        @foreach ($groupedNotifications as $notification)
                            <div class="relative flex gap-3 py-2">
                                @if (isset($notification->data['author_photo']))
                                    <flux:avatar circle :src="$notification->data['author_photo']" size="sm" />
                                @else
                                    <div class="size-8 rounded-full bg-primary-600 flex items-center justify-center shrink-0">
                                        <x-untitledui-bell class="size-5 text-white"  aria-hidden="true" />
                                    </div>
                                @endif

                                <div class="flex-1 flex items-start gap-2 min-w-0">
                                    <div class="flex-1">
                                        @if (isset($notification->data['type']) && $notification->data['type'] === \App\Enums\NotificationType::Mention->value)
                                            <flux:text size="sm" class="text-gray-900 dark:text-white">
                                                <strong>{{ $notification->data['author_name'] }}</strong>
                                                {{ __('notifications.database.mentioned_in') }}
                                                <strong>{{ $notification->data['replyable_subject'] }}</strong>
                                            </flux:text>
                                        @elseif (isset($notification->data['type']) && $notification->data['type'] === \App\Enums\NotificationType::Reply->value)
                                            <flux:text size="sm" class="text-gray-900 dark:text-white">
                                                {{ __('notifications.database.new_reply_in') }}
                                                <strong>{{ $notification->data['replyable_subject'] }}</strong>
                                            </flux:text>
                                        @elseif (isset($notification->data['type']) && $notification->data['type'] === \App\Enums\NotificationType::ArticleDeclined->value)
                                            <flux:text size="sm" class="text-gray-900 dark:text-white">
                                                {{ __('notifications.database.article_declined') }}
                                                <strong>{{ $notification->data['article']->title ?? '' }}</strong>
                                            </flux:text>
                                        @else
                                            <flux:text size="sm" class="text-gray-900 dark:text-white">
                                                {{ __('notifications.database.new_notification') }}
                                            </flux:text>
                                        @endif

                                        <flux:text class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </flux:text>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="markAsRead('{{ $notification->id }}')"
                                        aria-label="{{ __('notifications.database.mark_as_read_action') }}"
                                        class="inline-flex items-center p-1 text-sm text-gray-500 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-300"
                                    >
                                        <x-untitledui-check class="size-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="flex flex-col gap-2 items-center justify-center h-full p-6">
                    <x-untitledui-bell class="size-12 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                    <flux:heading class="text-gray-900 dark:text-white">
                        {{ __('notifications.database.no_notifications') }}
                    </flux:heading>
                    <flux:text class="text-gray-500 dark:text-gray-400 text-center">
                        {{ __('notifications.database.no_notifications_message') }}
                    </flux:text>
                </div>
            @endforelse
        </div>
    </div>
</div>
