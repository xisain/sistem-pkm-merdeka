@php
    $isLabActive = request()->routeIs('lab.*');
    $labItems = [
        [
            'label' => 'Dashboard Lab',
            'icon' => 'fa-gauge-high',
            'href' => Route::has('lab.dashboard') ? route('lab.dashboard') : '#',
            'active' => request()->routeIs('lab.dashboard'),
        ],
        [
            'label' => 'Pemeriksaan',
            'icon' => 'fa-microscope',
            'href' => Route::has('lab.pemeriksaan.index') ? route('lab.pemeriksaan.index') : '#',
            'active' => request()->routeIs('lab.pemeriksaan.*'),
        ],
        [
            'label' => 'Hasil Pemeriksaan',
            'icon' => 'fa-file-medical',
            'href' => Route::has('lab.hasil.index') ? route('lab.hasil.index') : '#',
            'active' => request()->routeIs('lab.hasil.*'),
        ],
    ];
@endphp

@if (! Gate::has('access-lab') || Gate::allows('access-lab'))
    <div x-data="{ open: @js($isLabActive) }" class="space-y-1">
        <button
            type="button"
            @click="if (!sidebarOpen) { sidebarOpen = true; if (window.innerWidth >= 1024) localStorage.setItem('sidebar_open', true); open = true; } else { open = !open; }"
            :aria-expanded="open && sidebarOpen"
            title="Laboratorium"
            class="w-full flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $isLabActive ? 'bg-ttdk-brand-100 text-ttdk-brand-700 font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-600' }}"
            :class="sidebarOpen ? 'justify-between' : 'justify-center'"
        >
            <span class="flex items-center min-w-0" :class="sidebarOpen ? 'gap-3' : 'justify-center'">
                <i class="fa-solid fa-flask-vial w-5 text-center shrink-0 {{ $isLabActive ? 'text-ttdk-brand-600' : 'text-ttdk-neutral-600' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
                <span
                    class="text-sm truncate transition-opacity duration-200"
                    :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
                >
                    Laboratorium
                </span>
            </span>
            <i
                class="fa-solid fa-chevron-down text-xs transition-transform duration-200 shrink-0"
                :class="{ 'rotate-180 text-ttdk-brand-600': open, 'text-ttdk-neutral-400': !open, 'hidden': !sidebarOpen }"
                aria-hidden="true"
            ></i>
        </button>

        <div
            x-show="open && sidebarOpen"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="ml-5 pl-3 border-l border-ttdk-neutral-200 space-y-1"
        >
            @foreach ($labItems as $item)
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
