<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50 antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ isset($title) ? $title . ' - ' : '' }}Admin SIMAGANG Kejaksaan Negeri Sleman</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/logo.png') }}">

    <!-- Vite Scripts & Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="min-h-full font-sans text-slate-900 bg-slate-50">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] focus:rounded-md focus:bg-[#0F3E2C] focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-white">Langsung ke konten utama</a>

    <div class="min-h-screen flex">
        <!-- Sidebar -->
        @include('admin.layouts.sidebar')

        <!-- Main Wrapper -->
        <div class="flex-1 min-w-0 flex flex-col lg:pl-64 transition-all duration-200">
            <!-- Navbar -->
            @include('admin.layouts.navbar', ['breadcrumb' => $breadcrumb ?? null])

            <!-- Main Content Area -->
            <main id="main-content" tabindex="-1" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 bg-slate-50/70 focus:outline-none">
                @hasSection('content')
                    @yield('content')
                @else
                    {{ $slot ?? '' }}
                @endif
            </main>

            <!-- Footer -->
            <footer class="border-t border-slate-200 bg-white py-4 px-6 text-xs text-slate-600">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
                    <p>&copy; {{ date('Y') }} Kejaksaan Negeri Sleman. Hak cipta dilindungi.</p>
                    <p class="text-slate-600">Sistem Informasi Pendaftaran & Manajemen Magang</p>
                </div>
            </footer>
        </div>
    </div>

    <!-- Mobile Sidebar & User Menu Interactions -->
    <script>
        (function () {
            const sidebarMediaQuery = window.matchMedia('(min-width: 1024px)');
            let isSidebarOpen = false;
            let sidebarReturnFocusEl = null;

            function syncSidebarState() {
                const sidebar = document.getElementById('admin-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                const toggleButton = document.getElementById('sidebar-toggle-button');
                if (!sidebar || !backdrop) return;

                if (sidebarMediaQuery.matches) {
                    isSidebarOpen = false;
                    sidebar.classList.add('max-lg:-translate-x-full');
                    backdrop.classList.add('hidden');
                    sidebar.removeAttribute('inert');
                    sidebar.removeAttribute('aria-hidden');
                    if (toggleButton) toggleButton.setAttribute('aria-expanded', 'false');
                    return;
                }

                if (isSidebarOpen) {
                    sidebar.classList.remove('max-lg:-translate-x-full');
                    backdrop.classList.remove('hidden');
                    sidebar.removeAttribute('inert');
                    sidebar.setAttribute('aria-hidden', 'false');
                    if (toggleButton) toggleButton.setAttribute('aria-expanded', 'true');
                } else {
                    sidebar.classList.add('max-lg:-translate-x-full');
                    backdrop.classList.add('hidden');
                    sidebar.setAttribute('inert', '');
                    sidebar.setAttribute('aria-hidden', 'true');
                    if (toggleButton) toggleButton.setAttribute('aria-expanded', 'false');
                }
            }

            window.toggleSidebar = function (open) {
                const sidebar = document.getElementById('admin-sidebar');
                if (!sidebar) return;

                if (sidebarMediaQuery.matches) {
                    syncSidebarState();
                    return;
                }

                const shouldOpen = Boolean(open);
                if (shouldOpen && !isSidebarOpen) {
                    if (document.activeElement instanceof HTMLElement) {
                        sidebarReturnFocusEl = document.activeElement;
                    }
                    isSidebarOpen = true;
                    syncSidebarState();
                    const closeButton = document.getElementById('sidebar-close-button');
                    const firstFocusable = sidebar.querySelector('a[href], button:not([disabled])');
                    window.requestAnimationFrame(function () {
                        (closeButton || firstFocusable)?.focus();
                    });
                    return;
                }

                if (!shouldOpen) {
                    const wasOpen = isSidebarOpen;
                    isSidebarOpen = false;
                    syncSidebarState();

                    if (wasOpen) {
                        const toggleButton = document.getElementById('sidebar-toggle-button');
                        const focusTarget = (sidebarReturnFocusEl && sidebarReturnFocusEl.isConnected)
                            ? sidebarReturnFocusEl
                            : toggleButton;
                        sidebarReturnFocusEl = null;
                        if (focusTarget instanceof HTMLElement) {
                            focusTarget.focus();
                        }
                    }
                }
            };

            window.toggleUserMenu = function () {
                const dropdown = document.getElementById('user-menu-dropdown');
                const button = document.getElementById('user-menu-button');
                if (!dropdown) return;

                const isHidden = dropdown.classList.toggle('hidden');
                if (button) button.setAttribute('aria-expanded', String(!isHidden));
            };

            function bindSidebarListeners() {
                syncSidebarState();

                const backdrop = document.getElementById('sidebar-backdrop');
                if (backdrop && !backdrop.dataset.boundSidebarClose) {
                    backdrop.dataset.boundSidebarClose = 'true';
                    backdrop.addEventListener('click', function () {
                        window.toggleSidebar(false);
                    });
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindSidebarListeners);
            }
            bindSidebarListeners();

            if (typeof sidebarMediaQuery.addEventListener === 'function') {
                sidebarMediaQuery.addEventListener('change', syncSidebarState);
            } else if (typeof sidebarMediaQuery.addListener === 'function') {
                sidebarMediaQuery.addListener(syncSidebarState);
            }

            document.addEventListener('click', function (event) {
                const userRoot = document.getElementById('user-menu-root');
                const userDropdown = document.getElementById('user-menu-dropdown');
                const userButton = document.getElementById('user-menu-button');
                if (userRoot && userDropdown && !userRoot.contains(event.target)) {
                    userDropdown.classList.add('hidden');
                    if (userButton) userButton.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key !== 'Escape') return;

                const userDropdown = document.getElementById('user-menu-dropdown');
                const userButton = document.getElementById('user-menu-button');
                const wasUserMenuOpen = Boolean(userDropdown && !userDropdown.classList.contains('hidden'));
                if (wasUserMenuOpen) {
                    userDropdown.classList.add('hidden');
                    if (userButton) {
                        userButton.setAttribute('aria-expanded', 'false');
                        userButton.focus();
                    }
                }

                if (isSidebarOpen && !sidebarMediaQuery.matches) {
                    window.toggleSidebar(false);
                }
            });
        })();
    </script>

    <!-- Global Toast Notifications & Confirm Dialog -->
    <x-ui.toast />
    <x-ui.confirm-dialog />

    @stack('scripts')
</body>
</html>
