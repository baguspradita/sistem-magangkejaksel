@php
    $toasts = [];
    if (session('success')) {
        $toasts[] = [
            'type' => 'success',
            'message' => session('success'),
            'title' => 'Berhasil',
        ];
    }
    if (session('error')) {
        $toasts[] = [
            'type' => 'error',
            'message' => session('error'),
            'title' => 'Gagal / Perhatian',
        ];
    }
    if (session('warning')) {
        $toasts[] = [
            'type' => 'warning',
            'message' => session('warning'),
            'title' => 'Peringatan',
        ];
    }
    if (session('status')) {
        $toasts[] = [
            'type' => 'info',
            'message' => session('status'),
            'title' => 'Informasi',
        ];
    }
@endphp

<div
    id="toast-container"
    class="fixed top-4 left-4 right-4 sm:left-auto sm:top-5 sm:right-5 sm:w-full sm:max-w-sm z-50 flex flex-col gap-2.5 pointer-events-none"
    aria-live="polite"
>
    @foreach ($toasts as $index => $toast)
        <div
            id="toast-item-{{ $index }}"
            class="toast-card pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-lg transition-all duration-300 ease-out transform translate-y-0 opacity-100 {{ $toast['type'] === 'error' ? 'border-rose-200' : ($toast['type'] === 'warning' ? 'border-amber-200' : 'border-slate-200') }}"
            role="alert"
        >
            <div class="shrink-0 pt-0.5">
                @if ($toast['type'] === 'success')
                    <div class="h-6 w-6 rounded-full bg-emerald-50 text-[#0F3E2C] flex items-center justify-center">
                        <x-ui.icon name="check" class="h-3.5 w-3.5 stroke-[2.5]" />
                    </div>
                @elseif ($toast['type'] === 'error')
                    <div class="h-6 w-6 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center">
                        <x-ui.icon name="alert-circle" class="h-3.5 w-3.5 stroke-[2.5]" />
                    </div>
                @elseif ($toast['type'] === 'warning')
                    <div class="h-6 w-6 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center">
                        <x-ui.icon name="alert-circle" class="h-3.5 w-3.5 stroke-[2.5]" />
                    </div>
                @else
                    <div class="h-6 w-6 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center">
                        <x-ui.icon name="info" class="h-3.5 w-3.5 stroke-[2.5]" />
                    </div>
                @endif
            </div>

            <div class="flex-1 space-y-0.5 text-left">
                <p class="text-xs font-bold text-slate-900">{{ $toast['title'] }}</p>
                <p class="text-xs text-slate-600 leading-relaxed">{{ $toast['message'] }}</p>
            </div>

            <button
                type="button"
                data-toast-id="toast-item-{{ $index }}"
                onclick="window.dismissToast(this.dataset.toastId)"
                class="shrink-0 -mr-2 -mt-2 sm:-mr-1 sm:-mt-1 inline-flex min-h-11 min-w-11 sm:min-h-8 sm:min-w-8 items-center justify-center rounded-md text-slate-600 hover:text-slate-900 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors cursor-pointer"
                aria-label="Tutup"
            >
                <x-ui.icon name="x" class="h-3.5 w-3.5" />
            </button>
        </div>
    @endforeach
</div>

<script>
    window.dismissToast = function(id) {
        const el = document.getElementById(id);
        if (el) {
            el.classList.add('opacity-0', 'translate-x-4');
            setTimeout(() => el.remove(), 300);
        }
    };

    // Auto dismiss after 4.5 seconds
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.toast-card').forEach((el) => {
            setTimeout(() => {
                if (el && el.parentElement) {
                    window.dismissToast(el.id);
                }
            }, 4500);
        });
    });
</script>
