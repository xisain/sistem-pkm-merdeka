<?php

namespace App\Http\Controllers\Master;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RoleRequest;
use App\Models\Role;
use App\Services\Audit\ActivityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class RoleController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    /**
     * Display a listing of roles.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));

        $data = Role::query()
            ->withCount('users')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('tugas', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.role.index', compact('data'));
    }

    /**
     * Show the form for creating a new role.
     */
    public function create(): View
    {
        return view('master.role.create');
    }

    /**
     * Store a newly created role in storage.
     */
    public function store(RoleRequest $request): RedirectResponse
    {
        $role = Role::create($request->validated());

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Create,
            actor: $request->user(),
            deskripsi: "Menambahkan role baru \"{$role->nama}\" ({$role->slug}).",
            subject: $role,
            subjectLabel: $role->nama,
            changes: $this->activityAuditService->buildDiff([], [
                'nama' => $role->nama,
                'slug' => $role->slug,
                'tugas' => $role->tugas,
            ], ['nama' => 'Nama Role', 'slug' => 'Slug', 'tugas' => 'Tugas']),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data role berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified role.
     */
    public function edit(Role $role): View
    {
        return view('master.role.edit', compact('role'));
    }

    /**
     * Update the specified role in storage.
     */
    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $before = [
            'nama' => $role->nama,
            'slug' => $role->slug,
            'tugas' => $role->tugas,
        ];

        $validated = $request->validated();

        if ($role->isSystemRole()) {
            $validated['slug'] = $role->slug;
        }

        $role->update($validated);

        $after = [
            'nama' => $role->nama,
            'slug' => $role->slug,
            'tugas' => $role->tugas,
        ];

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Update,
            actor: $request->user(),
            deskripsi: "Memperbarui role \"{$role->nama}\" ({$role->slug}).",
            subject: $role,
            subjectLabel: $role->nama,
            changes: $this->activityAuditService->buildDiff($before, $after, [
                'nama' => 'Nama Role',
                'slug' => 'Slug',
                'tugas' => 'Tugas',
            ]),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data role berhasil diperbarui.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->isSystemRole()) {
            return redirect()
                ->route($this->indexRoute())
                ->with('error', "Role sistem ({$role->slug}) tidak dapat dihapus.");
        }

        if ($role->users()->exists()) {
            return redirect()
                ->route($this->indexRoute())
                ->with('error', "Role {$role->nama} masih digunakan oleh pengguna dan tidak dapat dihapus.");
        }

        $namaRole = $role->nama;
        $slugRole = $role->slug;
        $role->delete();

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Delete,
            actor: $request->user(),
            deskripsi: "Menghapus role \"{$namaRole}\" ({$slugRole}).",
            subject: $role,
            subjectLabel: $namaRole,
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute())
            ->with('success', 'Data role berhasil dihapus.');
    }

    private function indexRoute(): string
    {
        return Route::has('role.index') ? 'role.index' : 'admin.role.index';
    }
}
