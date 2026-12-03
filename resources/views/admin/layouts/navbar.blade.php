<header class="sticky top-0 z-30 flex h-16 w-full items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-md sm:px-6">
    <!-- Left: Mobile Trigger & Breadcrumbs -->
    <div class="flex items-center gap-3 sm:gap-4 min-w-0">
        <!-- Mobile Sidebar Toggle -->
        <button
            type="button"
            id="sidebar-toggle-button"
            onclick="toggleSidebar(true)"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 lg:hidden cursor-pointer"
            aria-label="Buka Menu"
            aria-expanded="false"
            aria-controls="admin-sidebar"
        >
            <x-ui.icon name="menu" class="h-5 w-5" />
            <span>Menu</span>
        </button>

        <!-- Breadcrumbs -->
        <nav aria-label="Breadcrumb" class="hidden sm:flex items-center gap-1.5 text-xs text-slate-600">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-slate-900 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] rounded">Admin</a>
            <x-ui.icon name="chevron-right" class="h-3.5 w-3.5 text-slate-600" />
            <span class="font-medium text-slate-900">{{ $breadcrumb ?? 'Dashboard' }}</span>
        </nav>
    </div>

    <!-- Right: Profile -->
    <div class="flex items-center gap-3 shrink-0">
        <!-- User Dropdown / Profile -->
        <div class="relative" id="user-menu-root">
            <button
                type="button"
                onclick="toggleUserMenu()"
                class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-lg p-1.5 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 cursor-pointer"
                id="user-menu-button"
                aria-expanded="false"
                aria-haspopup="true"
                aria-controls="user-menu-dropdown"
            >
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#0F3E2C] text-xs font-bold text-white shadow-2xs">
                    {{ strtoupper(substr(auth()->user()->name ?? 'Admin', 0, 1)) }}
                </div>
                <div class="hidden md:flex flex-col text-left">
                    <span class="text-xs font-semibold text-slate-900 leading-tight">
                        {{ auth()->user()->name ?? 'Admin Kejaksaan' }}
                    </span>
                    <span class="text-xs text-slate-600 capitalize">
                        {{ str_replace('_', ' ', auth()->user()->role ?? 'admin') }}
                    </span>
                </div>
                <x-ui.icon name="chevron-down" class="h-3.5 w-3.5 text-slate-600" />
            </button>

            <!-- Dropdown Menu -->
            <div
                id="user-menu-dropdown"
                class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg z-50 hidden"
            >
                <div class="px-3 py-2 border-b border-slate-100">
                    <p class="text-xs font-semibold text-slate-900">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-xs text-slate-600 truncate">{{ auth()->user()->email ?? 'admin@kejari-sleman.go.id' }}</p>
                </div>
                <div class="py-1">
                    <a href="{{ route('password.change') }}" class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C]">
                        <x-ui.icon name="shield" class="h-3.5 w-3.5" />
                        <span>Ganti Password</span>
                    </a>
                </div>
                <div class="border-t border-slate-100 pt-1">
                    @auth
                        <form method="POST" action="{{ route('logout', false) ?: url('/logout') }}">
                            @csrf
                            <button type="submit" class="w-full flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-rose-700 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 cursor-pointer">
                                <x-ui.icon name="logout" class="h-3.5 w-3.5" />
                                <span>Logout</span>
                            </button>
                        </form>
                    @else
                        <a href="{{ url('/login') }}" class="flex min-h-11 sm:min-h-9 items-center gap-2 rounded-md px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C]">
                            <x-ui.icon name="logout" class="h-3.5 w-3.5" />
                            <span>Masuk</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</header>
