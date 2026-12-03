@props([
    'type' => 'text',
    'disabled' => false,
    'error' => null,
])

@php
$baseClasses = 'flex min-h-11 sm:min-h-9 w-full rounded-md border bg-white px-3 py-1 text-sm text-slate-900 shadow-xs transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
$stateClasses = $error
    ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500'
    : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]';
$classes = "{$baseClasses} {$stateClasses}";
@endphp

<input type="{{ $type }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }} />
