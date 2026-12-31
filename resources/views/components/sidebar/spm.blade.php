@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $roleSlug = auth()->user()?->role?->slug;

    $spmPrefix = match ($roleSlug) {
        'admin' => 'admin.spm',
        'programmer' => 'programmer.spm',
        'kapus' => 'kepala-puskesmas.spm',
        'kepala_tu' => 'kepala-tu.spm',
        'pegawai' => 'pegawai.spm',
        default => 'spm',
    };

    $resolveSpmRoute = static function (string $suffix) use ($spmPrefix): string {
        foreach (["{$spmPrefix}.{$suffix}", "spm.{$suffix}"] as $candidate) {
            if (Route::has($candidate)) {
                return route($candidate);
            }
        }

        return '#';
    };

    $isSpmActive = request()->routeIs('spm.*', '*.spm.*');

    $user = auth()->user();
    $canOperateSpm = $user?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
    $isPjIndikator = ! $canOperateSpm
        && $user !== null
        && \App\Models\Spm\SpmIndikator::query()
            ->where('is_active', true)
            ->where('pj_user_id', $user->id)
            ->exists();
    $canInputCapaian = $canOperateSpm || $isPjIndikator;

    $spmItems = [
        [
            'label' => 'Dashboard',
            'icon' => 'fa-gauge-high',
            'href' => $resolveSpmRoute('dashboard'),
            'active' => request()->routeIs('spm.dashboard', '*.spm.dashboard'),
        ],
    ];

    if ($canInputCapaian) {
        $spmItems[] = [
            'label' => 'Input Capaian',
            'icon' => 'fa-pen-to-square',
            'href' => $resolveSpmRoute('capaian.index'),
            'active' => request()->routeIs('spm.capaian.*', '*.spm.capaian.*', 'spm.periode.*', '*.spm.periode.*'),
        ];
    }

    if ($canOperateSpm) {
        $spmItems[] = [
            'label' => 'Target Tahunan',
            'icon' => 'fa-bullseye',
            'href' => $resolveSpmRoute('target.index'),
            'active' => request()->routeIs('spm.target.*', '*.spm.target.*'),
        ];
    }

    $spmItems[] = [
        'label' => 'Laporan Bulanan',
        'icon' => 'fa-file-lines',
        'href' => $resolveSpmRoute('laporan.index'),
        'active' => request()->routeIs('spm.laporan.*', '*.spm.laporan.*'),
    ];

    $spmItems[] = [
        'label' => 'Visualisasi Data',
        'icon' => 'fa-chart-column',
        'href' => $resolveSpmRoute('visualisasi.index'),
        'active' => request()->routeIs('spm.visualisasi.*', '*.spm.visualisasi.*'),
    ];

    $spmItems[] = [
        'label' => 'Rekap Matriks',
        'icon' => 'fa-table-cells',
        'href' => $resolveSpmRoute('rekap.index'),
        'active' => request()->routeIs('spm.rekap.*', '*.spm.rekap.*'),
    ];

    if ($canOperateSpm) {
        $spmItems[] = [
            'label' => 'Master Indikator',
            'icon' => 'fa-sliders',
            'href' => $resolveSpmRoute('master.index'),
            'active' => request()->routeIs('spm.master.*', '*.spm.master.*'),
        ];
    }

    if ($user?->hasRole('admin', 'kapus', 'kepala_tu')) {
        $spmItems[] = [
            'label' => 'Audit Log',
            'icon' => 'fa-clock-rotate-left',
            'href' => $resolveSpmRoute('audit.index'),
            'active' => request()->routeIs('spm.audit.*', '*.spm.audit.*'),
        ];
    }
@endphp

@if (! Gate::has('access-spm') || Gate::allows('access-spm'))
    <div x-data="{ open: @js($isSpmActive) }" class="space-y-1">
        <button
            type="button"
            @click="if (!sidebarOpen) { sidebarOpen = true; if (window.innerWidth >= 1024) localStorage.setItem('sidebar_open', true); open = true; } else { open = !open; }"
            :aria-expanded="open && sidebarOpen"
            title="SPM Kesehatan"
            class="w-full flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $initialSidebarOpen ? 'justify-between' : 'justify-center' }} {{ $isSpmActive ? 'bg-ttdk-brand-100 text-ttdk-brand-700 font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-600' }}"
            :class="{ 'justify-between': sidebarOpen, 'justify-center': !sidebarOpen }"
        >
            <span class="flex items-center min-w-0 {{ $initialSidebarOpen ? 'gap-3' : 'justify-center' }}" :class="{ 'gap-3': sidebarOpen, 'justify-center': !sidebarOpen }">
                <i class="fa-solid fa-heart-pulse w-5 text-center shrink-0 {{ $isSpmActive ? 'text-ttdk-brand-600' : 'text-ttdk-neutral-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
                <span
                    class="text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
                    :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
                >
                    SPM Kesehatan
                </span>
            </span>
            <span
                x-show="sidebarOpen"
                class="shrink-0 items-center {{ $initialSidebarOpen ? 'inline-flex' : 'hidden' }}"
                :class="{ 'inline-flex': sidebarOpen, 'hidden': !sidebarOpen }"
                aria-hidden="true"
            >
                <i
                    class="fa-solid fa-chevron-down text-xs transition-transform duration-200 {{ $isSpmActive ? 'rotate-180 text-ttdk-brand-600' : 'text-ttdk-neutral-600' }}"
                    :class="{ 'rotate-180 text-ttdk-brand-600': open, 'text-ttdk-neutral-600': !open }"
                ></i>
            </span>
        </button>

        <div
            x-show="open && sidebarOpen"
            @if (! ($isSpmActive && $initialSidebarOpen)) x-cloak @endif
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="ml-5 pl-3 border-l border-ttdk-neutral-200 space-y-1"
        >
            @foreach ($spmItems as $item)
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
