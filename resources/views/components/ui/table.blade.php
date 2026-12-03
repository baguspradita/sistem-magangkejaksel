<div class="relative w-full overflow-auto">
    <table {{ $attributes->merge(['class' => 'w-full caption-bottom text-sm text-left border-collapse']) }}>
        {{ $slot }}
    </table>
</div>
