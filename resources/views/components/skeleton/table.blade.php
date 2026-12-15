@props([
    'rows' => 5,
    'cols' => 5,
    'showToolbar' => true,
])

@php
    $rowCount = max(1, (int) $rows);
    $colCount = max(2, (int) $cols);
    $colWidths = ['w-3/4', 'w-2/3', 'w-1/2', 'w-5/6', 'w-2/5', 'w-3/5'];
@endphp

<div
    {{ $attributes->merge(['class' => 'bg-ttdk-bg-card border border-ttdk-stroke-subtle rounded-2xl shadow-ttdk-sm overflow-hidden']) }}
    aria-hidden="true"
>
    @if ($showToolbar)
        <div class="px-5 py-4 border-b border-ttdk-stroke-subtle bg-ttdk-neutral-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <x-skeleton class="h-10 w-full sm:w-64 rounded-xl" />
            <div class="flex items-center gap-2">
                <x-skeleton class="h-10 w-28 rounded-xl" />
                <x-skeleton class="h-10 w-24 rounded-xl" />
            </div>
        </div>
    @endif

    <div class="divide-y divide-ttdk-stroke-subtle">
        {{-- Table Header --}}
        <div class="px-5 py-3.5 bg-ttdk-neutral-50/70 grid gap-4" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
            @for ($c = 0; $c < $colCount; $c++)
                <x-skeleton class="h-3.5 {{ $c === 0 ? 'w-24' : 'w-16' }}" />
            @endfor
        </div>

        {{-- Table Rows --}}
        @for ($r = 0; $r < $rowCount; $r++)
            <div class="px-5 py-4 grid items-center gap-4" style="grid-template-columns: repeat({{ $colCount }}, minmax(0, 1fr));">
                @for ($c = 0; $c < $colCount; $c++)
                    @if ($c === 0)
                        <div class="flex items-center gap-3">
                            <x-skeleton variant="avatar" class="h-8 w-8" />
                            <div class="space-y-1.5 flex-1">
                                <x-skeleton class="h-3.5 w-3/4" />
                                <x-skeleton class="h-3 w-1/2" />
                            </div>
                        </div>
                    @elseif ($c === $colCount - 1)
                        <div class="flex items-center justify-end gap-2">
                            <x-skeleton class="h-8 w-8 rounded-lg" />
                            <x-skeleton class="h-8 w-8 rounded-lg" />
                        </div>
                    @else
                        <x-skeleton class="h-3.5 {{ $colWidths[($r + $c) % count($colWidths)] }}" />
                    @endif
                @endfor
            </div>
        @endfor
    </div>
</div>
