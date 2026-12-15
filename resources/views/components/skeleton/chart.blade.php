@props([
    'type' => 'bar',
    'height' => 'h-[320px]',
    'showHeader' => false,
])

@php
    $bars = [65, 85, 50, 92, 72, 60, 80, 45];
@endphp

<div
    {{ $attributes->merge(['class' => $showHeader ? 'bg-ttdk-bg-card border border-ttdk-stroke-subtle rounded-2xl shadow-ttdk-sm overflow-hidden' : 'w-full']) }}
    aria-hidden="true"
>
    @if ($showHeader)
        <div class="px-4 sm:px-6 py-4 border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50 flex items-center justify-between gap-3">
            <div class="space-y-2 flex-1">
                <x-skeleton class="h-4 w-56" />
                <x-skeleton class="h-3 w-72 max-w-full" />
            </div>
            <x-skeleton variant="button" class="h-9 w-24 shrink-0" />
        </div>
    @endif

    <div class="{{ $showHeader ? 'p-4 sm:p-6' : '' }}">
        <div class="w-full {{ $height }} flex flex-col justify-between gap-3">
            @if ($type === 'donut')
                <div class="flex-1 flex flex-col items-center justify-center gap-5">
                    <div class="relative h-44 w-44 rounded-full ttdk-skeleton flex items-center justify-center">
                        <div class="h-28 w-28 rounded-full bg-ttdk-bg-card"></div>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-4">
                        <x-skeleton class="h-3 w-20 rounded-full" />
                        <x-skeleton class="h-3 w-24 rounded-full" />
                        <x-skeleton class="h-3 w-16 rounded-full" />
                    </div>
                </div>
            @elseif ($type === 'horizontal-bar')
                <div class="flex-1 flex flex-col justify-between gap-3 py-2">
                    @foreach ([78, 92, 64, 85, 54, 72, 88, 60] as $width)
                        <div class="flex items-center gap-3">
                            <x-skeleton class="h-3.5 w-28 sm:w-44 shrink-0" />
                            <div class="flex-1">
                                <div class="ttdk-skeleton h-4 rounded-md" style="width: {{ $width }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="flex-1 flex items-end justify-between gap-2 sm:gap-4 pt-6 pb-2 border-b border-ttdk-stroke-subtle">
                    @foreach ($bars as $heightPct)
                        <div class="flex-1 h-full flex items-end">
                            <div class="ttdk-skeleton w-full rounded-t-lg" style="height: {{ $heightPct }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center justify-between gap-2 pt-1">
                    @foreach ($bars as $i => $bar)
                        <x-skeleton class="h-3 flex-1 max-w-12 mx-auto" />
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
