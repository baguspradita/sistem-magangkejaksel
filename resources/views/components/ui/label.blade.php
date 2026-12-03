@props([
    'required' => false,
])

<label {{ $attributes->merge(['class' => 'text-xs font-medium text-slate-700 select-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70']) }}>
    {{ $slot }}
    @if($required)
        <span class="text-rose-500 ml-0.5">*</span>
    @endif
</label>
