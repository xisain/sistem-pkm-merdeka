@php
    $initialSidebarOpen = (bool) session('sidebar_open', true);
    $user = auth()->user();
    $canManageBackup = $user?->hasRole('admin') ?? false;
    $isBackupActive = request()->routeIs('admin.backup.*');
@endphp

@if ($canManageBackup && Route::has('admin.backup.index'))
    <a
        href="{{ route('admin.backup.index') }}"
        title="Backup SQL & Storage"
        class="flex items-center px-3 py-2.5 rounded-xl transition-all duration-200 focus-visible:outline-2 focus-visible:outline-ttdk-brand-600 {{ $initialSidebarOpen ? 'justify-start' : 'justify-center' }} {{ $isBackupActive ? 'bg-ttdk-brand-700 text-white font-semibold' : 'text-ttdk-neutral-800 hover:bg-ttdk-neutral-50 hover:text-ttdk-brand-700' }}"
        :class="{ 'justify-start': sidebarOpen, 'justify-center': !sidebarOpen }"
    >
        <i class="fa-solid fa-database w-5 text-center shrink-0 {{ $isBackupActive ? 'text-white' : 'text-ttdk-neutral-600' }} {{ $initialSidebarOpen ? '' : 'text-lg' }}" :class="{ 'text-lg': !sidebarOpen }" aria-hidden="true"></i>
        <span
            class="ml-3 text-sm truncate transition-opacity duration-200 {{ $initialSidebarOpen ? 'opacity-100' : 'opacity-0 hidden' }}"
            :class="{ 'opacity-100': sidebarOpen, 'opacity-0 hidden': !sidebarOpen }"
        >
            Backup Sistem
        </span>
    </a>
@endif
