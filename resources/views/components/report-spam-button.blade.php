@props([
    'model',
])

<div class="flex flex-1 items-end justify-end">
    <div class="opacity-0 group-hover:opacity-100 focus-within:opacity-100">
        <flux:button
            size="xs"
            variant="danger"
            x-data
            x-on:click="$dispatch('report-spam', { type: '{{ $model->getMorphClass() }}', id: {{ $model->getKey() }} })"
        >
            {{ __('pages/forum.report_spam') }}
        </flux:button>
    </div>
</div>
