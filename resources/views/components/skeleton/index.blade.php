@props([
    'variant' => 'text',
    'lines' => 1,
])

@php
    $variantClasses = match ($variant) {
        'heading' => 'h-7 w-48 rounded-lg',
        'avatar' => 'h-10 w-10 rounded-full shrink-0',
        'circle' => 'h-12 w-12 rounded-full shrink-0',
        'button' => 'h-10 w-28 rounded-xl',
        'badge' => 'h-6 w-20 rounded-full',
        'rect' => 'h-32 w-full rounded-2xl',
        default => 'h-4 w-full rounded-md',
    };
    $lineCount = max(1, (int) $lines);
@endphp

@if ($variant === 'text' && $lineCount > 1)
    <div {{ $attributes->merge(['class' => 'space-y-2.5']) }} aria-hidden="true">
        @for ($i = 0; $i < $lineCount; $i++)
            <div class="ttdk-skeleton h-4 rounded-md {{ $i === $lineCount - 1 ? 'w-3/4' : 'w-full' }}"></div>
        @endfor
    </div>
@else
    <div {{ $attributes->merge(['class' => "ttdk-skeleton {$variantClasses}"]) }} aria-hidden="true"></div>
@endif
