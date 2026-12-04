@if ($errors->any())
    <div
        role="alert"
        class="flex gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm"
    >
        <div class="shrink-0 pt-0.5">
            <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base" aria-hidden="true"></i>
        </div>
        <div>
            <p class="font-semibold text-ttdk-error-700 mb-1">
                Terdapat {{ $errors->count() }} kesalahan yang perlu diperbaiki
            </p>
            <ul class="list-disc list-inside space-y-0.5 text-ttdk-error-700/90">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if (session('success'))
    <div
        role="status"
        class="flex items-center gap-3 px-4 py-3.5 bg-ttdk-success-100 border border-(--ttdk-stroke-status-success)/30 rounded-xl text-sm"
    >
        <i class="fa-solid fa-circle-check text-ttdk-success-500 text-base shrink-0" aria-hidden="true"></i>
        <p class="font-semibold text-(--ttdk-text-icon-status-success-strong)">
            {{ session('success') }}
        </p>
    </div>
@endif

@if (session('error'))
    <div
        role="alert"
        class="flex items-center gap-3 px-4 py-3.5 bg-ttdk-error-100 border border-(--ttdk-stroke-status-error)/30 rounded-xl text-sm"
    >
        <i class="fa-solid fa-circle-exclamation text-ttdk-error-500 text-base shrink-0" aria-hidden="true"></i>
        <p class="font-semibold text-ttdk-error-700">
            {{ session('error') }}
        </p>
    </div>
@endif

@if (session('warning'))
    <div
        role="status"
        class="flex items-center gap-3 px-4 py-3.5 bg-ttdk-warning-100 border border-(--ttdk-stroke-status-warning)/40 rounded-xl text-sm"
    >
        <i class="fa-solid fa-triangle-exclamation text-(--ttdk-text-icon-status-warning-strong) text-base shrink-0" aria-hidden="true"></i>
        <p class="font-semibold text-(--ttdk-text-icon-status-warning-strong)">
            {{ session('warning') }}
        </p>
    </div>
@endif

@if (session('info'))
    <div
        role="status"
        class="flex items-center gap-3 px-4 py-3.5 bg-ttdk-blue-100 border border-ttdk-blue-200 rounded-xl text-sm"
    >
        <i class="fa-solid fa-circle-info text-ttdk-blue-700 text-base shrink-0" aria-hidden="true"></i>
        <p class="font-semibold text-ttdk-blue-800">
            {{ session('info') }}
        </p>
    </div>
@endif
