<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Dashboard\RoleDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class RoleDashboardController extends Controller
{
    public function __construct(private readonly RoleDashboardService $dashboardService) {}

    public function admin(Request $request): View
    {
        return $this->renderDashboard(
            $request,
            'admin',
            'dashboards.admin',
            fn (User $user): array => $this->dashboardService->forAdmin($user),
        );
    }

    public function kapus(Request $request): View
    {
        return $this->renderDashboard(
            $request,
            'kapus',
            'dashboards.kapus',
            fn (User $user): array => $this->dashboardService->forKapus($user),
        );
    }

    public function kepalaTu(Request $request): View
    {
        return $this->renderDashboard(
            $request,
            'kepala_tu',
            'dashboards.kepala-tu',
            fn (User $user): array => $this->dashboardService->forKepalaTu($user),
        );
    }

    public function programmer(Request $request): View
    {
        return $this->renderDashboard(
            $request,
            'programmer',
            'dashboards.programmer',
            fn (User $user): array => $this->dashboardService->forProgrammer($user),
        );
    }

    public function pegawai(Request $request): View
    {
        return $this->renderDashboard(
            $request,
            'pegawai',
            'dashboards.pegawai',
            fn (User $user): array => $this->dashboardService->forPegawai($user),
        );
    }

    /**
     * @param  callable(User): array<string, mixed>  $resolver
     */
    private function renderDashboard(Request $request, string $roleSlug, string $view, callable $resolver): View
    {
        $user = $request->user();
        $user?->loadMissing('role');

        abort_unless($user !== null && $user->hasRole($roleSlug), 403);

        return view($view, $resolver($user));
    }
}
