<?php

namespace App\Http\Controllers\SPM;

use App\Enums\SPM\AksiRiwayatData;
use App\Enums\SPM\StatusDataBulanan;
use App\Http\Controllers\Controller;
use App\Models\SPM\DataBulanan;
use App\Models\SPM\RiwayatData;
use App\Models\SPM\Target;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DataBulananController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const DAFTAR_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request): View
    {
        $tahun = (int) $request->integer('tahun', (int) now()->year);
        $bulan = $request->filled('bulan') ? (int) $request->integer('bulan') : null;
        $status = (string) $request->string('status');
        $targetId = (string) $request->string('target_id');

        $capaian = DataBulanan::query()
            ->with([
                'target:id,indikator_id,tahun,jumlah_sasaran,target_persentase',
                'target.indikator:id,kode_indikator,nama_indikator,satuan,unit_id',
                'target.indikator.unit:id,nama_unit',
                'inputBy:id,name',
                'verifiedBy:id,name',
            ])
            ->whereHas('target', fn (Builder $query) => $query->where('tahun', $tahun))
            ->when($bulan !== null, fn (Builder $query) => $query->where('bulan', $bulan))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($targetId !== '', fn (Builder $query) => $query->where('target_id', $targetId))
            ->orderBy('bulan')
            ->paginate(12)
            ->withQueryString();

        $daftarBulan = self::DAFTAR_BULAN;
        $statusOptions = StatusDataBulanan::cases();

        return view('spm.capaian.index', compact('capaian', 'tahun', 'bulan', 'status', 'daftarBulan', 'statusOptions'));
    }

    public function create(Request $request): View
    {
        $targets = Target::query()
            ->with('indikator:id,kode_indikator,nama_indikator,satuan,urutan')
            ->orderByDesc('tahun')
            ->get();

        $daftarBulan = self::DAFTAR_BULAN;
        $selectedTargetId = (string) $request->string('target_id');
        $selectedBulan = (int) $request->integer('bulan', (int) now()->month);

        return view('spm.capaian.create', compact('targets', 'daftarBulan', 'selectedTargetId', 'selectedBulan'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_id' => ['required', 'uuid', 'exists:spm_target,id'],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('spm_data_bulanan', 'bulan')
                    ->where(fn ($query) => $query->where('target_id', $request->input('target_id'))),
            ],
            'jumlah_terlayani' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
            'bukti_dukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls', 'max:5120'],
        ]);

        $target = Target::query()->findOrFail($validated['target_id']);
        $capaianPersentase = $target->jumlah_sasaran > 0
            ? round(($validated['jumlah_terlayani'] / $target->jumlah_sasaran) * 100, 2)
            : 0.0;

        $buktiPath = $request->hasFile('bukti_dukung')
            ? $request->file('bukti_dukung')->store('spm/bukti-dukung', 'public')
            : null;

        DB::transaction(function () use ($validated, $capaianPersentase, $buktiPath, $request): void {
            $dataBulanan = DataBulanan::create([
                'target_id' => $validated['target_id'],
                'bulan' => $validated['bulan'],
                'jumlah_terlayani' => $validated['jumlah_terlayani'],
                'capaian_persentase' => $capaianPersentase,
                'status' => StatusDataBulanan::Draft,
                'catatan' => $validated['catatan'] ?? null,
                'bukti_dukung_path' => $buktiPath,
                'input_by' => $request->user()?->id,
            ]);

            $this->catatRiwayat(
                $dataBulanan,
                AksiRiwayatData::Created,
                null,
                $validated['alasan_perubahan'] ?? null,
                $request->user()?->id
            );
        });

        return redirect()
            ->route($this->spmRoutePrefix($request).'.capaian.index', ['tahun' => $target->tahun])
            ->with('success', 'Data capaian bulanan SPM berhasil ditambahkan.');
    }

    public function show(DataBulanan $dataBulanan): View
    {
        $dataBulanan->load([
            'target.indikator.unit:id,nama_unit',
            'inputBy:id,name',
            'verifiedBy:id,name',
            'riwayat' => fn ($query) => $query->latest('created_at')->with('changedBy:id,name'),
            'evaluasi.picPegawai:id,nama',
        ]);

        $daftarBulan = self::DAFTAR_BULAN;

        return view('spm.capaian.show', compact('dataBulanan', 'daftarBulan'));
    }

    public function edit(DataBulanan $dataBulanan): View
    {
        $targets = Target::query()
            ->with('indikator:id,kode_indikator,nama_indikator,satuan,urutan')
            ->orderByDesc('tahun')
            ->get();

        $daftarBulan = self::DAFTAR_BULAN;

        return view('spm.capaian.edit', compact('dataBulanan', 'targets', 'daftarBulan'));
    }

    public function update(Request $request, DataBulanan $dataBulanan): RedirectResponse
    {
        if (! $dataBulanan->isEditable()) {
            return back()->withErrors([
                'status' => 'Data yang sudah diajukan atau diverifikasi tidak dapat diubah.',
            ]);
        }

        $validated = $request->validate([
            'target_id' => ['required', 'uuid', 'exists:spm_target,id'],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('spm_data_bulanan', 'bulan')
                    ->where(fn ($query) => $query->where('target_id', $request->input('target_id')))
                    ->ignore($dataBulanan->id),
            ],
            'jumlah_terlayani' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
            'bukti_dukung' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls', 'max:5120'],
        ]);

        $target = Target::query()->findOrFail($validated['target_id']);
        $capaianPersentase = $target->jumlah_sasaran > 0
            ? round(($validated['jumlah_terlayani'] / $target->jumlah_sasaran) * 100, 2)
            : 0.0;

        $nilaiSebelum = $this->snapshot($dataBulanan);
        $buktiPath = $dataBulanan->bukti_dukung_path;

        if ($request->hasFile('bukti_dukung')) {
            if ($buktiPath !== null) {
                Storage::disk('public')->delete($buktiPath);
            }

            $buktiPath = $request->file('bukti_dukung')->store('spm/bukti-dukung', 'public');
        }

        DB::transaction(function () use ($dataBulanan, $validated, $capaianPersentase, $buktiPath, $nilaiSebelum, $request): void {
            $dataBulanan->update([
                'target_id' => $validated['target_id'],
                'bulan' => $validated['bulan'],
                'jumlah_terlayani' => $validated['jumlah_terlayani'],
                'capaian_persentase' => $capaianPersentase,
                'catatan' => $validated['catatan'] ?? null,
                'bukti_dukung_path' => $buktiPath,
                'input_by' => $request->user()?->id,
            ]);

            $this->catatRiwayat(
                $dataBulanan,
                AksiRiwayatData::Updated,
                $nilaiSebelum,
                $validated['alasan_perubahan'] ?? null,
                $request->user()?->id
            );
        });

        return redirect()
            ->route($this->spmRoutePrefix($request).'.capaian.index', ['tahun' => $target->tahun])
            ->with('success', 'Data capaian bulanan SPM berhasil diperbarui.');
    }

    public function destroy(Request $request, DataBulanan $dataBulanan): RedirectResponse
    {
        if (! $dataBulanan->isEditable()) {
            return back()->withErrors([
                'status' => 'Data yang sudah diajukan atau diverifikasi tidak dapat dihapus.',
            ]);
        }

        $tahun = $dataBulanan->target?->tahun ?? (int) now()->year;

        if ($dataBulanan->bukti_dukung_path !== null) {
            Storage::disk('public')->delete($dataBulanan->bukti_dukung_path);
        }

        $dataBulanan->delete();

        return redirect()
            ->route($this->spmRoutePrefix($request).'.capaian.index', ['tahun' => $tahun])
            ->with('success', 'Data capaian bulanan SPM berhasil dihapus.');
    }

    public function submit(Request $request, DataBulanan $dataBulanan): RedirectResponse
    {
        if (! $dataBulanan->isEditable()) {
            return back()->withErrors([
                'status' => 'Hanya data berstatus draft atau ditolak yang dapat diajukan.',
            ]);
        }

        $nilaiSebelum = $this->snapshot($dataBulanan);

        DB::transaction(function () use ($dataBulanan, $nilaiSebelum, $request): void {
            $dataBulanan->update([
                'status' => StatusDataBulanan::Diajukan,
                'catatan_verifikasi' => null,
            ]);

            $this->catatRiwayat(
                $dataBulanan,
                AksiRiwayatData::Submitted,
                $nilaiSebelum,
                null,
                $request->user()?->id
            );
        });

        return back()->with('success', 'Data capaian berhasil diajukan untuk verifikasi.');
    }

    public function verify(Request $request, DataBulanan $dataBulanan): RedirectResponse
    {
        if ($dataBulanan->status !== StatusDataBulanan::Diajukan) {
            return back()->withErrors([
                'status' => 'Hanya data berstatus diajukan yang dapat diverifikasi.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:1000'],
        ]);

        $nilaiSebelum = $this->snapshot($dataBulanan);

        DB::transaction(function () use ($dataBulanan, $validated, $nilaiSebelum, $request): void {
            $dataBulanan->update([
                'status' => StatusDataBulanan::Diverifikasi,
                'verified_by' => $request->user()?->id,
                'verified_at' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ]);

            $this->catatRiwayat(
                $dataBulanan,
                AksiRiwayatData::Verified,
                $nilaiSebelum,
                $validated['catatan_verifikasi'] ?? null,
                $request->user()?->id
            );
        });

        return back()->with('success', 'Data capaian berhasil diverifikasi.');
    }

    public function reject(Request $request, DataBulanan $dataBulanan): RedirectResponse
    {
        if ($dataBulanan->status !== StatusDataBulanan::Diajukan) {
            return back()->withErrors([
                'status' => 'Hanya data berstatus diajukan yang dapat ditolak.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:1000'],
        ]);

        $nilaiSebelum = $this->snapshot($dataBulanan);

        DB::transaction(function () use ($dataBulanan, $validated, $nilaiSebelum, $request): void {
            $dataBulanan->update([
                'status' => StatusDataBulanan::Ditolak,
                'verified_by' => $request->user()?->id,
                'verified_at' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'],
            ]);

            $this->catatRiwayat(
                $dataBulanan,
                AksiRiwayatData::Rejected,
                $nilaiSebelum,
                $validated['catatan_verifikasi'],
                $request->user()?->id
            );
        });

        return back()->with('success', 'Data capaian dikembalikan untuk perbaikan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(DataBulanan $dataBulanan): array
    {
        return [
            'bulan' => $dataBulanan->bulan,
            'jumlah_terlayani' => $dataBulanan->jumlah_terlayani,
            'capaian_persentase' => (float) $dataBulanan->capaian_persentase,
            'status' => $dataBulanan->status?->value,
            'catatan' => $dataBulanan->catatan,
            'catatan_verifikasi' => $dataBulanan->catatan_verifikasi,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $nilaiSebelum
     */
    private function catatRiwayat(
        DataBulanan $dataBulanan,
        AksiRiwayatData $aksi,
        ?array $nilaiSebelum,
        ?string $alasan,
        ?string $userId
    ): void {
        RiwayatData::create([
            'data_bulanan_id' => $dataBulanan->id,
            'aksi' => $aksi,
            'nilai_sebelum' => $nilaiSebelum,
            'nilai_sesudah' => $this->snapshot($dataBulanan),
            'alasan_perubahan' => $alasan,
            'changed_by' => $userId,
        ]);
    }

    private function spmRoutePrefix(Request $request): string
    {
        $currentRouteName = $request->route()?->getName() ?? '';

        return str_contains($currentRouteName, '.spm.')
            ? Str::before($currentRouteName, '.spm.').'.spm'
            : 'admin.spm';
    }
}
