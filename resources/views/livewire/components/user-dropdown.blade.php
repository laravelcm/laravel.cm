<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    #[Computed(persist: true)]
    public function user(): User
    {
        return Auth::user()->loadMissing('providers:id,user_id,provider,avatar');
    }
}; ?>

@php
    $user = $this->user;
@endphp

<el-dropdown class="inline-block">
    <button
        type="button"
        class="flex rounded-full bg-white text-sm dark:bg-gray-800 focus:outline-hidden focus:ring-2 focus:ring-primary-500 focus:ring-offset-2 dark:focus:ring-offset-gray-900"
    >
        <span class="sr-only">{{ __('global.open_navigation') }}</span>
        <x-user.avatar :$user class="size-7" />
    </button>

    <el-menu
        anchor="bottom end"
        class="m-0 w-60 origin-top-right divide-y divide-gray-200 dark:divide-white/10 rounded-lg  bg-white py-1 shadow ring-1 ring-black/5 dark:bg-gray-900 dark:ring-white/10 transition [--anchor-gap:theme(spacing.2)] [transition-behavior:allow-discrete] data-[closed]:scale-95 data-[closed]:transform data-[closed]:opacity-0 data-[enter]:duration-100 data-[leave]:duration-75 data-[enter]:ease-out data-[leave]:ease-in"
        popover
    >
        <div class="px-3.5 py-3">
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ __('global.signed_as') }}
            </p>
            <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                {{ $user->email }}
            </p>
        </div>

        @if ($user->isAdmin() || $user->isModerator())
            <div class="px-3.5 py-1.5" role="menu">
                <a
                    href="{{ route('filament.cpanel.pages.dashboard') }}"
                    class="group flex items-center gap-2 py-1.5 text-sm font-medium text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-white"
                    role="menuitem"
                    tabindex="-1"
                >
                    <img loading="lazy"  class="size-5 object-cover" src="{{ asset('images/filament-icon.png') }}" alt="Filament icon" />
                    {{ __('Administration') }}
                </a>
            </div>
        @endif

        <div class="px-3.5 space-y-1.5 py-1.5" role="menu">
            <x-link
                :href="route('dashboard.index')"
                class="group flex items-center gap-2 py-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-white"
                role="menuitem"
                tabindex="-1"
            >
                <x-untitledui-grid
                    class="size-5 text-gray-500 group-hover:text-gray-700 dark:text-gray-400 dark:group-hover:text-gray-300"
                    stroke-width="1.5"
                    aria-hidden="true"
                />
                {{ __('global.navigation.dashboard') }}
            </x-link>
            <x-link
                :href="route('profile', $user)"
                class="group flex items-center gap-2 py-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-white"
                role="menuitem"
                tabindex="-1"
            >
                <x-untitledui-user-circle
                    class="size-5 text-gray-500 group-hover:text-gray-700 dark:text-gray-400 dark:group-hover:text-gray-300"
                    stroke-width="1.5"
                    aria-hidden="true"
                />
                {{ __('global.navigation.profile') }}
            </x-link>
            <x-link
                :href="route('account.index')"
                class="group flex items-center gap-2 py-1.5 text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-white"
                tabindex="-1"
            >
                <x-untitledui-sliders
                    class="size-5 text-gray-500 group-hover:text-gray-700 dark:text-gray-400 dark:group-hover:text-gray-300"
                    stroke-width="1.5"
                    aria-hidden="true"
                />
                {{ __('global.navigation.account') }}
            </x-link>

            <livewire:components.logout />
        </div>
    </el-menu>
</el-dropdown>
