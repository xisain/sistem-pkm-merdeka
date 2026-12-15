@props([
    'lines' => 2,
    'showIcon' => false,
    'showProgress' => false,
])

<div
    {{ $attributes->merge(['class' => 'bg-ttdk-bg-card border border-ttdk-stroke-subtle rounded-2xl shadow-ttdk-sm p-5 space-y-4']) }}
    aria-hidden="true"
>
    <div class="flex items-start justify-between gap-3">
        <div class="space-y-2 flex-1">
            <x-skeleton class="h-3.5 w-28 rounded-md" />
            <x-skeleton class="h-8 w-24 rounded-lg" />
        </div>
        @if ($showIcon)
            <x-skeleton variant="rect" class="h-10 w-10 rounded-xl shrink-0" />
        @else
            <x-skeleton variant="badge" class="w-16" />
        @endif
    </div>

    @if ($showProgress)
        <div class="space-y-2">
            <x-skeleton class="h-2.5 w-full rounded-full" />
            <div class="flex justify-between">
                <x-skeleton class="h-3 w-20" />
                <x-skeleton class="h-3 w-16" />
            </div>
        </div>
    @elseif ($lines > 0)
        <x-skeleton :lines="$lines" />
    @endif
</div>
