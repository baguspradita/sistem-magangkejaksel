@props(['title' => 'Portal Pemohon'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - Portal Pemohon SIMAGANG Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full font-sans text-slate-900 bg-slate-50">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-md focus:bg-[#0F3E2C] focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-white">Langsung ke konten utama</a>
    @php
        $user = auth()->user();
        $unreadNotificationsCount = 0;

        if ($user) {
            $attributes = request()->attributes;
            if ($attributes->has('portal.unread_notifications_count')) {
                $unreadNotificationsCount = (int) $attributes->get('portal.unread_notifications_count');
            } else {
                $unreadNotificationsCount = $user->applicantNotifications()->whereNull('read_at')->count();
                $attributes->set('portal.unread_notifications_count', $unreadNotificationsCount);
            }
        }
    @endphp

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside id="portal-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-in-out max-lg:-translate-x-full">
            <!-- Header / Brand -->
            <div class="flex h-16 items-center justify-between gap-2 border-b border-slate-200 px-4 sm:px-6">
                <a href="{{ route('portal.index') }}" class="flex min-w-0 items-center gap-3 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2">
                    <img src="{{ asset('assets/logo.png') }}" alt="Logo Kejaksaan" class="h-10 w-auto shrink-0 object-contain">
                    <span class="flex min-w-0 flex-col">
                        <span class="truncate text-xs font-bold uppercase tracking-wider text-slate-900">Kejaksaan Negeri</span>
                        <span class="truncate text-xs font-semibold text-[#0F3E2C]">Kabupaten Sleman</span>
                    </span>
                </a>
                <button
                    type="button"
                    id="portal-sidebar-close-button"
                    onclick="togglePortalSidebar(false, { restoreFocus: true })"
                    class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 lg:hidden cursor-pointer"
                    aria-label="Tutup menu"
                >
                    <x-ui.icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <!-- Navigation List -->
            <div class="flex-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">Utama</p>
                <nav aria-label="Navigasi pemohon" class="space-y-1">
                    <a
                        href="{{ route('portal.index') }}"
                        @if (request()->routeIs('portal.index')) aria-current="page" @endif
                        @class([
                            'flex min-h-11 sm:min-h-9 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2',
                            'bg-[#0F3E2C] text-white shadow-xs font-semibold' => request()->routeIs('portal.index'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' => !request()->routeIs('portal.index'),
                        ])
                    >
                        <x-ui.icon name="dashboard" class="h-4 w-4 shrink-0" />
                        <span>Beranda</span>
                    </a>
                    <a
                        href="{{ route('portal.applications.create') }}"
                        @if (request()->routeIs('portal.applications.create')) aria-current="page" @endif
                        @class([
                            'flex min-h-11 sm:min-h-9 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2',
                            'bg-[#0F3E2C] text-white shadow-xs font-semibold' => request()->routeIs('portal.applications.create'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' => !request()->routeIs('portal.applications.create'),
                        ])
                    >
                        <x-ui.icon name="file-text" class="h-4 w-4 shrink-0" />
                        <span>Ajukan Layanan</span>
                    </a>
                </nav>

                <p class="mt-6 px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">Layanan Magang &amp; PKL</p>
                <nav aria-label="Navigasi layanan magang" class="space-y-1">
                    <a
                        href="{{ route('portal.applications.index') }}"
                        @if (request()->routeIs('portal.applications.index', 'portal.applications.show', 'portal.applications.documents.*')) aria-current="page" @endif
                        @class([
                            'flex min-h-11 sm:min-h-9 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2',
                            'bg-[#0F3E2C] text-white shadow-xs font-semibold' => request()->routeIs('portal.applications.index', 'portal.applications.show', 'portal.applications.documents.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' => !request()->routeIs('portal.applications.index', 'portal.applications.show', 'portal.applications.documents.*'),
                        ])
                    >
                        <x-ui.icon name="layers" class="h-4 w-4 shrink-0" />
                        <span>Riwayat Pengajuan</span>
                    </a>
                    <a
                        href="{{ route('portal.assignments.index') }}"
                        @if (request()->routeIs('portal.assignments.*')) aria-current="page" @endif
                        @class([
                            'flex min-h-11 sm:min-h-9 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2',
                            'bg-[#0F3E2C] text-white shadow-xs font-semibold' => request()->routeIs('portal.assignments.*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' => !request()->routeIs('portal.assignments.*'),
                        ])
                    >
                        <x-ui.icon name="users" class="h-4 w-4 shrink-0" />
                        <span>Penugasan</span>
                    </a>
                </nav>

                <p class="mt-6 px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-600">Akun</p>
                <nav aria-label="Navigasi akun" class="space-y-1">
                    <a
                        href="{{ route('portal.profile') }}"
                        @if (request()->routeIs('portal.profile*')) aria-current="page" @endif
                        @class([
                            'flex min-h-11 sm:min-h-9 items-center gap-3 rounded-lg px-3 py-2 text-sm transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2',
                            'bg-[#0F3E2C] text-white shadow-xs font-semibold' => request()->routeIs('portal.profile*'),
                            'text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium' => !request()->routeIs('portal.profile*'),
                        ])
                    >
                        <x-ui.icon name="user" class="h-4 w-4 shrink-0" />
                        <span>Profil Akun</span>
                    </a>
                </nav>
            </div>

            <x-developer-credit />
        </aside>

        <!-- Mobile Backdrop -->
        <div id="portal-sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-black/40 backdrop-blur-xs lg:hidden" onclick="togglePortalSidebar(false, { restoreFocus: true })"></div>

        <!-- Main Wrapper -->
        <div class="flex flex-1 flex-col transition-all duration-200 lg:pl-64">
            <!-- Navbar / Topbar -->
            <header class="sticky top-0 z-30 flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-md sm:px-6">
                <!-- Left: Mobile Trigger & Breadcrumbs -->
                <div class="flex items-center gap-3 sm:gap-4">
                    <button
                        type="button"
                        id="portal-sidebar-open-button"
                        onclick="togglePortalSidebar(true)"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-slate-700 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 lg:hidden cursor-pointer"
                        aria-label="Buka Menu"
                        aria-controls="portal-sidebar"
                        aria-expanded="false"
                    >
                        <x-ui.icon name="menu" class="h-5 w-5 shrink-0" />
                        <span>Menu</span>
                    </button>
                    <nav aria-label="Lokasi halaman" class="hidden items-center gap-1.5 text-xs text-slate-600 sm:flex">
                        <a href="{{ route('portal.index') }}" class="transition-colors hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] rounded">Portal Pemohon</a>
                        <x-ui.icon name="chevron-right" class="h-3.5 w-3.5 text-slate-600" />
                        <span class="font-medium text-slate-900">{{ $title ?? 'Dashboard' }}</span>
                    </nav>
                </div>

                <!-- Right: Notifications & Profile Dropdown -->
                <div class="flex items-center gap-3">
                    <a
                        href="{{ route('portal.notifications.index') }}"
                        class="relative inline-flex min-h-11 min-w-11 sm:min-h-9 sm:min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors"
                        title="Notifikasi"
                        aria-label="Lihat Notifikasi"
                    >
                        <x-ui.icon name="bell" class="h-4 w-4" />
                        @if ($unreadNotificationsCount > 0)
                            <span class="absolute -top-1.5 -right-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-xs font-bold leading-none text-white ring-2 ring-white">
                                {{ $unreadNotificationsCount > 9 ? '9+' : $unreadNotificationsCount }}
                            </span>
                            <span class="sr-only">{{ $unreadNotificationsCount }} notifikasi belum dibaca</span>
                        @endif
                    </a>

                    <div class="relative" id="portal-user-menu-root">
                        <button
                            type="button"
                            onclick="togglePortalUserMenu()"
                            class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-lg p-1.5 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 cursor-pointer"
                            id="portal-user-menu-button"
                            aria-expanded="false"
                            aria-haspopup="true"
                        >
                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#0F3E2C] text-xs font-bold text-white shadow-2xs">
                                {{ strtoupper(substr($user->name ?? 'P', 0, 1)) }}
                            </div>
                            <div class="hidden md:flex flex-col text-left">
                                <span class="text-xs font-semibold text-slate-800 leading-tight">
                                    {{ $user->name ?? 'Pemohon' }}
                                </span>
                                <span class="text-xs text-slate-600">
                                    Pemohon
                                </span>
                            </div>
                            <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 text-slate-600" />
                        </button>

                        <div
                            id="portal-user-menu-dropdown"
                            class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg z-50 hidden"
                        >
                            <div class="px-3 py-2 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-900">{{ $user->name ?? 'Pemohon' }}</p>
                                <p class="text-xs text-slate-600 truncate">{{ $user->email ?? '' }}</p>
                            </div>
                            <div class="py-1 space-y-0.5">
                                <a href="{{ route('portal.profile') }}" class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C]">
                                    <x-ui.icon name="user" class="h-3.5 w-3.5" />
                                    <span>Profil Akun</span>
                                </a>
                                <a href="{{ route('password.change') }}" class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C]">
                                    <x-ui.icon name="shield" class="h-3.5 w-3.5" />
                                    <span>Ubah Kata Sandi</span>
                                </a>
                            </div>
                            <div class="border-t border-slate-100 pt-1">
                                <form method="POST" action="{{ route('logout') }}" id="portal-logout-form">
                                    @csrf
                                    <button type="submit" class="w-full flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] cursor-pointer">
                                        <x-ui.icon name="logout" class="h-3.5 w-3.5" />
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main id="main-content" tabindex="-1" class="flex-1 bg-slate-50/70 px-4 py-6 sm:px-6 lg:px-8 focus:outline-none">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="border-t border-slate-200 bg-white px-6 py-4 text-xs text-slate-600">
                <div class="flex flex-col items-center justify-between gap-2 sm:flex-row">
                    <p>&copy; {{ date('Y') }} Kejaksaan Negeri Sleman. Hak cipta dilindungi.</p>
                    <p class="text-slate-600">Sistem Informasi Pendaftaran &amp; Manajemen Magang</p>
                </div>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            const lgMediaQuery = window.matchMedia('(min-width: 1024px)');
            let isPortalSidebarOpen = false;

            function syncPortalSidebarA11y() {
                const sidebar = document.getElementById('portal-sidebar');
                const backdrop = document.getElementById('portal-sidebar-backdrop');
                const openButton = document.getElementById('portal-sidebar-open-button');
                if (!sidebar || !backdrop) return;

                if (lgMediaQuery.matches) {
                    isPortalSidebarOpen = false;
                    sidebar.removeAttribute('inert');
                    sidebar.classList.add('max-lg:-translate-x-full');
                    backdrop.classList.add('hidden');
                    if (openButton) openButton.setAttribute('aria-expanded', 'false');
                    return;
                }

                if (isPortalSidebarOpen) {
                    sidebar.removeAttribute('inert');
                    sidebar.classList.remove('max-lg:-translate-x-full');
                    backdrop.classList.remove('hidden');
                    if (openButton) openButton.setAttribute('aria-expanded', 'true');
                } else {
                    sidebar.setAttribute('inert', '');
                    sidebar.classList.add('max-lg:-translate-x-full');
                    backdrop.classList.add('hidden');
                    if (openButton) openButton.setAttribute('aria-expanded', 'false');
                }
            }

            window.togglePortalSidebar = function (open, options = {}) {
                isPortalSidebarOpen = Boolean(open);
                syncPortalSidebarA11y();

                if (isPortalSidebarOpen && !lgMediaQuery.matches) {
                    const closeButton = document.getElementById('portal-sidebar-close-button');
                    if (closeButton) closeButton.focus();
                } else if (!isPortalSidebarOpen && options.restoreFocus) {
                    const openButton = document.getElementById('portal-sidebar-open-button');
                    if (openButton) openButton.focus();
                }
            };

            window.togglePortalUserMenu = function () {
                const dropdown = document.getElementById('portal-user-menu-dropdown');
                const button = document.getElementById('portal-user-menu-button');
                if (!dropdown) return;

                const isHidden = dropdown.classList.toggle('hidden');
                if (button) button.setAttribute('aria-expanded', String(!isHidden));
            };

            document.addEventListener('click', function (event) {
                const userRoot = document.getElementById('portal-user-menu-root');
                const userDropdown = document.getElementById('portal-user-menu-dropdown');
                const userButton = document.getElementById('portal-user-menu-button');
                if (userRoot && userDropdown && !userRoot.contains(event.target)) {
                    userDropdown.classList.add('hidden');
                    if (userButton) userButton.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;

                const userDropdown = document.getElementById('portal-user-menu-dropdown');
                const userButton = document.getElementById('portal-user-menu-button');
                if (userDropdown && !userDropdown.classList.contains('hidden')) {
                    userDropdown.classList.add('hidden');
                    if (userButton) {
                        userButton.setAttribute('aria-expanded', 'false');
                        userButton.focus();
                    }
                    return;
                }

                if (isPortalSidebarOpen && !lgMediaQuery.matches) {
                    window.togglePortalSidebar(false, { restoreFocus: true });
                }
            });

            if (typeof lgMediaQuery.addEventListener === 'function') {
                lgMediaQuery.addEventListener('change', syncPortalSidebarA11y);
            } else if (typeof lgMediaQuery.addListener === 'function') {
                lgMediaQuery.addListener(syncPortalSidebarA11y);
            }

            syncPortalSidebarA11y();
        })();
    </script>

    <x-ui.toast />
    <x-ui.confirm-dialog />

    @stack('scripts')
</body>
</html>
