<?php

namespace App\Http\Controllers\Master;

use App\Enums\Audit\AksiAuditAktivitas;
use App\Enums\Audit\ModulAuditAktivitas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ImportPegawaiRequest;
use App\Http\Requests\Master\PegawaiRequest;
use App\Models\Master\Jabatan;
use App\Models\Master\Pegawai;
use App\Models\Master\Unit;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\ActivityAuditService;
use App\Services\Master\PegawaiImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PegawaiController extends Controller
{
    public function __construct(private readonly ActivityAuditService $activityAuditService) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->string('search'));
        $unitId = (string) $request->string('unit_id');
        $statusKepegawaian = (string) $request->string('status_kepegawaian');
        $roleId = (string) $request->string('role_id');

        $data = Pegawai::query()
            ->with([
                'user:id,username,role_id',
                'user.role:id,nama,slug',
                'jabatan:id,nama_jabatan,jenis_jabatan',
                'unit:id,nama_unit',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nomor_hp', 'like', "%{$search}%")
                        ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                            $userQuery->where('username', 'like', "%{$search}%");
                        });
                });
            })
            ->when($unitId !== '', function (Builder $query) use ($unitId): void {
                $query->where('unit_id', $unitId);
            })
            ->when($statusKepegawaian !== '', function (Builder $query) use ($statusKepegawaian): void {
                $query->where('status_kepegawaian', $statusKepegawaian);
            })
            ->when($roleId !== '', function (Builder $query) use ($roleId): void {
                $query->whereHas('user', function (Builder $userQuery) use ($roleId): void {
                    $userQuery->where('role_id', $roleId);
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $units = Unit::query()->orderBy('nama_unit')->get(['id', 'nama_unit']);
        $roles = Role::query()->orderBy('nama')->get(['id', 'nama', 'slug']);

        return view('master.pegawai.index', compact('data', 'units', 'roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): View
    {
        $unit = Unit::query()->orderBy('nama_unit')->get();
        $jabatan = Jabatan::query()->orderBy('nama_jabatan')->get();
        $user = $request->user();
        $canAssignRole = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $roles = Role::query()
            ->when(! ($user?->hasRole('admin') ?? false), fn ($query) => $query->where('slug', '!=', 'admin'))
            ->orderBy('nama')
            ->get(['id', 'nama', 'slug', 'tugas']);
        $defaultRoleId = $roles->firstWhere('slug', 'pegawai')?->id;

        return view('master.pegawai.create', compact('unit', 'jabatan', 'roles', 'defaultRoleId', 'canAssignRole'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PegawaiRequest $request, PegawaiImportService $importService): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $canAssignRole = $actor?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $isAdmin = $actor?->hasRole('admin') ?? false;

        $pegawai = DB::transaction(function () use ($validated, $importService, $canAssignRole, $isAdmin): Pegawai {
            $requestedRole = ($canAssignRole && filled($validated['role_id'] ?? null))
                ? Role::query()->findOrFail($validated['role_id'])
                : null;

            $role = ($requestedRole !== null && ($isAdmin || $requestedRole->slug !== 'admin'))
                ? $requestedRole
                : Role::where('slug', 'pegawai')->firstOrFail();

            $username = $importService->generateUniqueUsername(
                $validated['username'] ?? null,
                $validated['nip'] ?? null,
                $validated['email'] ?? null,
                $validated['nama'],
            );

            $user = User::create([
                'name' => $validated['nama'],
                'username' => $username,
                'email' => $validated['email'],
                'password' => Hash::make(PegawaiImportService::DEFAULT_PASSWORD),
                'role_id' => $role->id,
            ]);

            return Pegawai::create([
                'user_id' => $user->id,
                ...$this->mapPegawaiAttributes($validated),
            ]);
        });

        $pegawai->loadMissing(['unit:id,nama_unit', 'jabatan:id,nama_jabatan', 'user.role:id,nama']);

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Create,
            actor: $actor,
            deskripsi: "Menambahkan data pegawai dan akun baru untuk \"{$pegawai->nama}\".",
            subject: $pegawai,
            subjectLabel: $pegawai->nama,
            changes: $this->activityAuditService->buildDiff([], [
                'nama' => $pegawai->nama,
                'nip' => $pegawai->nip,
                'unit' => $pegawai->unit?->nama_unit,
                'jabatan' => $pegawai->jabatan?->nama_jabatan,
                'role' => $pegawai->user?->role?->nama,
                'status_kepegawaian' => $pegawai->status_kepegawaian,
            ], [
                'nama' => 'Nama Pegawai',
                'nip' => 'NIP',
                'unit' => 'Unit / Klaster',
                'jabatan' => 'Jabatan',
                'role' => 'Role Akun',
                'status_kepegawaian' => 'Status Kepegawaian',
            ]),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute($request))
            ->with('success', 'Data pegawai dan akun berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Pegawai $pegawai): View
    {
        $pegawai->loadMissing(['user.role:id,nama,slug', 'jabatan:id,nama_jabatan', 'unit:id,nama_unit']);

        return view('master.pegawai.show', compact('pegawai'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, Pegawai $pegawai): View
    {
        $pegawai->loadMissing('user.role:id,nama,slug');
        $unit = Unit::query()->orderBy('nama_unit')->get();
        $jabatan = Jabatan::query()->orderBy('nama_jabatan')->get();
        $user = $request->user();
        $canAssignRole = $user?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $roles = Role::query()
            ->when(! ($user?->hasRole('admin') ?? false), fn ($query) => $query->where('slug', '!=', 'admin'))
            ->orderBy('nama')
            ->get(['id', 'nama', 'slug', 'tugas']);

        return view('master.pegawai.edit', compact('pegawai', 'unit', 'jabatan', 'roles', 'canAssignRole'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $canAssignRole = $actor?->hasRole('admin', 'kapus', 'kepala_tu') ?? false;
        $isAdmin = $actor?->hasRole('admin') ?? false;

        $pegawai->loadMissing(['unit:id,nama_unit', 'jabatan:id,nama_jabatan', 'user.role:id,nama']);

        $before = [
            'nama' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'email' => $pegawai->user?->email ?? $pegawai->email,
            'username' => $pegawai->user?->username,
            'unit' => $pegawai->unit?->nama_unit,
            'jabatan' => $pegawai->jabatan?->nama_jabatan,
            'role' => $pegawai->user?->role?->nama,
            'status_kepegawaian' => $pegawai->status_kepegawaian,
        ];

        DB::transaction(function () use ($validated, $pegawai, $canAssignRole, $isAdmin): void {
            $pegawai->update($this->mapPegawaiAttributes($validated));

            if ($pegawai->user !== null) {
                $userUpdates = [
                    'name' => $validated['nama'],
                    'email' => $validated['email'],
                ];

                if (filled($validated['username'] ?? null)) {
                    $userUpdates['username'] = $validated['username'];
                }

                if ($canAssignRole && filled($validated['role_id'] ?? null)) {
                    $requestedRole = Role::query()->find($validated['role_id']);

                    if ($requestedRole !== null && ($isAdmin || $requestedRole->slug !== 'admin')) {
                        $userUpdates['role_id'] = $requestedRole->id;
                    }
                }

                $pegawai->user->update($userUpdates);
            }
        });

        $pegawai->load(['unit:id,nama_unit', 'jabatan:id,nama_jabatan', 'user.role:id,nama']);

        $after = [
            'nama' => $pegawai->nama,
            'nip' => $pegawai->nip,
            'email' => $pegawai->user?->email ?? $pegawai->email,
            'username' => $pegawai->user?->username,
            'unit' => $pegawai->unit?->nama_unit,
            'jabatan' => $pegawai->jabatan?->nama_jabatan,
            'role' => $pegawai->user?->role?->nama,
            'status_kepegawaian' => $pegawai->status_kepegawaian,
        ];

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Update,
            actor: $actor,
            deskripsi: "Memperbarui data pegawai \"{$pegawai->nama}\".",
            subject: $pegawai,
            subjectLabel: $pegawai->nama,
            changes: $this->activityAuditService->buildDiff($before, $after, [
                'nama' => 'Nama Pegawai',
                'nip' => 'NIP',
                'email' => 'Email',
                'username' => 'Username',
                'unit' => 'Unit / Klaster',
                'jabatan' => 'Jabatan',
                'role' => 'Role Akun',
                'status_kepegawaian' => 'Status Kepegawaian',
            ]),
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute($request))
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Pegawai $pegawai): RedirectResponse
    {
        $namaPegawai = $pegawai->nama;
        $pegawai->delete();

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Delete,
            actor: $request->user(),
            deskripsi: "Menghapus data pegawai \"{$namaPegawai}\".",
            subject: $pegawai,
            subjectLabel: $namaPegawai,
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute($request))
            ->with('success', 'Data pegawai berhasil dihapus.');
    }

    /**
     * Download CSV template for importing pegawai records.
     */
    public function downloadTemplate(PegawaiImportService $importService): Response
    {
        return response($importService->generateTemplateCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-pegawai.csv"',
        ]);
    }

    /**
     * Import pegawai records and automatically create user accounts from CSV.
     */
    public function import(ImportPegawaiRequest $request, PegawaiImportService $importService): RedirectResponse
    {
        $result = $importService->import($request->file('file'));

        $this->activityAuditService->record(
            modul: ModulAuditAktivitas::Master,
            aksi: AksiAuditAktivitas::Import,
            actor: $request->user(),
            deskripsi: "Mengimpor {$result['imported']} data pegawai dan akun dari file CSV.",
            subjectLabel: 'Import CSV Pegawai',
            metadata: [
                'imported' => $result['imported'],
                'nama_file' => $request->file('file')?->getClientOriginalName(),
            ],
            request: $request,
        );

        return redirect()
            ->route($this->indexRoute($request))
            ->with('success', "{$result['imported']} data pegawai dan akun berhasil diimpor.");
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function mapPegawaiAttributes(array $validated): array
    {
        return [
            'nama' => $validated['nama'],
            'jabatan_id' => $validated['jabatan_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,

            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'nip' => $validated['nip'] ?? null,
            'nik' => $validated['nik'] ?? null,

            'tempat' => $validated['tempat'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'status_perkawinan' => $validated['status_perkawinan'] ?? null,
            'agama' => $validated['agama'] ?? null,

            'status_kepegawaian' => $validated['status_kepegawaian'] ?? null,
            'golongan_ruang' => $validated['golongan_ruang'] ?? null,
            'tmt_golongan' => $validated['tmt_golongan'] ?? null,

            'masa_kerja_tahun' => $validated['masa_kerja_tahun'] ?? null,
            'masa_kerja_bulan' => $validated['masa_kerja_bulan'] ?? null,

            'pendidikan' => $validated['pendidikan'] ?? null,
            'nama_sekolah' => $validated['nama_sekolah'] ?? null,
            'tahun_lulus' => $validated['tahun_lulus'] ?? null,
            'nomor_ijazah' => $validated['nomor_ijazah'] ?? null,

            'wajib_str' => $validated['wajib_str'] ?? false,
            'str_nomor' => $validated['str_nomor'] ?? null,
            'str_seumur_hidup' => $validated['str_seumur_hidup'] ?? false,
            'str_periode' => $validated['str_periode'] ?? null,
            'str_kadaluarsa' => $validated['str_kadaluarsa'] ?? null,

            'sip_nomor' => $validated['sip_nomor'] ?? null,
            'sip_periode' => $validated['sip_periode'] ?? null,
            'sip_kadaluarsa' => $validated['sip_kadaluarsa'] ?? null,

            'email' => $validated['email'],
            'nomor_hp' => $validated['nomor_hp'] ?? null,
        ];
    }

    private function indexRoute(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.pegawai.')
            ? Str::before($currentRouteName, '.pegawai.').'.pegawai.index'
            : 'admin.pegawai.index';
    }
}
