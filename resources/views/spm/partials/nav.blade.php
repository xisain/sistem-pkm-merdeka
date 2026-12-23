@php
    $currentRouteName = request()->route()?->getName() ?? '';

    $resolvedPrefix = $routePrefix ?? match (true) {
        str_starts_with($currentRouteName, 'admin.spm.') => 'admin.spm',
        str_starts_with($currentRouteName, 'programmer.spm.') => 'programmer.spm',
        str_starts_with($currentRouteName, 'kepala-puskesmas.spm.') => 'kepala-puskesmas.spm',
        str_starts_with($currentRouteName, 'kepala-tu.spm.') => 'kepala-tu.spm',
        str_starts_with($currentRouteName, 'pegawai.spm.') => 'pegawai.spm',
        str_starts_with($currentRouteName, 'spm.') => 'spm',
        default => match (auth()->user()?->role?->slug) {
            'admin' => 'admin.spm',
            'programmer' => 'programmer.spm',
            'kapus' => 'kepala-puskesmas.spm',
            'kepala_tu' => 'kepala-tu.spm',
            'pegawai' => 'pegawai.spm',
            default => 'spm',
        },
    };

    $user = auth()->user();
    $canOperateSpm = $user?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;
    $isPjIndikator = ! $canOperateSpm
        && $user !== null
        && \App\Models\Spm\SpmIndikator::query()
            ->where('is_active', true)
            ->where('pj_user_id', $user->id)
            ->exists();
    $canInputCapaian = $canOperateSpm || $isPjIndikator;
    $canManageMaster = $canOperateSpm;

    $resolveSpmUrl = static function (string $suffix) use ($resolvedPrefix): string {
        foreach (["{$resolvedPrefix}.{$suffix}", "spm.{$suffix}"] as $candidate) {
            if (Route::has($candidate)) {
                return route($candidate);
            }
        }

        return '#';
    };

    $tabs = [
        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'icon' => 'fa-gauge-high',
            'href' => $resolveSpmUrl('dashboard'),
            'active' => ($active ?? '') === 'dashboard' || request()->routeIs('spm.dashboard', '*.spm.dashboard'),
        ],
    ];

    if ($canInputCapaian) {
        $tabs[] = [
            'key' => 'capaian',
            'label' => 'Input Capaian',
            'icon' => 'fa-pen-to-square',
            'href' => $resolveSpmUrl('capaian.index'),
            'active' => ($active ?? '') === 'capaian' || request()->routeIs('spm.capaian.*', '*.spm.capaian.*'),
        ];
    }

    if ($canOperateSpm) {
        $tabs[] = [
            'key' => 'target',
            'label' => 'Target Tahunan',
            'icon' => 'fa-bullseye',
            'href' => $resolveSpmUrl('target.index'),
            'active' => ($active ?? '') === 'target' || request()->routeIs('spm.target.*', '*.spm.target.*'),
        ];
    }

    $tabs[] = [
        'key' => 'laporan',
        'label' => 'Laporan Bulanan',
        'icon' => 'fa-file-lines',
        'href' => $resolveSpmUrl('laporan.index'),
        'active' => ($active ?? '') === 'laporan' || request()->routeIs('spm.laporan.*', '*.spm.laporan.*'),
    ];

    $tabs[] = [
        'key' => 'visualisasi',
        'label' => 'Visualisasi Data',
        'icon' => 'fa-chart-column',
        'href' => $resolveSpmUrl('visualisasi.index'),
        'active' => ($active ?? '') === 'visualisasi' || request()->routeIs('spm.visualisasi.*', '*.spm.visualisasi.*'),
    ];

    $tabs[] = [
        'key' => 'rekap',
        'label' => 'Rekap Matriks',
        'icon' => 'fa-table-cells',
        'href' => $resolveSpmUrl('rekap.index'),
        'active' => ($active ?? '') === 'rekap' || request()->routeIs('spm.rekap.*', '*.spm.rekap.*'),
    ];

    if ($canManageMaster) {
        $tabs[] = [
            'key' => 'master',
            'label' => 'Master Indikator',
            'icon' => 'fa-sliders',
            'href' => $resolveSpmUrl('master.index'),
            'active' => ($active ?? '') === 'master' || request()->routeIs('spm.master.*', '*.spm.master.*'),
        ];
    }

    if ($user?->hasRole('admin', 'kapus', 'kepala_tu')) {
        $tabs[] = [
            'key' => 'audit',
            'label' => 'Audit Log',
            'icon' => 'fa-clock-rotate-left',
            'href' => $resolveSpmUrl('audit.index'),
            'active' => ($active ?? '') === 'audit' || request()->routeIs('spm.audit.*', '*.spm.audit.*'),
        ];
    }
@endphp

<nav
    aria-label="Navigasi Modul SPM"
    x-data
    x-init="$nextTick(() => $el.querySelector('[aria-current=\'page\']')?.scrollIntoView({ inline: 'center', block: 'nearest' }))"
    class="lg:hidden bg-white border border-ttdk-neutral-200/90 rounded-2xl p-1.5 overflow-x-auto"
>
    <div class="flex items-center gap-1 min-w-max">
        @foreach ($tabs as $tab)
            <a
                href="{{ $tab['href'] }}"
                @if ($tab['active']) aria-current="page" @endif
                class="min-h-11 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap shrink-0 transition-colors {{ $tab['active'] ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-800 hover:bg-ttdk-brand-subtle/50 hover:text-ttdk-brand-800' }}"
            >
                <i class="fa-solid {{ $tab['icon'] }} text-xs shrink-0" aria-hidden="true"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
