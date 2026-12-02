@php
    $canManageSchedule = auth()->user()?->hasRole('admin', 'programmer', 'kapus', 'kepala_tu') ?? false;

    $primaryItems = [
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
        $primaryItems[] = [
            'key' => 'pengajuan',
            'label' => 'Pengajuan',
            'mobileLabel' => 'Ajukan',
            'icon' => 'fa-file-signature',
            'href' => route("{$routePrefix}.pengajuan.index"),
        ];
    }

    $secondaryItems = [];
    if ($canManageSchedule && Route::has("{$routePrefix}.pengaturan")) {
        $secondaryItems[] = [
            'key' => 'pengaturan',
            'label' => 'Pengaturan Jam & Keamanan',
            'icon' => 'fa-clock',
            'href' => route("{$routePrefix}.pengaturan"),
        ];
    }

    if ($canManageSchedule && Route::has("{$routePrefix}.audit.index")) {
        $secondaryItems[] = [
            'key' => 'audit',
            'label' => 'Audit & Anomali',
            'icon' => 'fa-shield-halved',
            'href' => route("{$routePrefix}.audit.index"),
        ];
    }

    $desktopItems = array_merge($primaryItems, $secondaryItems);
    $isSecondaryActive = in_array($active ?? '', ['pengaturan', 'audit'], true);
@endphp

@if (($placement ?? 'top') === 'top')
    <nav aria-label="Navigasi Absensi" class="hidden md:inline-flex flex-wrap items-center gap-1 rounded-xl bg-white border border-ttdk-neutral-100 p-1 shadow-ttdk-sm shrink-0">
        @foreach ($desktopItems as $item)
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
    <div
        x-data="{ moreOpen: false }"
        @keydown.escape.window="moreOpen = false"
        class="md:hidden"
    >
        @if (count($secondaryItems) > 0)
            <div
                x-show="moreOpen"
                x-transition.opacity
                @click="moreOpen = false"
                class="fixed inset-0 z-20 bg-ttdk-black/30"
                style="display: none;"
                aria-hidden="true"
            ></div>

            <div
                x-show="moreOpen"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 translate-y-2"
                @click.outside="moreOpen = false"
                class="fixed bottom-16 right-2 left-2 z-30 rounded-2xl bg-white border border-ttdk-neutral-200 shadow-xl p-2 space-y-1 mb-[env(safe-area-inset-bottom)]"
                style="display: none;"
            >
                <p class="px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-ttdk-neutral-500">
                    Menu Admin Absensi
                </p>
                @foreach ($secondaryItems as $item)
                    @php $isActive = ($active ?? '') === $item['key']; @endphp
                    <a
                        href="{{ $item['href'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex items-center gap-3 min-h-11 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors {{ $isActive ? 'bg-ttdk-brand-700 text-white' : 'text-ttdk-neutral-800 active:bg-ttdk-neutral-50' }}"
                    >
                        <i class="fa-solid {{ $item['icon'] }} w-4 text-center" aria-hidden="true"></i>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <nav
            aria-label="Navigasi Absensi Mobile"
            class="fixed bottom-0 inset-x-0 z-20 bg-white border-t border-ttdk-neutral-200 shadow-ttdk-sm pb-[env(safe-area-inset-bottom)]"
        >
            <div class="grid {{ count($secondaryItems) > 0 ? 'grid-cols-5' : 'grid-cols-4' }} gap-1 px-1.5 py-1.5">
                @foreach ($primaryItems as $item)
                    @php $isActive = ($active ?? '') === $item['key']; @endphp
                    <a
                        href="{{ $item['href'] }}"
                        @if ($isActive) aria-current="page" @endif
                        class="flex flex-col items-center justify-center gap-0.5 min-h-12 px-1 rounded-xl text-[11px] font-semibold transition-colors active:scale-[0.98] {{ $isActive ? 'bg-ttdk-brand-subtle text-ttdk-brand-700' : 'text-ttdk-neutral-600 active:bg-ttdk-neutral-50' }}"
                    >
                        <i class="fa-solid {{ $item['icon'] }} text-sm" aria-hidden="true"></i>
                        <span class="truncate max-w-full">{{ $item['mobileLabel'] }}</span>
                    </a>
                @endforeach

                @if (count($secondaryItems) > 0)
                    <button
                        type="button"
                        @click="moreOpen = !moreOpen"
                        :aria-expanded="moreOpen"
                        class="flex flex-col items-center justify-center gap-0.5 min-h-12 px-1 rounded-xl text-[11px] font-semibold transition-colors active:scale-[0.98] cursor-pointer {{ $isSecondaryActive ? 'bg-ttdk-brand-subtle text-ttdk-brand-700' : 'text-ttdk-neutral-600 active:bg-ttdk-neutral-50' }}"
                    >
                        <i class="fa-solid fa-ellipsis text-sm" aria-hidden="true"></i>
                        <span class="truncate max-w-full">Lainnya</span>
                    </button>
                @endif
            </div>
        </nav>
    </div>
@endif
