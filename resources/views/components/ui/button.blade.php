@props([
    'variant' => 'default',
    'size' => 'default',
    'type' => 'button',
    'as' => 'button',
    'href' => null,
])

@php
$baseClasses = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md font-medium text-sm transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 select-none cursor-pointer';

$variantClasses = match ($variant) {
    'default' => 'bg-[#0F3E2C] text-white hover:bg-[#0a2d20] shadow-xs active:translate-y-[0.5px]',
    'secondary' => 'bg-slate-100 text-slate-900 hover:bg-slate-200/80 active:translate-y-[0.5px]',
    'outline' => 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900 shadow-xs',
    'ghost' => 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
    'destructive' => 'bg-rose-600 text-white hover:bg-rose-700 shadow-xs active:translate-y-[0.5px]',
    'link' => 'text-[#0F3E2C] underline-offset-4 hover:underline p-0 h-auto font-normal',
    default => 'bg-[#0F3E2C] text-white hover:bg-[#0a2d20] shadow-xs',
};

$sizeClasses = match ($size) {
    'xs' => 'h-7 min-h-11 sm:min-h-0 rounded-md px-2.5 text-[11px] gap-1',
    'sm' => 'h-8 min-h-11 sm:min-h-0 rounded-md px-3 text-xs gap-1.5',
    'md', 'default' => 'h-9 min-h-11 sm:min-h-0 px-4 py-2 text-sm',
    'lg' => 'h-10 min-h-11 sm:min-h-0 rounded-md px-6 text-sm font-semibold gap-2.5',
    'icon' => 'min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 sm:h-9 sm:w-9 p-0 flex items-center justify-center',
    default => 'h-9 min-h-11 sm:min-h-0 px-4 py-2 text-sm',
};

$classes = "{$baseClasses} {$variantClasses} {$sizeClasses}";
@endphp

@if ($as === 'a' || $href)
    <a href="{{ $href ?? '#' }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
