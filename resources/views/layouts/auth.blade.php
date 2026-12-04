<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="theme-color" content="#128f8a">

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    />
    <script src="https://kit.fontawesome.com/85dac319f7.js" crossorigin="anonymous"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <title>@yield('title', 'Authentication')</title>
</head>
<body class="font-sans antialiased text-(--ttdk-text-icon-primary)">
    <main class="min-h-screen flex items-center justify-center bg-(--ttdk-bg-page) p-4 sm:p-8">
        <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-2 overflow-hidden rounded-3xl bg-white shadow-(--ttdk-shadow-md) border border-ttdk-neutral-100">
            {{-- Branding Panel --}}
            <section class="relative flex flex-col items-center justify-center text-center p-8 sm:p-10 bg-linear-to-b from-ttdk-brand-100 to-white">
                @if (is_file(public_path('storage/images/logo.svg')))
                    <img
                        src="{{ asset('storage/images/logo.svg') }}"
                        alt="Logo PKM Merdeka"
                        class="w-full max-w-60 h-auto mb-8"
                    >
                @else
                    <div class="w-20 h-20 rounded-3xl bg-white border border-ttdk-brand-200 flex items-center justify-center text-ttdk-brand-700 shadow-(--ttdk-shadow-sm) mb-8">
                        <img
                            src="https://cdn.punyasain.my.id/puskesmas-merdeka/logo.svg"
                            alt="Logo PKM Merdeka"
                            class="w-12 h-12 object-contain"
                        >
                    </div>
                @endif

                <div class="max-w-xs space-y-3">
                    <h2 class="text-2xl sm:text-3xl font-bold leading-tight text-ttdk-brand-800">
                        @yield('image_title', 'PKM Merdeka')
                    </h2>

                    <p class="text-base leading-relaxed text-ttdk-neutral-600">
                        @yield('image_subtitle', 'Akses layanan Sistem Informasi Puskesmas secara aman dan terpadu.')
                    </p>
                </div>
            </section>

            {{-- Authentication Panel --}}
            <section class="flex flex-col justify-center p-8 sm:p-10 lg:p-12">
                <header class="mb-6 text-center lg:text-left space-y-2">
                    <h1 class="text-2xl sm:text-3xl font-bold text-ttdk-black">
                        @yield('page_title', 'Authentication')
                    </h1>

                    <p class="text-base leading-relaxed text-ttdk-neutral-600">
                        @yield('page_subtitle')
                    </p>
                </header>

                @yield('content')
            </section>
        </div>
    </main>
    @include('components.sweetalert')
</body>
</html>
