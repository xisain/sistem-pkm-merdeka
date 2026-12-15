@props([
    'type' => 'default',
])

<div
    role="status"
    aria-live="polite"
    aria-busy="true"
    {{ $attributes->merge(['class' => 'px-0 sm:px-2 lg:px-4 py-2 sm:py-4 space-y-5']) }}
>
    <span class="sr-only">Memuat halaman, mohon tunggu...</span>

    {{-- Header Placeholder --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4" aria-hidden="true">
        <div class="space-y-2">
            <x-skeleton class="h-3.5 w-36" />
            <x-skeleton variant="heading" class="w-64 sm:w-80" />
        </div>
        <div class="flex items-center gap-2.5">
            <x-skeleton variant="button" class="w-28" />
            <x-skeleton variant="button" class="w-36" />
        </div>
    </div>

    @if ($type === 'dashboard')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-skeleton.card class="lg:col-span-5" :lines="0" :show-progress="true" />
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-skeleton.card :lines="1" :show-icon="true" />
                <x-skeleton.card :lines="1" :show-icon="true" />
                <x-skeleton.card :lines="1" :show-icon="true" />
            </div>
        </div>
        <x-skeleton.table :rows="5" :cols="4" :show-toolbar="false" />
    @elseif ($type === 'table')
        <x-skeleton.table :rows="6" :cols="5" :show-toolbar="true" />
    @elseif ($type === 'chart')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <x-skeleton.card :lines="1" />
            <x-skeleton.card :lines="1" />
            <x-skeleton.card :lines="1" />
            <x-skeleton.card :lines="1" />
        </div>
        <x-skeleton.chart type="horizontal-bar" height="h-[360px]" :show-header="true" />
    @elseif ($type === 'form')
        <div class="bg-ttdk-bg-card border border-ttdk-stroke-subtle rounded-2xl shadow-ttdk-sm p-6 space-y-5" aria-hidden="true">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                @for ($i = 0; $i < 6; $i++)
                    <div class="space-y-2">
                        <x-skeleton class="h-3.5 w-28" />
                        <x-skeleton class="h-11 w-full rounded-xl" />
                    </div>
                @endfor
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <x-skeleton variant="button" class="w-24" />
                <x-skeleton variant="button" class="w-32" />
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-skeleton.card :lines="1" :show-icon="true" />
            <x-skeleton.card :lines="1" :show-icon="true" />
            <x-skeleton.card :lines="1" :show-icon="true" />
            <x-skeleton.card :lines="1" :show-icon="true" />
        </div>
        <x-skeleton.table :rows="5" :cols="4" :show-toolbar="true" />
    @endif
</div>
