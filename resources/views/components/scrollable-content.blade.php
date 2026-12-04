<div
    x-data="{
        displayLeftArrow: false,
        displayRightArrow: true,
        scrollableId: $id('scrollable'),
        element: null,
        currentTab: null,

        init() {
            this.element = this.$refs.slider
            this.currentTab = this.element.querySelector('.current')

            this.scrollToActive()
        },
        slideLeft() {
            this.element.scrollLeft -= 100
            this.onScroll()
        },
        slideRight() {
            this.element.scrollLeft += 100
            this.onScroll()
        },
        onScroll() {
            this.displayLeftArrow = this.element.scrollLeft >= 20
            let maxScrollPosition =
                this.element.scrollWidth - this.element.clientWidth - 20
            this.displayRightArrow = this.element.scrollLeft <= maxScrollPosition
        },
        scrollToActive() {
            if (this.currentTab) {
                this.element.scrollLeft = this.currentTab.offsetLeft - 50
            }
        },
    }"
    {{ $attributes->twMerge(['class' => 'relative overflow-hidden h-full']) }}
>
    <div
        x-cloak
        x-show="displayLeftArrow"
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="-translate-x-2 opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition duration-300 ease-in"
        x-transition:leave-start="translate-x-0 opacity-100"
        x-transition:leave-end="-translate-x-2 opacity-0"
        class="absolute top-0 flex h-full w-32 items-center justify-start bg-linear-to-r from-white px-2.5 dark:from-gray-950"
    >
        <button
            @click="slideLeft()"
            type="button"
            aria-label="{{ __('global.scroll_left') }}"
            class="flex size-8 items-center justify-center rounded-full text-gray-500 transition duration-200 ease-in-out hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-gray-950/75 dark:text-gray-400 dark:hover:bg-gray-900"
        >
            <x-untitledui-chevron-left class="size-6" aria-hidden="true" />
        </button>
    </div>

    <div
        @scroll="onScroll()"
        class="hide-scroll -my-px overflow-x-auto scroll-smooth pl-4 pr-8 lg:pr-12"
        x-ref="slider"
        :id="$id(scrollableId)"
    >
        {{ $slot }}
    </div>

    <div
        x-show="displayRightArrow"
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="translate-x-2 opacity-0"
        x-transition:enter-end="translate-x-0 opacity-100"
        x-transition:leave="transition duration-300 ease-in"
        x-transition:leave-start="translate-x-0 opacity-100"
        x-transition:leave-end="translate-x-2 opacity-0"
        class="absolute right-0 top-0 flex h-full w-32 items-center justify-end bg-linear-to-l from-white px-2.5 dark:from-gray-950"
    >
        <button
            @click="slideRight()"
            type="button"
            aria-label="{{ __('global.scroll_right') }}"
            class="flex size-8 items-center justify-center rounded-full text-gray-500 transition duration-200 ease-in-out hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-gray-950/75 dark:text-gray-400 dark:hover:bg-gray-900"
        >
            <x-untitledui-chevron-right class="size-6" aria-hidden="true" />
        </button>
    </div>
</div>
