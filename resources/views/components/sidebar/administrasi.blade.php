@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $user = auth()->user();
    $roleSlug = $user?->role?->slug;
    $canManageAdministrasi = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;

    $suratMedisRouteName = match ($roleSlug) {
        'admin' => 'admin.administrasi.surat-medis.index',
        'kapus' => 'kepala-puskesmas.administrasi.surat-medis.index',
        'kepala_tu' => 'kepala-tu.administrasi.surat-medis.index',
        default => 'administrasi.surat-medis.index',
    };

    $orgChartRouteName = match ($roleSlug) {
        'admin' => 'admin.org-chart.index',
        'kapus' => 'kepala-puskesmas.org-chart.index',
        'kepala_tu' => 'kepala-tu.org-chart.index',
        default => 'org-chart.index',
    };

    $suratMedisHref = Route::has($suratMedisRouteName)
        ? route($suratMedisRouteName)
        : route('administrasi.surat-medis.index');

    $orgChartHref = Route::has($orgChartRouteName)
        ? route($orgChartRouteName)
        : route('org-chart.index');

    $isSuratMedisActive = request()->routeIs(
        'administrasi.surat-medis.*',
        'admin.administrasi.surat-medis.*',
        'kepala-puskesmas.administrasi.surat-medis.*',
        'kepala-tu.administrasi.surat-medis.*',
    );

    $isOrgChartActive = request()->routeIs(
        'org-chart.*',
        'admin.org-chart.*',
        'kepala-puskesmas.org-chart.*',
        'kepala-tu.org-chart.*',
    );

    $isAdministrasiActive = $isSuratMedisActive || $isOrgChartActive;

    $administrasiItems = [
        [
            'label' => 'Surat Sehat & Sakit',
            'icon' => 'fa-file-medical',
            'href' => $suratMedisHref,
            'active' => $isSuratMedisActive,
        ],
        [
            'label' => 'Bagan Organisasi',
            'icon' => 'fa-sitemap',
            'href' => $orgChartHref,
            'active' => $isOrgChartActive,
        ],
    ];
@endphp

@if ($canManageAdministrasi && (! Gate::has('access-administrasi') || Gate::allows('access-administrasi')))
    <div x-data="{ open: @js($isAdministrasiActive) }" class="space-y-1">
        <button
            type="button"
            @click="if (!sidebarOpen) { sidebarOpen = true; if (window.innerWidth >= 1024) localStorage.setItem('sidebar_open', true); open = true; } else { open = !open; }"
            :aria-expanded="open && sidebarOpen"
            title="Pengadministrasian"
            class="w-full flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $initialSidebarOpen ? 'justify-between' : 'justify-center' }} {{ $isAdministrasiActive ? 'bg-ttdk-brand-100 text-ttdk-brand-700 font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-600' }}"
            :class="{ 'justify-between': sidebarOpen, 'justify-center': !sidebarOpen }"
        >
            <span class="flex items-center min-w-0 {{ $initialSidebarOpen ? 'gap-3' : 'justify-center' }}" :class="{ 'gap-3': sidebarOpen, 'justify-center': !sidebarOpen }">
                <i class="fa-solid fa-folder-open w-5 text-center shrink-0 {{ $isAdministrasiActive ? 'text-ttdk-brand-600' : 'text-ttdk-neutral-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
                <span
                    class="text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
                    :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
                >
                    Pengadministrasian
                </span>
            </span>
            <span
                x-show="sidebarOpen"
                class="shrink-0 items-center {{ $initialSidebarOpen ? 'inline-flex' : 'hidden' }}"
                :class="{ 'inline-flex': sidebarOpen, 'hidden': !sidebarOpen }"
                aria-hidden="true"
            >
                <i
                    class="fa-solid fa-chevron-down text-xs transition-transform duration-200 {{ $isAdministrasiActive ? 'rotate-180 text-ttdk-brand-600' : 'text-ttdk-neutral-600' }}"
                    :class="{ 'rotate-180 text-ttdk-brand-600': open, 'text-ttdk-neutral-600': !open }"
                ></i>
            </span>
        </button>

        <div
            x-show="open && sidebarOpen"
            @if (! ($isAdministrasiActive && $initialSidebarOpen)) x-cloak @endif
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="ml-5 pl-3 border-l border-ttdk-neutral-200 space-y-1"
        >
            @foreach ($administrasiItems as $item)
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
