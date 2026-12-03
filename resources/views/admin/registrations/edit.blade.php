<x-admin-layout title="Edit Pendaftaran {{ $registration->registration_number }}" breadcrumb="Edit Pendaftaran">
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-ui.button as="a" href="{{ route('admin.registrations.show', $registration) }}" variant="outline" size="sm">
                    <x-ui.icon name="chevron-left" class="h-4 w-4 mr-1" />
                    Kembali ke Detail
                </x-ui.button>
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 flex items-center gap-2">
                        <x-ui.icon name="edit" class="h-6 w-6 text-[#0F3E2C]" />
                        <span>Edit Pendaftaran: {{ $registration->registration_number }}</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                        Perbarui data pemohon, program studi, gelombang kuota, status pendaftaran, dan detail teknis.
                    </p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-rose-800 shadow-2xs">
                <div class="flex items-center gap-2 font-bold text-xs uppercase tracking-wider mb-1">
                    <x-ui.icon name="alert-circle" class="h-4 w-4 text-rose-600" />
                    <span>Terdapat Kesalahan Pengisian Formulir</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-0.5 text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.registrations.update', $registration) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('admin.registrations._form', ['registration' => $registration])

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <x-ui.button as="a" href="{{ route('admin.registrations.show', $registration) }}" variant="outline" size="default">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="default" size="default">
                    <x-ui.icon name="check" class="h-4 w-4 mr-2" />
                    Simpan Perubahan Data
                </x-ui.button>
            </div>
        </form>
    </div>
</x-admin-layout>