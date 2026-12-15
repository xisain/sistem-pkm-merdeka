@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
@endphp
<!DOCTYPE html>
<html
    lang="id"
    x-data="{
        isDesktop: window.innerWidth >= 1024,
        sidebarOpen: window.innerWidth >= 1024
            ? (localStorage.getItem('sidebar_open') !== null ? localStorage.getItem('sidebar_open') === 'true' : @js($initialSidebarOpen))
            : false,
        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
            if (window.innerWidth >= 1024) {
                localStorage.setItem('sidebar_open', this.sidebarOpen);
            }

            fetch('{{ route('sidebar.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ open: this.sidebarOpen })
            }).catch(() => {});
        }
    }"
    @resize.window="isDesktop = window.innerWidth >= 1024"
    @keydown.escape.window="if (!isDesktop) sidebarOpen = false"
>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#128f8a">

    <title>@yield('title', View::getSection('header', 'PKM Merdeka'))</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    />
    <script src="https://kit.fontawesome.com/85dac319f7.js" crossorigin="anonymous" defer></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex bg-(--ttdk-bg-page) text-(--ttdk-text-icon-primary) font-sans antialiased">
    {{-- Skip to main content --}}
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:min-h-11 focus:inline-flex focus:items-center focus:px-4 focus:py-2 focus:rounded-xl focus:bg-ttdk-brand-700 focus:text-white focus:text-sm focus:font-bold focus:shadow-lg"
    >
        Langsung ke konten utama
    </a>
    {{-- Mobile Backdrop --}}
    <div
        x-show="sidebarOpen"
        x-cloak
        x-transition.opacity
        @click="sidebarOpen = false"
        class="fixed inset-0 z-30 bg-ttdk-black/40 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Sidebar --}}
    @include('components.sidebar')

    {{-- Main Wrapper --}}
    <div
        class="flex-1 min-w-0 flex flex-col min-h-screen sidebar-transition {{ $initialSidebarOpen ? 'lg:ml-64' : 'lg:ml-20' }}"
        :class="{ 'lg:ml-64': sidebarOpen, 'lg:ml-20': !sidebarOpen }"
    >
        {{-- Navbar --}}
        @include('components.navbar')

        {{-- Content --}}
        <main id="main-content" tabindex="-1" class="flex-1 min-w-0 px-3 sm:px-6 py-4 focus:outline-none">
            <div x-show="$store.pageLoading.active" x-cloak>
                <x-skeleton.page :type="trim($__env->yieldContent('skeleton', 'default'))" />
            </div>
            <div x-show="!$store.pageLoading.active">
                @yield('content')
            </div>
        </main>
    </div>

    @include('components.sweetalert')
    @stack('scripts')
</body>
</html>
