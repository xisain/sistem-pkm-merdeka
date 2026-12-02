@php
    $canManageSchedule = auth()->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;

    $navItems = [
        [
            'key' => 'dashboard',
            'label' => 'Presensi',
            'mobileLabel' => 'Presensi',
            'icon' => 'fa-fingerprint',
            'href' => route("{$routePrefix}.dashboard"),
        ],
        [
            'key' => 'index',
            'label' => 'Data Absensi',
            'mobileLabel' => 'Data',
            'icon' => 'fa-clipboard-user',
            'href' => route("{$routePrefix}.index"),
        ],
        [
            'key' => 'rekap',
            'label' => 'Rekap Bulanan',
            'mobileLabel' => 'Rekap',
            'icon' => 'fa-file-lines',
            'href' => route("{$routePrefix}.rekap"),
        ],
    ];

    if (Route::has("{$routePrefix}.pengajuan.index")) {
        $navItems[] = [
            'key' => 'pengajuan',
            'label' => 'Pengajuan',
            'mobileLabel' => 'Ajukan',
            'icon' => 'fa-file-signature',
            'href' => route("{$routePrefix}.pengajuan.index"),
        ];
    }

    if ($canManageSchedule && Route::has("{$routePrefix}.pengaturan")) {
        $navItems[] = [
            'key' => 'pengaturan',
            'label' => 'Pengaturan Jam',
            'mobileLabel' => 'Jam',
            'icon' => 'fa-clock',
            'href' => route("{$routePrefix}.pengaturan"),
        ];
    }

    if ($canManageSchedule && Route::has("{$routePrefix}.audit.index")) {
        $navItems[] = [
            'key' => 'audit',
            'label' => 'Audit & Anomali',
            'mobileLabel' => 'Audit',
            'icon' => 'fa-shield-halved',
            'href' => route("{$routePrefix}.audit.index"),
        ];
    }
@endphp

@if (($placement ?? 'top') === 'top')
    <nav aria-label="Navigasi Absensi" class="hidden md:inline-flex flex-wrap items-center gap-1 rounded-xl bg-white border border-ttdk-neutral-100 p-1 shadow-ttdk-sm shrink-0">
        @foreach ($navItems as $item)
            @php $isActive = ($active ?? '') === $item['key']; @endphp
            <a
                href="{{ $item['href'] }}"
                @if ($isActive) aria-current="page" @endif
                class="inline-flex items-center gap-2 min-h-10 px-3 py-2 rounded-lg text-xs font-semibold transition-colors {{ $isActive ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-600 hover:text-ttdk-black hover:bg-ttdk-neutral-50' }}"
            >
                <i class="fa-solid {{ $item['icon'] }}" aria-hidden="true"></i>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@else
    <nav
        aria-label="Navigasi Absensi Mobile"
        class="fixed bottom-0 inset-x-0 z-20 md:hidden bg-white border-t border-ttdk-neutral-200 shadow-ttdk-sm pb-[env(safe-area-inset-bottom)]"
    >
        <div class="grid grid-flow-col auto-cols-fr gap-1 px-1.5 py-1.5">
            @foreach ($navItems as $item)
                @php $isActive = ($active ?? '') === $item['key']; @endphp
                <a
                    href="{{ $item['href'] }}"
                    @if ($isActive) aria-current="page" @endif
                    class="flex flex-col items-center justify-center gap-1 min-h-12 px-1 rounded-xl text-[10px] font-semibold transition-colors active:scale-[0.98] {{ $isActive ? 'bg-ttdk-brand-subtle text-ttdk-brand-700' : 'text-ttdk-neutral-600 active:bg-ttdk-neutral-50' }}"
                >
                    <i class="fa-solid {{ $item['icon'] }} text-sm" aria-hidden="true"></i>
                    <span class="truncate max-w-full">{{ $item['mobileLabel'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
@endif
