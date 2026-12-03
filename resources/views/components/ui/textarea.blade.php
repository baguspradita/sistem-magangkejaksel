@props([
    'disabled' => false,
    'rows' => 3,
    'error' => null,
])

@php
$baseClasses = 'flex min-h-[80px] w-full rounded-md border bg-white px-3 py-2 text-sm text-slate-900 shadow-xs transition-colors placeholder:text-slate-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
$stateClasses = $error
    ? 'border-rose-500 focus-visible:ring-rose-600 focus-visible:border-rose-500'
    : 'border-slate-400 focus-visible:ring-[#0F3E2C] focus-visible:border-[#0F3E2C]';
$classes = "{$baseClasses} {$stateClasses}";
@endphp

<textarea rows="{{ $rows }}" {{ $disabled ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</textarea>
