<header
    class="flex flex-wrap items-center justify-between gap-3 px-3 sm:px-6 py-3.5 bg-white border-b border-ttdk-neutral-100 sticky top-0 z-20"
    x-data="{ userOpen: false }"
    @keydown.escape.window="userOpen = false"
>
    <div class="flex items-center gap-3">
        <button
            type="button"
            @click="toggleSidebar()"
            :aria-expanded="sidebarOpen.toString()"
            aria-label="Buka atau tutup navigasi sidebar"
            class="min-h-11 min-w-11 inline-flex items-center justify-center rounded-xl text-ttdk-neutral-700 text-lg hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700 cursor-pointer"
        >
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>

        <span class="hidden sm:inline text-sm font-medium text-ttdk-neutral-600">
            Sistem Informasi PKM Merdeka
        </span>
    </div>

    @auth
        <div class="relative min-w-0">
            <button
                type="button"
                @click="userOpen = !userOpen"
                @click.outside="userOpen = false"
                :aria-expanded="userOpen.toString()"
                aria-haspopup="menu"
                aria-controls="navbar-user-menu"
                class="flex min-h-11 min-w-0 items-center gap-2.5 px-3 py-1.5 rounded-xl hover:bg-ttdk-neutral-50 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700 cursor-pointer"
            >
                <div class="w-8 h-8 rounded-full bg-ttdk-brand-100 border border-ttdk-brand-200 flex items-center justify-center shrink-0 text-ttdk-brand-700 font-semibold text-sm">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <span class="min-w-0 truncate text-sm font-semibold text-ttdk-neutral-900">
                    {{ auth()->user()->name }}
                </span>
                <i
                    class="fa-solid fa-chevron-down text-xs text-ttdk-neutral-600 transition-transform duration-200"
                    :class="{ 'rotate-180 text-ttdk-brand-700': userOpen }"
                    aria-hidden="true"
                ></i>
            </button>

            <div
                id="navbar-user-menu"
                role="menu"
                x-show="userOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-52 max-w-full bg-white rounded-xl shadow-(--ttdk-shadow-lg) border border-ttdk-neutral-100 py-1 origin-top-right z-40"
            >
                <div class="px-4 py-2.5 border-b border-ttdk-neutral-100">
                    <p class="text-xs text-ttdk-neutral-600">Masuk sebagai</p>
                    <p class="text-sm font-semibold text-ttdk-black truncate">{{ auth()->user()->email }}</p>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        role="menuitem"
                        class="w-full min-h-11 text-left flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-ttdk-error-700 hover:bg-ttdk-error-100 transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-ttdk-brand-700 cursor-pointer"
                    >
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    @endauth
</header>
