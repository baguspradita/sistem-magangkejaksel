<x-portal-layout title="Penugasan">
    <section class="mb-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-950">Penugasan Magang</h1>
        <p class="mt-1 text-sm text-slate-600">Informasi penempatan pembimbing (Magang Hukum) dan penempatan bidang (Magang/PKL Non-Hukum &amp; SMA/SMK).</p>
    </section>

    <div class="space-y-4">
        @forelse ($registrations as $registration)
            @php
                $hasActiveRotation = $registration->rotations->contains(fn ($rotation) => $rotation->status === 'active');
                $assignmentBadge = match (true) {
                    $hasActiveRotation => ['label' => 'Penempatan aktif', 'variant' => 'success'],
                    $registration->status === 'selesai' => ['label' => 'Selesai', 'variant' => 'secondary'],
                    default => ['label' => 'Menunggu penempatan', 'variant' => 'info'],
                };
            @endphp
            <x-ui.card>
                <div class="p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h2 class="font-semibold text-slate-900">{{ $registration->period?->name ?? 'Tanpa Periode' }}</h2>
                            <p class="mt-1 text-xs text-slate-600">{{ $registration->registration_number }} &middot; {{ $registration->category?->name ?? '-' }}</p>
                            @if ($internshipSchedule = $registration->period?->formattedInternshipSchedule('d M Y'))
                                <p class="mt-0.5 text-xs text-slate-600">Jadwal program: {{ $internshipSchedule }}</p>
                            @endif
                        </div>
                        <x-ui.badge :variant="$assignmentBadge['variant']">
                            {{ $assignmentBadge['label'] }}
                        </x-ui.badge>
                    </div>

                    @if ($registration->rotations->isNotEmpty())
                        <div class="mt-4 space-y-3">
                            @foreach ($registration->rotations->sortBy('rotation_round') as $rotation)
                                @php
                                    $rotationHeader = match (true) {
                                        (bool) $rotation->jaksa => 'Putaran '.$rotation->rotation_round,
                                        (bool) $rotation->department => 'Penempatan Bidang',
                                        default => 'Penempatan',
                                    };
                                    $rotationStatusVariant = $rotation->status === 'active' ? 'success' : 'secondary';
                                @endphp
                                <div class="rounded-md border border-slate-200 p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-slate-800">{{ $rotationHeader }}</p>
                                        <x-ui.badge :variant="$rotationStatusVariant">{{ $rotation->statusLabel() }}</x-ui.badge>
                                    </div>
                                    @if ($rotation->jaksa)
                                        <p class="mt-2 text-sm font-medium text-slate-800">{{ $rotation->jaksa->name }}</p>
                                        <p class="mt-0.5 text-xs text-slate-600">{{ $rotation->departmentLabel() ?? $rotation->jaksa->department_label }}</p>
                                        <p class="mt-2 text-xs text-slate-600">
                                            {{ $rotation->start_date?->copy()->locale('id')->translatedFormat('d M Y') ?? 'Tanggal mulai belum ditentukan' }} – {{ $rotation->end_date?->copy()->locale('id')->translatedFormat('d M Y') ?? 'Tanggal selesai belum ditentukan' }}
                                        </p>
                                    @elseif ($rotation->department)
                                        <p class="mt-2 text-base font-bold text-slate-900">{{ $rotation->departmentLabel() }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-slate-600">Penempatan Bidang Kerja · Non-Hukum &amp; SMA/SMK</p>
                                        <p class="mt-1 text-xs text-slate-600">Penempatan bidang bersifat fleksibel sesuai kebutuhan unit kerja.</p>
                                        <p class="mt-2 text-xs text-slate-600">
                                            @if ($rotation->start_date)
                                                Ditempatkan sejak {{ $rotation->start_date->copy()->locale('id')->translatedFormat('d M Y') }}
                                            @else
                                                Tanggal penempatan belum ditentukan
                                            @endif
                                        </p>
                                    @else
                                        <p class="mt-2 text-sm text-slate-600">Penempatan belum ditentukan</p>
                                    @endif
                                    @if ($rotation->notes)
                                        <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ $rotation->notes }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 rounded-md bg-slate-50 p-3 text-sm text-slate-600">Penugasan penempatan belum tersedia.</p>
                    @endif
                </div>
            </x-ui.card>
        @empty
            <x-ui.card>
                <div class="p-8 text-center">
                    <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600">
                        <x-ui.icon name="users" class="h-5 w-5" />
                    </div>
                    <h2 class="text-base font-semibold text-slate-900">Belum ada penugasan magang</h2>
                    <p class="mx-auto mt-1 max-w-md text-sm text-slate-600">Informasi pembimbing atau penempatan bidang akan tampil di sini setelah pengajuan Magang / PKL Anda disetujui dan dijadwalkan oleh admin.</p>
                    <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        <x-ui.button href="{{ route('portal.applications.index') }}" variant="outline" size="sm">Lihat Riwayat Pengajuan</x-ui.button>
                        <x-ui.button href="{{ route('portal.applications.create') }}" size="sm">Ajukan Layanan</x-ui.button>
                    </div>
                </div>
            </x-ui.card>
        @endforelse
    </div>
</x-portal-layout>
