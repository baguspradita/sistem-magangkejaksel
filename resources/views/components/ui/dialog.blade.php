@props([
    'id' => 'dialog-' . uniqid(),
    'title' => null,
    'description' => null,
    'maxWidth' => 'max-w-lg',
    'open' => false,
])

<div
    id="{{ $id }}"
    x-data="{ show: @json($open) }"
    x-show="show"
    x-on:open-dialog.window="if ($event.detail === '{{ $id }}') show = true"
    x-on:close-dialog.window="if ($event.detail === '{{ $id }}') show = false"
    x-on:keydown.escape.window="if (show && !window.closeDialog) show = false"
    style="display: {{ $open ? 'block' : 'none' }};"
    class="relative z-50 dialog-root ui-dialog"
    aria-labelledby="{{ $id }}-title"
    aria-hidden="{{ $open ? 'false' : 'true' }}"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        x-show="show"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity dialog-backdrop"
        @click="show = false"
        data-dialog-id="{{ $id }}"
        onclick="if(window.closeDialog) window.closeDialog(this.dataset.dialogId); else document.getElementById(this.dataset.dialogId).style.display='none'"
    ></div>

    <!-- Dialog Panel -->
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
        <div
            x-show="show"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative w-full {{ $maxWidth }} rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl transition-all"
            @click.stop
        >
            <!-- Close button -->
            <button
                type="button"
                @click="show = false"
                data-dialog-id="{{ $id }}"
                onclick="if(window.closeDialog) window.closeDialog(this.dataset.dialogId); else document.getElementById(this.dataset.dialogId).style.display='none'"
                aria-label="Tutup"
                class="absolute right-3 top-3 inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors cursor-pointer"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span class="sr-only">Tutup</span>
            </button>

            <!-- Header -->
            @if(isset($header))
                <div class="mb-4 pr-10">
                    {{ $header }}
                </div>
            @elseif($title)
                <div class="mb-4 pr-10 space-y-1 text-left">
                    <h3 id="{{ $id }}-title" class="text-lg font-semibold tracking-tight text-slate-900">
                        {{ $title }}
                    </h3>
                    @if($description)
                        <p class="text-sm text-slate-600">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            @endif

            <!-- Body -->
            <div class="text-sm text-slate-700">
                {{ $slot }}
            </div>

            <!-- Footer -->
            @if(isset($footer))
                <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
