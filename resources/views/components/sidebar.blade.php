@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $isDashboardActive = request()->routeIs(
        'dashboard',
        'home',
        'admin.dashboard',
        'kepala-puskesmas.dashboard',
        'kepala-tu.dashboard',
        'programmer.dashboard',
        'pegawai.dashboard',
    );
@endphp

<aside
    aria-label="Navigasi utama"
    :inert="!isDesktop && !sidebarOpen"
    :aria-hidden="(!isDesktop && !sidebarOpen).toString()"
    class="fixed inset-y-0 left-0 bg-white z-40 sidebar-transition flex flex-col justify-between rounded-r-2xl shadow-(--ttdk-shadow-right) border-r border-ttdk-neutral-100 max-lg:-translate-x-full {{ $initialSidebarOpen ? 'w-64' : 'w-20' }}"
    :class="{
        'w-64': sidebarOpen,
        'w-20': !sidebarOpen,
        'max-lg:-translate-x-full': !sidebarOpen,
        'max-lg:translate-x-0 max-lg:w-64': sidebarOpen
    }"
>
    <div class="flex flex-col flex-1 min-h-0">
        {{-- Mobile Close Button --}}
        <div class="lg:hidden flex items-center justify-end px-3 pt-2">
            <button
                type="button"
                @click="sidebarOpen = false"
                class="min-h-11 px-3 rounded-xl text-xs font-semibold text-ttdk-neutral-700 hover:bg-ttdk-neutral-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ttdk-brand-700 cursor-pointer"
            >
                <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>
                Tutup navigasi
            </button>
        </div>

        {{-- Brand / Logo --}}
        <div class="flex flex-col items-center py-4 px-3 border-b border-ttdk-neutral-100">
            @if (is_file(public_path('storage/images/logo.svg')))
                <img src="{{ asset('storage/images/logo.svg') }}" alt="Logo PKM Merdeka" class="w-12 h-12 object-contain" />
            @else
                <div class="w-12 h-12 rounded-2xl bg-ttdk-brand-100 border border-ttdk-brand-200 flex items-center justify-center text-ttdk-brand-700">
                    <img src="https://cdn.punyasain.my.id/puskesmas-merdeka/logo.svg" alt="Logo PKM Merdeka" class="w-12 h-12 object-contain" />
                </div>
            @endif

            <div
                class="mt-2.5 text-center transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
                :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
            >
                <p class="text-ttdk-black font-bold text-sm leading-tight tracking-tight">
                    PKM Merdeka
                </p>
                <p class="text-[11px] font-medium text-ttdk-neutral-600 mt-0.5">
                    Sistem Informasi Puskesmas
                </p>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 overflow-y-auto overflow-x-hidden px-3 py-3 space-y-1.5">
            {{-- Dashboard Utama --}}
            <a
                href="{{ Route::has('dashboard') ? route('dashboard') : route('home') }}"
                title="Dashboard"
                class="flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 {{ $initialSidebarOpen ? 'justify-start' : 'justify-center' }} {{ $isDashboardActive ? 'bg-ttdk-brand-700 text-white font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-700' }}"
                :class="{ 'justify-start': sidebarOpen, 'justify-center': !sidebarOpen }"
            >
                <i class="fa-solid fa-house w-5 text-center shrink-0 {{ $isDashboardActive ? 'text-white' : 'text-ttdk-brand-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
                <span
                    class="ml-3 text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
                    :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
                >
                    Dashboard
                </span>
            </a>

            {{-- Section Divider --}}
            <div class="pt-2.5 pb-1">
                <p
                    class="px-3 text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-600 {{ $initialSidebarOpen ? 'block' : 'hidden' }}"
                    :class="{ 'block': sidebarOpen, 'hidden': !sidebarOpen }"
                >
                    Modul Layanan
                </p>
                <div class="border-t border-ttdk-neutral-100 mx-2 {{ $initialSidebarOpen ? 'hidden' : 'block' }}" :class="{ 'hidden': sidebarOpen, 'block': !sidebarOpen }"></div>
            </div>

            {{-- Per-Module Partials --}}
            @include('components.sidebar.master')
            @include('components.sidebar.absensi')
            @include('components.sidebar.spm')
            @include('components.sidebar.org-chart')
            @include('components.sidebar.audit')
            @include('components.sidebar.backup')
            {{-- @include('components.sidebar.lab')
            @include('components.sidebar.inventaris') --}}
        </nav>
    </div>

    {{-- Footer --}}
    <div class="border-t border-ttdk-neutral-100 p-4 text-center">
        <p class="text-xs text-ttdk-neutral-600 truncate {{ $initialSidebarOpen ? 'block' : 'hidden' }}" :class="{ 'block': sidebarOpen, 'hidden': !sidebarOpen }">
            PKM Merdeka &copy; {{ date('Y') }}
        </p>
        <span class="text-[11px] font-semibold text-ttdk-neutral-600 {{ $initialSidebarOpen ? 'hidden' : 'block' }}" :class="{ 'hidden': sidebarOpen, 'block': !sidebarOpen }">
            &copy;
        </span>
    </div>
</aside>
