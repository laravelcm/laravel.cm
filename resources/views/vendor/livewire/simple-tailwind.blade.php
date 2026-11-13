@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet =
        $scrollTo !== false
            ? <<<JS
               (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
            JS
            : '';

    $hasPageUrls = ! in_array(\Livewire\WithoutUrlPagination::class, class_uses_recursive($__livewire), true);
    $pageLinkTag = $hasPageUrls ? 'a' : 'button';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Pagination Navigation" class="flex justify-between">
            <span>
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span
                        class="relative inline-flex cursor-default items-center rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-800 px-4 py-2 text-sm font-medium leading-5 text-gray-500 dark:text-gray-400"
                    >
                        {!! __('pagination.previous') !!}
                    </span>
                @else
                    @if (method_exists($paginator, 'getCursorName'))
                        <button
                            type="button"
                            dusk="previousPage"
                            wire:key="cursor-{{ $paginator->getCursorName() }}-{{ $paginator->previousCursor()->encode() }}"
                            wire:click="setPage('{{ $paginator->previousCursor()->encode() }}','{{ $paginator->getCursorName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            class="active:bg-skin-footer relative inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm/5 font-medium text-gray-900 transition duration-150 ease-in-out hover:text-gray-500 focus:border-green-300 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/10 dark:bg-gray-800 dark:text-gray-400"
                        >
                            {!! __('pagination.previous') !!}
                        </button>
                    @else
                        <{{ $pageLinkTag }}
                            @if ($hasPageUrls) href="{{ url($paginator->previousPageUrl()) }}" @else type="button" @endif
                            wire:click.prevent="previousPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                            class="active:bg-skin-footer relative inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm/5 font-medium text-gray-900 transition duration-150 ease-in-out hover:text-gray-500 focus:border-green-300 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/10 dark:bg-gray-800 dark:text-gray-400"
                        >
                            {!! __('pagination.previous') !!}
                        </{{ $pageLinkTag }}>
                    @endif
                @endif
            </span>

            <span>
                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    @if (method_exists($paginator, 'getCursorName'))
                        <button
                            type="button"
                            dusk="nextPage"
                            wire:key="cursor-{{ $paginator->getCursorName() }}-{{ $paginator->nextCursor()->encode() }}"
                            wire:click="setPage('{{ $paginator->nextCursor()->encode() }}','{{ $paginator->getCursorName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            class="active:bg-skin-footer relative inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm/5 font-medium text-gray-900 transition duration-150 ease-in-out hover:text-gray-500 focus:border-green-300 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/10 dark:bg-gray-800 dark:text-gray-400"
                        >
                            {!! __('pagination.next') !!}
                        </button>
                    @else
                        <{{ $pageLinkTag }}
                            @if ($hasPageUrls) href="{{ url($paginator->nextPageUrl()) }}" @else type="button" @endif
                            wire:click.prevent="nextPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                            class="active:bg-skin-footer relative inline-flex items-center rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm/5 font-medium text-gray-900 transition duration-150 ease-in-out hover:text-gray-500 focus:border-green-300 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-white/10 dark:bg-gray-800 dark:text-gray-400"
                        >
                            {!! __('pagination.next') !!}
                        </{{ $pageLinkTag }}>
                    @endif
                @else
                    <span
                        class="relative inline-flex cursor-default items-center rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-800 px-4 py-2 text-sm font-medium leading-5 text-gray-500 dark:text-gray-400"
                    >
                        {!! __('pagination.next') !!}
                    </span>
                @endif
            </span>
        </nav>
    @endif
</div>
