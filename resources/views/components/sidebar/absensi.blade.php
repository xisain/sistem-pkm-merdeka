@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $roleSlug = auth()->user()?->role?->slug;

    $absensiPrefix = match ($roleSlug) {
        'admin' => 'admin.absensi',
        'programmer' => 'programmer.absensi',
        'kapus' => 'kepala-puskesmas.absensi',
        'kepala_tu' => 'kepala-tu.absensi',
        'pegawai' => 'pegawai.absensi',
        default => 'absensi',
    };

    $resolveAbsensiRoute = static function (string $suffix) use ($absensiPrefix): string {
        foreach (["{$absensiPrefix}.{$suffix}", "absensi.{$suffix}"] as $candidate) {
            if (Route::has($candidate)) {
                return route($candidate);
            }
        }

        return '#';
    };

    $isAbsensiActive = request()->routeIs('absensi.*', '*.absensi.*');

    $absensiItems = [
        [
            'label' => 'Dashboard Absensi',
            'icon' => 'fa-gauge-high',
            'href' => $resolveAbsensiRoute('dashboard'),
            'active' => request()->routeIs('absensi.dashboard', '*.absensi.dashboard'),
        ],
        [
            'label' => 'Data Absensi',
            'icon' => 'fa-clipboard-user',
            'href' => $resolveAbsensiRoute('index'),
            'active' => request()->routeIs('absensi.index', '*.absensi.index'),
        ],
        [
            'label' => 'Rekap Absensi',
            'icon' => 'fa-file-lines',
            'href' => $resolveAbsensiRoute('rekap'),
            'active' => request()->routeIs('absensi.rekap*', '*.absensi.rekap*'),
        ],
        [
            'label' => 'Pengajuan',
            'icon' => 'fa-file-signature',
            'href' => $resolveAbsensiRoute('pengajuan.index'),
            'active' => request()->routeIs('absensi.pengajuan*', '*.absensi.pengajuan*'),
        ],
        [
            'label' => 'Unduh Aplikasi',
            'icon' => 'fa-mobile-screen-button',
            'href' => Route::has('download-presensi.index') ? route('download-presensi.index') : '#',
            'active' => request()->routeIs('download-presensi.*'),
        ],
    ];

    if (auth()->user()?->hasRole('admin')) {
        $absensiItems[] = [
            'label' => 'Generator Presensi',
            'icon' => 'fa-wand-magic-sparkles',
            'href' => $resolveAbsensiRoute('generator.index'),
            'active' => request()->routeIs('absensi.generator*', '*.absensi.generator*'),
        ];
    }

    if (auth()->user()?->hasRole('admin', 'kapus', 'kepala_tu')) {
        $absensiItems[] = [
            'label' => 'Pengaturan Jam',
            'icon' => 'fa-clock',
            'href' => $resolveAbsensiRoute('pengaturan'),
            'active' => request()->routeIs('absensi.pengaturan', '*.absensi.pengaturan', 'absensi.pengaturan.shift-satpam.*', '*.absensi.pengaturan.shift-satpam.*'),
        ];
        $absensiItems[] = [
            'label' => 'Hari Libur',
            'icon' => 'fa-calendar-xmark',
            'href' => $resolveAbsensiRoute('pengaturan.hari-libur.index'),
            'active' => request()->routeIs('absensi.pengaturan.hari-libur.*', '*.absensi.pengaturan.hari-libur.*'),
        ];
        $absensiItems[] = [
            'label' => 'Notifikasi Presensi',
            'icon' => 'fa-bell',
            'href' => $resolveAbsensiRoute('notifikasi.index'),
            'active' => request()->routeIs('absensi.notifikasi*', '*.absensi.notifikasi*'),
        ];
        $absensiItems[] = [
            'label' => 'Audit & Anomali',
            'icon' => 'fa-shield-halved',
            'href' => $resolveAbsensiRoute('audit.index'),
            'active' => request()->routeIs('absensi.audit*', '*.absensi.audit*'),
        ];
    }
@endphp

@if (! Gate::has('access-absensi') || Gate::allows('access-absensi'))
    <div x-data="{ open: @js($isAbsensiActive) }" class="space-y-1">
        <button
            type="button"
            @click="if (!sidebarOpen) { sidebarOpen = true; if (window.innerWidth >= 1024) localStorage.setItem('sidebar_open', true); open = true; } else { open = !open; }"
            :aria-expanded="open && sidebarOpen"
            title="Absensi"
            class="w-full flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $initialSidebarOpen ? 'justify-between' : 'justify-center' }} {{ $isAbsensiActive ? 'bg-ttdk-brand-100 text-ttdk-brand-700 font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-600' }}"
            :class="{ 'justify-between': sidebarOpen, 'justify-center': !sidebarOpen }"
        >
            <span class="flex items-center min-w-0 {{ $initialSidebarOpen ? 'gap-3' : 'justify-center' }}" :class="{ 'gap-3': sidebarOpen, 'justify-center': !sidebarOpen }">
                <i class="fa-solid fa-calendar-check w-5 text-center shrink-0 {{ $isAbsensiActive ? 'text-ttdk-brand-600' : 'text-ttdk-neutral-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
                <span
                    class="text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
                    :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
                >
                    Absensi
                </span>
            </span>
            <span
                x-show="sidebarOpen"
                class="shrink-0 items-center {{ $initialSidebarOpen ? 'inline-flex' : 'hidden' }}"
                :class="{ 'inline-flex': sidebarOpen, 'hidden': !sidebarOpen }"
                aria-hidden="true"
            >
                <i
                    class="fa-solid fa-chevron-down text-xs transition-transform duration-200 {{ $isAbsensiActive ? 'rotate-180 text-ttdk-brand-600' : 'text-ttdk-neutral-400' }}"
                    :class="{ 'rotate-180 text-ttdk-brand-600': open, 'text-ttdk-neutral-400': !open }"
                ></i>
            </span>
        </button>

        <div
            x-show="open && sidebarOpen"
            @if (! ($isAbsensiActive && $initialSidebarOpen)) x-cloak @endif
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="ml-5 pl-3 border-l border-ttdk-neutral-200 space-y-1"
        >
            @foreach ($absensiItems as $item)
                <a
                    href="{{ $item['href'] }}"
                    class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm transition-all duration-200 {{ $item['active'] ? 'bg-ttdk-brand-700 text-white font-semibold' : 'text-ttdk-neutral-600 hover:bg-ttdk-neutral-50 hover:text-ttdk-black' }}"
                >
                    <i class="fa-solid {{ $item['icon'] }} w-4 text-center text-xs shrink-0" aria-hidden="true"></i>
                    <span class="truncate">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
@endif
