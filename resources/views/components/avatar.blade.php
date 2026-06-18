@props([
    'name' => '?',
    'size' => 'md',
    'gradient' => 'from-blue-500 via-indigo-500 to-purple-600',
    'src' => null,
])

@php
    $sizeClasses = match ($size) {
        'sm' => 'h-6 w-6 text-[0.65rem]',
        'md' => 'h-8 w-8 text-xs',
        'lg' => 'h-12 w-12 text-base',
        'xl' => 'h-16 w-16 text-lg',
        default => 'h-8 w-8 text-xs',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex shrink-0 items-center justify-center overflow-hidden bg-gradient-to-br {$gradient} font-semibold text-white {$sizeClasses}"]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="" class="h-full w-full object-cover" />
    @else
        {{ $name }}
    @endif
</div>
