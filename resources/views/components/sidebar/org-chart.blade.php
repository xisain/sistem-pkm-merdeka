@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $user = auth()->user();
    $roleSlug = $user?->role?->slug;
    $canManageOrgChart = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;

    $orgChartRouteName = match ($roleSlug) {
        'admin' => 'admin.org-chart.index',
        'kapus' => 'kepala-puskesmas.org-chart.index',
        'kepala_tu' => 'kepala-tu.org-chart.index',
        default => 'org-chart.index',
    };

    $orgChartHref = Route::has($orgChartRouteName) ? route($orgChartRouteName) : route('org-chart.index');
    $isOrgChartActive = request()->routeIs(
        'org-chart.*',
        'admin.org-chart.*',
        'kepala-puskesmas.org-chart.*',
        'kepala-tu.org-chart.*',
    );
@endphp

@if ($canManageOrgChart)
    <a
        href="{{ $orgChartHref }}"
        title="Bagan Organisasi"
        class="flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $initialSidebarOpen ? 'justify-start' : 'justify-center' }} {{ $isOrgChartActive ? 'bg-ttdk-brand-700 text-white font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-700' }}"
        :class="{ 'justify-start': sidebarOpen, 'justify-center': !sidebarOpen }"
    >
        <i class="fa-solid fa-sitemap w-5 text-center shrink-0 {{ $isOrgChartActive ? 'text-white' : 'text-ttdk-neutral-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
        <span
            class="ml-3 text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
            :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
        >
            Bagan Organisasi
        </span>
    </a>
@endif
