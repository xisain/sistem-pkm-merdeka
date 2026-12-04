<!DOCTYPE html>
<html
    lang="id"
    x-data="{
        sidebarOpen: window.innerWidth >= 1024
            ? (localStorage.getItem('sidebar_open') !== null ? localStorage.getItem('sidebar_open') === 'true' : true)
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
    @keydown.escape.window="if (window.innerWidth < 1024) sidebarOpen = false"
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
    <script src="https://kit.fontawesome.com/85dac319f7.js" crossorigin="anonymous"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen flex bg-(--ttdk-bg-page) text-(--ttdk-text-icon-primary) font-sans antialiased">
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
        class="flex-1 min-w-0 flex flex-col min-h-screen sidebar-transition"
        :class="sidebarOpen ? 'lg:ml-64' : 'lg:ml-20'"
    >
        {{-- Navbar --}}
        @include('components.navbar')

        {{-- Content --}}
        <main class="flex-1 min-w-0 px-3 sm:px-6 py-4">
            @yield('content')
        </main>
    </div>

    @include('components.sweetalert')
    @stack('scripts')
</body>
</html>
