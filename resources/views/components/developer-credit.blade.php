@props(['variant' => 'sidebar'])

@php
    $configuredDeveloperName = config('attribution.developer_name');
    $configuredLabel = config('attribution.label');

    $developerName = filled($configuredDeveloperName)
        ? trim((string) $configuredDeveloperName)
        : 'Bagus Pradita';

    $label = filled($configuredLabel)
        ? trim((string) $configuredLabel)
        : 'Dikembangkan oleh';
@endphp

@if ($variant === 'footer')
    <p {{ $attributes->merge(['class' => 'footer-credit']) }}>
        <span>{{ $label }}</span>
        <strong class="footer-credit-name">{{ $developerName }}</strong>
    </p>
@else
    <div {{ $attributes->merge(['class' => 'shrink-0 border-t border-slate-200/80 px-4 py-3 text-xs text-slate-600 leading-relaxed']) }}>
        <p class="min-w-0 break-words">
            <span class="block">{{ $label }}</span>
            <span class="block font-semibold text-slate-800">{{ $developerName }}</span>
        </p>
    </div>
@endif
