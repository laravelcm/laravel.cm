<div x-data="{ open: $wire.entangle('show') }" class="relative py-10">
    <div class="flex items-center justify-center">
        <div class="w-full max-w-3xl mx-auto">
            <button type="button" wire:click="open" class="relative flex w-full items-center gap-5 rounded-xl bg-white px-6 py-5 ring-1 ring-gray-200 transition duration-200 ease-in-out hover:ring-gray-300 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-gray-800 dark:ring-white/20 dark:hover:bg-white/10 dark:hover:ring-white/10">
                <x-user.avatar :user="auth()->user()" />
                <span class="text-sm leading-6 text-gray-500 dark:text-gray-300">
                    {{ __('pages/forum.reply_message') }}
                </span>
            </button>
            <div class="mt-5 text-center">
                <p class="text-sm leading-5 text-gray-500 dark:text-gray-400">
                    {{ __('pages/forum.prevent_text_one') }}
                    <x-link :href="route('rules')" class="font-medium text-primary-700 dark:text-primary-500 hover:text-primary-800 dark:hover:text-primary-400">
                        {{ __('pages/forum.rules') }}
                    </x-link>
                    {{ __('pages/forum.prevent_text_two') }}
                </p>
            </div>
        </div>
    </div>

    @if ($show)
        <div
            x-cloak
            x-show="open"
            class="fixed inset-x-0 bottom-0 z-10 w-screen overflow-y-auto"
            x-ref="dialog"
            aria-modal="true"
        >
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div
                    x-show="open"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-lg ring-1 ring-gray-200/60 bg-white dark:ring-white/10 dark:bg-gray-900 text-left shadow-xl transition-all sm:my-4 sm:w-full sm:max-w-3xl"
                >
                    <form wire:submit="save" class="flex h-full flex-col divide-y divide-gray-200/60 dark:divide-white/10">
                        <div class="flex items-center px-4 py-3 gap-2">
                            <x-untitledui-corner-up-right class="size-4 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                            <span class="font-medium text-sm text-gray-700 dark:text-gray-300 truncate">
                                {{ __('Répondre au sujet') }}
                            </span>
                            <code class="text-xs py-1 px-1.5 rounded-md bg-gray-50 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                {{ $thread->title }}
                            </code>
                        </div>
                        <div class="h-0 max-h-96 flex-1 overflow-y-auto px-4 py-6 space-y-4">
                            <div class="space-y-2">
                                <livewire:markdown-editor
                                    wire:key="reply-form-{{ $reply?->id ?? 'new' }}-{{ now()->timestamp }}"
                                    wire:model="body"
                                    :placeholder="__('pages/forum.reply_message')"
                                    :rows="8"
                                />

                                <flux:error name="body" />
                            </div>

                            <x-torchlight />
                        </div>
                        <div class="flex items-center justify-end gap-4 p-4">
                            <flux:button wire:click="close" type="button">
                                {{ __('actions.cancel') }}
                            </flux:button>
                            <flux:button type="submit" variant="primary" class="border-0">
                                {{ __('actions.save') }}
                            </flux:button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
