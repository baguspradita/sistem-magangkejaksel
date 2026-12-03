@props([
    'variant' => 'default',
])

@php
$baseClasses = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-slate-950 focus:ring-offset-2';

$variantClasses = match ($variant) {
    'default' => 'border-transparent bg-[#0F3E2C] text-white shadow-xs',
    'secondary' => 'border-slate-200 bg-slate-100 text-slate-700',
    'success' => 'border-slate-200 bg-slate-50 text-emerald-800 font-medium',
    'warning' => 'border-slate-200 bg-slate-50 text-amber-800 font-medium',
    'info' => 'border-slate-200 bg-slate-50 text-slate-700 font-medium',
    'destructive' => 'border-slate-200 bg-slate-50 text-rose-800 font-medium',
    'outline' => 'border-slate-200 text-slate-700 bg-transparent',
    default => 'border-transparent bg-[#0F3E2C] text-white',
};

$classes = "{$baseClasses} {$variantClasses}";
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</span>
