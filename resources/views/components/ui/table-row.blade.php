<tr {{ $attributes->merge(['class' => 'border-b border-slate-200/80 transition-colors hover:bg-slate-50/80 data-[state=selected]:bg-slate-100']) }}>
    {{ $slot }}
</tr>
