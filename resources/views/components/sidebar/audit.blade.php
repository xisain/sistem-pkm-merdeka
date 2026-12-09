@php
    $user = auth()->user();
    $roleSlug = $user?->role?->slug;
    $canViewGlobalAudit = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;

    $auditRouteName = match ($roleSlug) {
        'admin' => 'admin.audit.index',
        'kapus' => 'kepala-puskesmas.audit.index',
        'kepala_tu' => 'kepala-tu.audit.index',
        default => 'audit.index',
    };

    $auditHref = Route::has($auditRouteName) ? route($auditRouteName) : route('audit.index');
    $isAuditActive = request()->routeIs('audit.index', 'admin.audit.index', 'kepala-puskesmas.audit.index', 'kepala-tu.audit.index');
@endphp

@if ($canViewGlobalAudit)
    <a
        href="{{ $auditHref }}"
        title="Audit Log Aktivitas"
        class="flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $isAuditActive ? 'bg-ttdk-brand-700 text-white font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-700' }}"
        :class="sidebarOpen ? 'justify-start' : 'justify-center'"
    >
        <i class="fa-solid fa-shield-halved w-5 text-center shrink-0 {{ $isAuditActive ? 'text-white' : 'text-ttdk-neutral-600' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
        <span
            class="ml-3 text-sm truncate transition-opacity duration-200"
            :class="sidebarOpen ? 'opacity-100' : 'opacity-0 hidden'"
        >
            Audit Log Aktivitas
        </span>
    </a>
@endif
