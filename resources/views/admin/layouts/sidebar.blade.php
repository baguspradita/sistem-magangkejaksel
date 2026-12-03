<aside id="admin-sidebar" aria-label="Navigasi Admin" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-in-out max-lg:-translate-x-full">
    <!-- Header / Brand -->
    <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-200 px-4 lg:px-6">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan" class="h-10 w-auto object-contain shrink-0">
            <div class="flex flex-col min-w-0">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-900">Kejaksaan Negeri</span>
                <span class="text-xs font-semibold text-[#0F3E2C]">Kabupaten Sleman</span>
            </div>
        </div>
        <button
            type="button"
            id="sidebar-close-button"
            onclick="toggleSidebar(false)"
            class="lg:hidden inline-flex min-h-11 min-w-11 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 cursor-pointer shrink-0"
            aria-label="Tutup menu"
        >
            <x-ui.icon name="x" class="h-5 w-5" />
        </button>
    </div>

    <!-- Navigation List -->
    <div class="flex-1 overflow-y-auto px-3 py-4">
        @php
            $isDashboardActive = request()->routeIs('admin.dashboard') || request()->is('admin');
            $isRegistrationsActive = request()->routeIs('admin.registrations.*') || request()->is('admin/registrations*');
            $isVerificationsActive = request()->routeIs('admin.verifications.*') || request()->is('admin/verifications*');
            $isPlacementsActive = request()->routeIs('admin.placements.*') || request()->is('admin/placements*');
            $isPeriodsActive = request()->routeIs('admin.periods.*') || request()->is('admin/periods*');
            $isPeriodHistoriesActive = request()->routeIs('admin.period-histories.*') || request()->is('admin/period-histories*');
            $isCategoriesActive = request()->routeIs('admin.categories.*') || request()->is('admin/categories*');
            $isStudyProgramsActive = request()->routeIs('admin.study-programs.*') || request()->is('admin/study-programs*');
            $isDocumentTypesActive = request()->routeIs('admin.document-types.*') || request()->is('admin/document-types*');
            $isDocumentsActive = request()->routeIs('admin.documents.*') || request()->is('admin/documents*');
            $isJaksaMentorsActive = request()->routeIs('admin.jaksa-mentors.*') || request()->is('admin/jaksa-mentors*');
            $isDepartmentsActive = request()->routeIs('admin.departments.*') || request()->is('admin/departments*');
            $isStaffActive = request()->routeIs('admin.staff.*') || request()->is('admin/staff*');
            $activeLinkClasses = 'bg-[#0F3E2C] text-white shadow-xs font-semibold';
            $inactiveLinkClasses = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium';
        @endphp

        <!-- Subtitle: Utama -->
        <p class="px-3 pb-2 text-xs font-bold uppercase tracking-wider text-slate-600">Utama</p>
        <nav class="space-y-1">
            <a
                href="{{ route('admin.dashboard') }}"
                @if ($isDashboardActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isDashboardActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="dashboard" class="h-4 w-4 shrink-0" />
                <span>Dashboard</span>
            </a>
        </nav>

        <!-- Subtitle: Operasional Magang -->
        <p class="mt-6 px-3 pb-2 text-xs font-bold uppercase tracking-wider text-slate-600">Operasional Magang</p>
        <nav class="space-y-1">
            <a
                href="{{ route('admin.registrations.index') }}"
                @if ($isRegistrationsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isRegistrationsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="user-check" class="h-4 w-4 shrink-0" />
                <span>Pendaftar & Peserta</span>
            </a>

            <a
                href="{{ route('admin.verifications.index') }}"
                @if ($isVerificationsActive) aria-current="page" @endif
                class="flex items-center justify-between rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isVerificationsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <div class="flex items-center gap-3">
                    <x-ui.icon name="file-check" class="h-4 w-4 shrink-0" />
                    <span>Verifikasi Berkas</span>
                </div>
                <x-ui.badge variant="{{ ($pendingVerificationsCount ?? 0) > 0 ? 'warning' : 'secondary' }}" class="text-xs px-2 py-0.5 font-bold">
                    {{ $pendingVerificationsCount ?? 0 }}
                </x-ui.badge>
            </a>

            <a
                href="{{ route('admin.placements.index') }}"
                @if ($isPlacementsActive) aria-current="page" @endif
                class="flex items-center justify-between rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isPlacementsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <div class="flex items-center gap-3">
                    <x-ui.icon name="users" class="h-4 w-4 shrink-0" />
                    <span>Penempatan & Rotasi</span>
                    <span class="sr-only">Penempatan Jaksa</span>
                </div>
                @if (($readyPlacementsCount ?? 0) > 0)
                    <x-ui.badge variant="warning" class="text-xs px-2 py-0.5 font-bold">
                        {{ $readyPlacementsCount ?? 0 }}
                    </x-ui.badge>
                @endif
            </a>
        </nav>

        <!-- Subtitle: Master Data -->
        <p class="mt-6 px-3 pb-2 text-xs font-bold uppercase tracking-wider text-slate-600">Master Data</p>
        <nav class="space-y-1">
            <a
                href="{{ route('admin.periods.index') }}"
                @if ($isPeriodsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isPeriodsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="calendar" class="h-4 w-4 shrink-0" />
                <span>Periode & Kuota</span>
            </a>

            <a
                href="{{ route('admin.period-histories.index') }}"
                @if ($isPeriodHistoriesActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isPeriodHistoriesActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="clock" class="h-4 w-4 shrink-0" />
                <span>Histori Periode</span>
            </a>

            <a
                href="{{ route('admin.categories.index') }}"
                @if ($isCategoriesActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isCategoriesActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="layers" class="h-4 w-4 shrink-0" />
                <span>Kategori Pengajuan</span>
            </a>

            <a
                href="{{ route('admin.study-programs.index') }}"
                @if ($isStudyProgramsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isStudyProgramsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="graduation-cap" class="h-4 w-4 shrink-0" />
                <span>Program Studi &amp; Jurusan</span>
            </a>

            <a
                href="{{ route('admin.document-types.index') }}"
                @if ($isDocumentTypesActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isDocumentTypesActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="file-text" class="h-4 w-4 shrink-0" />
                <span>Jenis Dokumen</span>
            </a>

            <a
                href="{{ route('admin.documents.index') }}"
                @if ($isDocumentsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isDocumentsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="list-checks" class="h-4 w-4 shrink-0" />
                <span>Aturan Persyaratan</span>
            </a>

            <a
                href="{{ route('admin.jaksa-mentors.index') }}"
                @if ($isJaksaMentorsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isJaksaMentorsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="briefcase" class="h-4 w-4 shrink-0" />
                <span>Jaksa Pembimbing</span>
            </a>

            <a
                href="{{ route('admin.departments.index') }}"
                @if ($isDepartmentsActive) aria-current="page" @endif
                class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isDepartmentsActive ? $activeLinkClasses : $inactiveLinkClasses }}"
            >
                <x-ui.icon name="building" class="h-4 w-4 shrink-0" />
                <span>Manajemen Bidang</span>
            </a>
        </nav>

        @if (auth()->user()?->isSuperAdmin())
            <!-- Subtitle: Sistem -->
            <p class="mt-6 px-3 pb-2 text-xs font-bold uppercase tracking-wider text-slate-600">Sistem</p>
            <nav class="space-y-1">
                <a
                    href="{{ route('admin.staff.index') }}"
                    @if ($isStaffActive) aria-current="page" @endif
                    class="flex items-center gap-3 rounded-lg px-3 py-2 min-h-11 lg:min-h-0 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] {{ $isStaffActive ? $activeLinkClasses : $inactiveLinkClasses }}"
                >
                    <x-ui.icon name="shield" class="h-4 w-4 shrink-0" />
                    <span>Pengguna Staf</span>
                </a>
            </nav>
        @endif
    </div>

    <x-developer-credit />
</aside>

<!-- Backdrop overlay for mobile sidebar -->
<div
    id="sidebar-backdrop"
    class="fixed inset-0 z-30 hidden bg-black/40 backdrop-blur-xs lg:hidden"
    aria-hidden="true"
></div>
