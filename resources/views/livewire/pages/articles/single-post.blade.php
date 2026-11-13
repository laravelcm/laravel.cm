<div>
    @php
        $next = $article->nextArticle();
        $previous = $article->previousArticle();
        $user = $article->user;
        $media = $article->getCoverImageUrl();
    @endphp

    <x-schema.article :$article />

    <header class="line-b section-gradient pb-6 pt-20 lg:pt-28">
        <x-container>
            {{ \Diglactic\Breadcrumbs\Breadcrumbs::render('blog') }}

            <div class="mt-4 lg:grid lg:grid-cols-5 lg:gap-16">
                <div class="flex flex-col space-y-4 lg:col-span-3">
                    @auth
                        @if ($article->isNotPublished() && $article->isAuthoredBy(auth()->user()))
                            <flux:callout icon="exclamation-triangle" variant="warning" inline>
                                <flux:callout.heading>{{ __('pages/article.draft') }}</flux:callout.heading>
                                <flux:callout.text>
                                    {{ __('pages/article.unpublished') }}
                                </flux:callout.text>
                                <x-slot name="actions">
                                    <flux:button size="xs" variant="primary" color="amber" x-data x-on:click="Livewire.dispatch('openPanel', { component: 'components.slideovers.article-form', arguments: { articleId: {{ $article->id }} }})">
                                        {{ __('actions.edit') }}
                                    </flux:button>
                                </x-slot>
                            </flux:callout>
                        @endif
                    @endauth

                    <div class="flex flex-col justify-between flex-1">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <div class="inline-flex rounded-md bg-primary-50 px-2.5 py-1 ring-1 ring-primary-100 dark:bg-primary-800/20 dark:ring-primary-800">
                                    <span class="text-primary-700 dark:text-primary-500 text-xs">
                                        {{ __('global.read_time', ['time' => $article->readTime()]) }}
                                    </span>
                                </div>
                                <span class="text-gray-500 dark:text-gray-400" aria-hidden="true">&middot;</span>
                                <span class="text-sm leading-5 text-gray-500 dark:text-gray-400">
                                    {{ __('global.page_views', ['number' => $article->views_count]) }}
                                </span>
                            </div>
                            <h1 class="mt-4 font-heading font-extrabold text-3xl text-gray-900 dark:text-white lg:text-4xl">
                                {{ $article->title }}
                            </h1>
                        </div>
                        <div class="mt-4 md:flex items-center justify-between gap-10">
                            @if ($article->tags->isNotEmpty())
                                <div class="flex items-center gap-2">
                                    @foreach ($article->tags as $tag)
                                        <x-tag :$tag />
                                    @endforeach

                                    <x-articles.sponsored :isSponsored="$article->isSponsored()" />
                                </div>
                            @endif

                            <div class="relative text-sm/6 flex mt-4 md:mt-0 items-center gap-4">
                                <x-link :href="route('profile', $article->user->username)" class="inline-flex items-center gap-2 text-gray-700 dark:text-gray-300">
                                    <x-user.avatar :user="$article->user" size="xs" />
                                    <span class="absolute inset-0"></span>
                                    {{ $article->user->name }}
                                </x-link>

                                @if ($article->isPublished())
                                    <div class="w-px h-4 border-l border-gray-200 dark:border-white/20"></div>
                                    <time class="capitalize text-gray-500 dark:text-gray-400" datetime="{{ $article->published_at->format('Y-m-d') }}">
                                        {{ $article->published_at->isoFormat('LL') }}
                                    </time>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if ($media)
                    <div class="mt-4 lg:mt-0 lg:col-span-2">
                        <div class="relative aspect-video rounded-lg ring-1 ring-gray-200 overflow-hidden dark:ring-0">
                            <img
                                loading="lazy"
                                decoding="async"
                                class="object-cover size-full"
                                src="{{ $media }}"
                                alt="Image d'illustration pour {{ $article->title }}"
                            />
                        </div>
                    </div>
                @endif
            </div>
        </x-container>
    </header>

    <x-container class="px-0 line-x">
        <div class="relative lg:grid lg:grid-cols-4">
            <div class="py-10 px-6 border-r border-line overflow-x-hidden lg:col-span-3">
                <x-markdown-content
                    id="content"
                    class="prose prose-emerald text-gray-500 prose-headings:font-heading dark:text-gray-400 dark:prose-invert lg:max-w-216 lg:mx-auto"
                    :content="$article->body"
                />
            </div>
            <div class="hidden py-6 lg:block">
                <x-sticky-content class="space-y-10">
                    @if ($article->isPublished())
                        <div class="px-6">
                            <div class="relative inline-flex mt-5 space-x-4">
                                <livewire:components.reactions
                                    wire:key="{{ $article->id }}"
                                    :model="$article"
                                />
                            </div>
                            @if ($article->updated_at->isAfter($article->published_at->addMinutes(5)))
                                <div class="mt-6">
                                    <time class="text-sm text-gray-500 dark:text-gray-400" datetime="{{ $article->updated_at->format('Y-m-d') }}">
                                        {{ __('pages/article.updated_on', ['date' => $article->updated_at->isoFormat('LL')]) }}
                                    </time>
                                </div>
                            @endif
                            <p class="mt-6 text-sm font-medium text-gray-500 dark:text-gray-400">
                                {{ __('pages/article.share_article') }}
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a
                                    href="https://twitter.com/share?text={{ urlencode('"' . $article->title . '" par ' . ($article->user->twitter() ? '@' . $article->user->twitter() : $article->user->name) . ' #caparledev - ') }}&url={{ urlencode(route('articles.show', $article)) }}"
                                    class="inline-flex items-center py-1.5 px-3 bg-white dark:bg-gray-900 ring-1 ring-gray-200 dark:ring-white/20 rounded-md text-gray-700 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5"
                                    target="_blank"
                                    aria-label="{{ __('pages/article.share_on', ['network' => 'X']) }}"
                                >
                                    <x-phosphor-x-logo class="size-5" aria-hidden="true" />
                                </a>
                                <a
                                    href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('articles.show', $article)) }}&quote={{ urlencode('"' . $article->title . '" par ' . $article->user->name . ' - ') }}"
                                    class="inline-flex items-center py-1.5 px-3 bg-white dark:bg-gray-900 ring-1 ring-gray-200 dark:ring-white/20 rounded-md text-gray-700 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5"
                                    target="_blank"
                                    aria-label="{{ __('pages/article.share_on', ['network' => 'Facebook']) }}"
                                >
                                    <x-phosphor-facebook-logo class="size-5" aria-hidden="true" />
                                </a>
                                <a
                                    href="https://www.linkedin.com/shareArticle?mini=true&url={{ urlencode(route('articles.show', $article)) }}&title={{ urlencode('"' . $article->title . '" par ' . $article->user->name . ' - ') }}"
                                    class="inline-flex items-center py-1.5 px-3 bg-white dark:bg-gray-900 ring-1 ring-gray-200 dark:ring-white/20 rounded-md text-gray-700 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-300 hover:bg-gray-50 dark:hover:bg-white/5"
                                    target="_blank"
                                    aria-label="{{ __('pages/article.share_on', ['network' => 'LinkedIn']) }}"
                                >
                                    <x-phosphor-linkedin-logo class="size-5" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    @endif

                    @if ($next || $previous)
                        <div class="border-t border-line space-y-8 px-6 py-8">
                            @if ($next)
                                <div>
                                    <h5 class="text-xs uppercase leading-5 tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('pages/article.next_article') }}
                                    </h5>
                                    <div class="mt-3 flex flex-col space-y-1">
                                        <x-link
                                            class="line-clamp-2 font-medium text-gray-700 dark:text-white hover:text-primary-700 dark:hover:text-primary-500"
                                            :href="route('articles.show', $next)"
                                        >
                                            {{ $next->title }}
                                        </x-link>
                                        <span class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ __('global.read_time', ['time' => $next->readTime()]) }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            @if ($previous)
                                <div>
                                    <h5 class="text-xs uppercase leading-5 tracking-wide text-gray-500 dark:text-gray-400">
                                        {{ __('pages/article.prev_article') }}
                                    </h5>
                                    <div class="mt-3 flex flex-col space-y-2">
                                        <x-link
                                            class="line-clamp-2 font-medium text-gray-700 dark:text-white hover:text-primary-700 dark:hover:text-primary-500"
                                            :href="route('articles.show', $previous)"
                                        >
                                            {{ $previous->title }}
                                        </x-link>
                                        <span class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ __('global.read_time', ['time' => $previous->readTime()]) }}
                                        </span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </x-sticky-content>
            </div>
        </div>
    </x-container>
</div>
