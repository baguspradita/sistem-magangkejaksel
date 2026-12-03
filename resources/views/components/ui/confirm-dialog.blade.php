<div
    id="global-confirm-dialog"
    class="fixed inset-0 z-50 hidden overflow-y-auto"
    aria-labelledby="confirm-dialog-title"
    aria-describedby="confirm-dialog-message"
    aria-hidden="true"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    style="display: none;"
>
    <!-- Backdrop -->
    <div
        id="confirm-dialog-backdrop"
        class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity"
        onclick="window.closeConfirmDialog()"
    ></div>

    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6">
        <div
            id="confirm-dialog-panel"
            class="relative w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl transition-all"
            onclick="event.stopPropagation()"
        >
            <div class="flex items-start gap-4">
                <div id="confirm-dialog-icon-box" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                    <x-ui.icon name="alert-circle" class="h-5 w-5" />
                </div>

                <div class="space-y-1.5 text-left flex-1">
                    <h3 id="confirm-dialog-title" class="text-base font-semibold text-slate-900">
                        Konfirmasi Tindakan
                    </h3>
                    <p id="confirm-dialog-message" class="text-xs leading-relaxed text-slate-600">
                        Apakah Anda yakin ingin melanjutkan tindakan ini?
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                <button
                    type="button"
                    id="confirm-dialog-cancel-btn"
                    onclick="window.closeConfirmDialog()"
                    class="inline-flex min-h-11 sm:min-h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="button"
                    id="confirm-dialog-confirm-btn"
                    class="inline-flex min-h-11 sm:min-h-9 items-center justify-center rounded-lg bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white shadow-2xs hover:bg-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors cursor-pointer"
                >
                    Lanjutkan
                </button>
            </div>
        </div>
    </div>
</div>
