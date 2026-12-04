@props([
    'title' => null,
    'canonical' => null,
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('/images/favicons/apple-touch-icon.png') }}" />
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('/images/favicons/favicon-32x32.png') }}" />
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('/images/favicons/favicon-16x16.png') }}" />
    <link rel="manifest" href="{{ asset('/images/favicons/site.webmanifest') }}" />
    <link rel="mask-icon" href="{{ asset('/images/favicons/safari-pinned-tab.svg') }}" color="#5bbad5" />
    <meta name="msapplication-TileColor" content="#ffffff" />
    <meta name="theme-color" content="#ffffff" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    @if ($title)
        @php(seo()->title($title))
    @endif

    <x-seo::meta />
    @include('feed::links')

    @if (request()->is('account*') || request()->is('dashboard*'))
        <meta name="robots" content="noindex, nofollow">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Geist+Mono:wght@100..900&family=Fira+Code:wght@400;500&family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet">

    @fluxAppearance(['nonce' => Vite::cspNonce()])
    <script nonce="{{ Vite::cspNonce() }}">window.__reverbConfig = @js(config('broadcasting.connections.reverb.frontend'));</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @production
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-VNZ1H578TL"></script>
        <script nonce="{{ Vite::cspNonce() }}">
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());

            gtag('config', 'G-VNZ1H578TL');
        </script>

        <script defer data-domain="laravel.cm" src="https://analytics.universy.app/js/script.outbound-links.tagged-events.js"></script>
        <script nonce="{{ Vite::cspNonce() }}">window.plausible = window.plausible || function() { (window.plausible.q = window.plausible.q || []).push(arguments) }</script>
    @endproduction

    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            @auth
                Flux.appearance = @js(get_current_theme());
            @else
                Flux.appearance = 'system';
            @endauth
        });
    </script>
</head>
<body class="h-full font-sans text-gray-500 antialiased dark:text-gray-400 dark:bg-line-black selection:bg-primary-500 selection:text-white">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-60 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-gray-900 focus:outline-2 focus:outline-primary-600"
    >
        {{ __('global.skip_to_content') }}
    </a>

    @persist('bb-banner')
        <div id="bb-banner-container" class="fixed inset-x-0 top-0 z-50"></div>
    @endpersist

    {{ $slot }}

    <x-notify::notify />
    <livewire:slide-over-panel />
    <livewire:components.spotlight />

    @persist('toast')
        <flux:toast position="top end" />
    @endpersist

    @fluxScripts
    @stack('scripts')

    <script nonce="{{ Vite::cspNonce() }}">
        document.addEventListener('livewire:init', () => {
            Livewire.on('theme-changed', (event) => {
                const value = Array.isArray(event) ? event[0] : event;
                Flux.appearance = value === 'toggle'
                    ? (Flux.appearance === 'dark' ? 'light' : 'dark')
                    : value;
            });
        });

        (function () {
            const bbScript = document.createElement('script');
            bbScript.async = true;
            bbScript.src = 'https://media.bitterbrains.com/main.js?from=LARAVELCM&type=top';
            document.body.appendChild(bbScript);

            const container = document.getElementById('bb-banner-container');
            const update = () => {
                const banner = container.querySelector('#bb-banner');
                const height = banner ? banner.getBoundingClientRect().height : 0;
                document.documentElement.style.setProperty('--banner-height', height + 'px');
            };

            const observer = new MutationObserver(update);
            observer.observe(container, { childList: true, subtree: true });

            document.addEventListener('livewire:navigated', update);
        })();
    </script>
</body>
</html>
