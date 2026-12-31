<?php

use App\Http\Controllers\Absensi\AbsensiAuditController;
use App\Http\Controllers\Absensi\AbsensiController;
use App\Http\Controllers\Absensi\AbsensiGeneratorController;
use App\Http\Controllers\Absensi\AbsensiHariLiburController;
use App\Http\Controllers\Absensi\AbsensiNotifikasiController;
use App\Http\Controllers\Absensi\AbsensiPengajuanController;
use App\Http\Controllers\Absensi\AbsensiShiftController;
use App\Http\Controllers\Administrasi\SuratMedisController;
use App\Http\Controllers\AppDownloadController;
use App\Http\Controllers\Audit\ActivityAuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Backup\BackupController;
use App\Http\Controllers\Dashboard\RoleDashboardController;
use App\Http\Controllers\Master\JabatanController;
use App\Http\Controllers\Master\LokasiController;
use App\Http\Controllers\Master\PegawaiController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\OrgChart\OrganizationChartController;
use App\Http\Controllers\Spm\SpmAuditController;
use App\Http\Controllers\Spm\SpmCapaianController;
use App\Http\Controllers\Spm\SpmDashboardController;
use App\Http\Controllers\Spm\SpmLaporanController;
use App\Http\Controllers\Spm\SpmMasterController;
use App\Http\Controllers\Spm\SpmRekapController;
use App\Http\Controllers\Spm\SpmTargetController;
use App\Http\Controllers\Spm\SpmVisualisasiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if ($user === null) {
        return redirect()->route('login');
    }

    return redirect()->to($user->loadMissing('role')->homeUrl());
})->name('home');
Route::get('/debug-ip', function (Request $request) {
    return [
        'ip' => $request->ip(),
        'remote_addr' => $request->server('REMOTE_ADDR'),
        'xff' => $request->header('X-Forwarded-For'),
        'cf_ip' => $request->header('CF-Connecting-IP'),
    ];
});
Route::post('/sidebar/toggle', function (Request $request) {
    $request->session()->put('sidebar_open', $request->boolean('open'));

    return response()->json(['success' => true]);
})->name('sidebar.toggle');

// Authentication (Guest)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'loginPage'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    // Route::get('register', [RegisterController::class, 'create'])->name('register');
    // Route::post('register', [RegisterController::class, 'store']); -> turn off register for security purpose
});

Route::post('logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
Route::prefix('download-presensi')->name('download-presensi.')->group(function (): void {
    Route::get('/', [AppDownloadController::class, 'index'])->name('index');
    Route::get('/file', [AppDownloadController::class, 'download'])->name('file');
});
$registerAbsensiRoutes = static function (): void {
    Route::prefix('absensi')->name('absensi.')->group(function (): void {
        Route::get('/', [AbsensiController::class, 'absensiPage'])->name('dashboard');
        Route::post('/cek-lokasi', [AbsensiController::class, 'cekLokasi'])
            ->middleware('throttle:absensi-check')
            ->name('cek-lokasi');
        Route::post('/masuk', [AbsensiController::class, 'masuk'])
            ->middleware('throttle:absensi-submit')
            ->name('masuk');
        Route::post('/keluar', [AbsensiController::class, 'keluar'])
            ->middleware('throttle:absensi-submit')
            ->name('keluar');
        Route::get('/data', [AbsensiController::class, 'index'])->name('index');
        Route::get('/foto/{absensi}/{tipe}', [AbsensiController::class, 'foto'])
            ->whereIn('tipe', ['masuk', 'keluar'])
            ->name('foto');
        Route::get('/rekap', [AbsensiController::class, 'rekap'])->name('rekap');
        Route::get('/rekap/export', [AbsensiController::class, 'exportRekap'])->name('rekap.export');

        Route::prefix('pengajuan')->name('pengajuan.')->group(function (): void {
            Route::get('/', [AbsensiPengajuanController::class, 'index'])->name('index');
            Route::get('/buat', [AbsensiPengajuanController::class, 'create'])->name('create');
            Route::post('/', [AbsensiPengajuanController::class, 'store'])->name('store');
            Route::get('/{pengajuan}/lampiran', [AbsensiPengajuanController::class, 'lampiran'])->name('lampiran');
        });

        Route::middleware('role:admin,kapus,kepala_tu')->group(function (): void {
            Route::get('/pengaturan', [AbsensiController::class, 'pengaturan'])->name('pengaturan');
            Route::put('/pengaturan', [AbsensiController::class, 'updatePengaturan'])->name('pengaturan.update');
            Route::put('/pengaturan/shift', [AbsensiController::class, 'updateShiftPegawai'])->name('pengaturan.shift');

            Route::get('/pengaturan/shift-satpam', [AbsensiShiftController::class, 'index'])->name('pengaturan.shift-satpam.index');
            Route::put('/pengaturan/shift-satpam/master', [AbsensiShiftController::class, 'updateMasterShifts'])->name('pengaturan.shift-satpam.master.update');
            Route::put('/pengaturan/shift-satpam/jadwal', [AbsensiShiftController::class, 'updateSchedules'])->name('pengaturan.shift-satpam.jadwal.update');
            Route::post('/pengaturan/shift-satpam/generate', [AbsensiShiftController::class, 'generateRotation'])->name('pengaturan.shift-satpam.generate');

            Route::get('/pengaturan/hari-libur', [AbsensiHariLiburController::class, 'index'])->name('pengaturan.hari-libur.index');
            Route::post('/pengaturan/hari-libur', [AbsensiHariLiburController::class, 'store'])->name('pengaturan.hari-libur.store');
            Route::put('/pengaturan/hari-libur/{hariLibur}', [AbsensiHariLiburController::class, 'update'])->name('pengaturan.hari-libur.update');
            Route::delete('/pengaturan/hari-libur/{hariLibur}', [AbsensiHariLiburController::class, 'destroy'])->name('pengaturan.hari-libur.destroy');
            Route::post('/pengaturan/hari-libur/sync-skb', [AbsensiHariLiburController::class, 'syncSkb'])->name('pengaturan.hari-libur.sync-skb');

            Route::post('/pengajuan/{pengajuan}/setujui', [AbsensiPengajuanController::class, 'approve'])->name('pengajuan.approve');
            Route::post('/pengajuan/{pengajuan}/tolak', [AbsensiPengajuanController::class, 'reject'])->name('pengajuan.reject');

            Route::get('/audit', [AbsensiAuditController::class, 'index'])->name('audit.index');
            Route::post('/audit/{auditLog}/tinjau', [AbsensiAuditController::class, 'markReviewed'])->name('audit.review');
            Route::post('/audit/tinjau-semua', [AbsensiAuditController::class, 'markAllReviewed'])->name('audit.review-all');

            Route::get('/notifikasi', [AbsensiNotifikasiController::class, 'index'])->name('notifikasi.index');
            Route::post('/notifikasi/kirim', [AbsensiNotifikasiController::class, 'send'])->name('notifikasi.send');
        });

        Route::middleware('role:admin')
            ->prefix('generator')
            ->name('generator.')
            ->group(function (): void {
                Route::get('/', [AbsensiGeneratorController::class, 'index'])->name('index');
                Route::post('/', [AbsensiGeneratorController::class, 'generate'])->name('store');
            });
    });
};

$registerPegawaiRoutes = static function (): void {
    Route::get('pegawai/import/template', [PegawaiController::class, 'downloadTemplate'])
        ->name('pegawai.import.template');
    Route::post('pegawai/import', [PegawaiController::class, 'import'])
        ->name('pegawai.import');
    Route::resource('pegawai', PegawaiController::class);
};

$registerSpmRoutes = static function (): void {
    Route::prefix('spm')->name('spm.')->group(function (): void {
        // Dapat diakses seluruh role terautentikasi (termasuk pegawai - read only)
        Route::get('/', [SpmDashboardController::class, 'index'])->name('dashboard');
        Route::get('/rekap', [SpmRekapController::class, 'index'])->name('rekap.index');
        Route::get('/rekap/export', [SpmRekapController::class, 'export'])->name('rekap.export');
        Route::get('/laporan', [SpmLaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{indikator}', [SpmLaporanController::class, 'show'])->name('laporan.show');
        Route::get('/visualisasi', [SpmVisualisasiController::class, 'index'])->name('visualisasi.index');

        // Input capaian & upload/hapus bukti (admin/programmer/kapus/kepala_tu atau PJ indikator terkait)
        Route::get('/capaian', [SpmCapaianController::class, 'index'])->name('capaian.index');
        Route::put('/capaian', [SpmCapaianController::class, 'upsert'])
            ->middleware('throttle:spm-write')
            ->name('capaian.upsert');
        Route::post('/capaian/{indikator}/bukti', [SpmCapaianController::class, 'storeBukti'])
            ->middleware('throttle:spm-write')
            ->name('capaian.bukti.store');
        Route::delete('/capaian/bukti/{bukti}', [SpmCapaianController::class, 'destroyBukti'])
            ->middleware('throttle:spm-write')
            ->name('capaian.bukti.destroy');

        // Preview & download bukti, serta tampilan read-only Target & Master (admin/programmer/kapus/kepala_tu)
        Route::middleware('role:admin,programmer,kapus,kepala_tu')->group(function (): void {
            Route::get('/capaian/bukti/{bukti}/download', [SpmCapaianController::class, 'downloadBukti'])
                ->name('capaian.bukti.download');
            Route::get('/capaian/bukti/{bukti}/preview', [SpmCapaianController::class, 'previewBukti'])
                ->name('capaian.bukti.preview');

            Route::get('/target', [SpmTargetController::class, 'index'])->name('target.index');

            Route::prefix('master')->name('master.')->group(function (): void {
                Route::get('/', [SpmMasterController::class, 'index'])->name('index');
            });
        });

        // Pengelolaan penuh SPM khusus pimpinan & admin (kunci/buka periode, ubah target, ubah master, audit log)
        Route::middleware('role:admin,kapus,kepala_tu')->group(function (): void {
            Route::post('/periode/kunci', [SpmCapaianController::class, 'lockPeriode'])
                ->middleware('throttle:spm-write')
                ->name('periode.lock');
            Route::post('/periode/buka', [SpmCapaianController::class, 'unlockPeriode'])
                ->middleware('throttle:spm-write')
                ->name('periode.unlock');

            Route::put('/target', [SpmTargetController::class, 'upsert'])
                ->middleware('throttle:spm-write')
                ->name('target.upsert');
            Route::post('/target/salin', [SpmTargetController::class, 'copyFromYear'])
                ->middleware('throttle:spm-write')
                ->name('target.copy');

            Route::prefix('master')->name('master.')->group(function (): void {
                Route::put('/indikator/{indikator}', [SpmMasterController::class, 'updateIndikator'])
                    ->middleware('throttle:spm-write')
                    ->name('indikator.update');
            });

            Route::get('/audit', [SpmAuditController::class, 'index'])->name('audit.index');
        });
    });
};

$registerAuditRoutes = static function (): void {
    Route::middleware('role:admin,kapus,kepala_tu')->group(function (): void {
        Route::get('/audit-aktivitas', [ActivityAuditController::class, 'index'])->name('audit.index');
    });
};

$registerOrgChartRoutes = static function (): void {
    Route::middleware('role:admin,kapus,kepala_tu')
        ->prefix('bagan-organisasi')
        ->name('org-chart.')
        ->group(function (): void {
            Route::get('/', [OrganizationChartController::class, 'index'])->name('index');
            Route::post('/', [OrganizationChartController::class, 'store'])->name('store');
            Route::put('/{organizationChart}', [OrganizationChartController::class, 'update'])->name('update');
            Route::post('/{organizationChart}/duplikat', [OrganizationChartController::class, 'duplicate'])->name('duplicate');
            Route::delete('/{organizationChart}', [OrganizationChartController::class, 'destroy'])->name('destroy');
        });
};

$registerAdministrasiRoutes = static function (): void {
    Route::middleware('role:admin,kapus,kepala_tu')
        ->prefix('administrasi/surat-medis')
        ->name('administrasi.surat-medis.')
        ->group(function (): void {
            Route::get('/', [SuratMedisController::class, 'index'])->name('index');
            Route::get('/buat', [SuratMedisController::class, 'create'])->name('create');
            Route::post('/', [SuratMedisController::class, 'store'])
                ->middleware('throttle:administrasi-write')
                ->name('store');
            Route::get('/{suratMedis}/ubah', [SuratMedisController::class, 'edit'])->name('edit');
            Route::put('/{suratMedis}', [SuratMedisController::class, 'update'])
                ->middleware('throttle:administrasi-write')
                ->name('update');
            Route::get('/{suratMedis}/cetak', [SuratMedisController::class, 'print'])->name('print');
            Route::delete('/{suratMedis}', [SuratMedisController::class, 'destroy'])
                ->middleware('throttle:administrasi-write')
                ->name('destroy');
        });
};

// Protected Role-Based Routes
Route::middleware(['auth'])->group(function () use ($registerAbsensiRoutes, $registerAdministrasiRoutes, $registerAuditRoutes, $registerOrgChartRoutes, $registerPegawaiRoutes, $registerSpmRoutes) {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user()->loadMissing('role');

        if ($user->role !== null) {
            return redirect()->to($user->homeUrl());
        }

        return view('master.dashboard');
    })->name('dashboard');

    // Shared Absensi, SPM, Org Chart, Administrasi, & Audit Routes (accessible by authorized roles)
    $registerAbsensiRoutes();
    $registerSpmRoutes();
    $registerOrgChartRoutes();
    $registerAdministrasiRoutes();
    $registerAuditRoutes();

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () use ($registerAbsensiRoutes, $registerAdministrasiRoutes, $registerAuditRoutes, $registerOrgChartRoutes, $registerPegawaiRoutes, $registerSpmRoutes) {
            Route::get('/', [RoleDashboardController::class, 'admin'])->name('dashboard');
            $registerPegawaiRoutes();
            Route::resource('unit', UnitController::class);
            Route::resource('jabatan', JabatanController::class);
            Route::resource('lokasi', LokasiController::class);
            Route::resource('role', RoleController::class)->except(['show']);
            $registerAbsensiRoutes();
            $registerSpmRoutes();
            $registerOrgChartRoutes();
            $registerAdministrasiRoutes();
            $registerAuditRoutes();

            Route::prefix('backup')->name('backup.')->group(function (): void {
                Route::get('/', [BackupController::class, 'index'])->name('index');
                Route::post('/', [BackupController::class, 'store'])
                    ->middleware('throttle:backup-write')
                    ->name('store');
                Route::post('/prune', [BackupController::class, 'prune'])
                    ->middleware('throttle:backup-write')
                    ->name('prune');
                Route::get('/{filename}/download', [BackupController::class, 'download'])
                    ->where('filename', '[A-Za-z0-9._-]+')
                    ->name('download');
                Route::delete('/{filename}', [BackupController::class, 'destroy'])
                    ->where('filename', '[A-Za-z0-9._-]+')
                    ->name('destroy');
            });
        });

    Route::prefix('programmer')
        ->name('programmer.')
        ->middleware('role:programmer')
        ->group(function () use ($registerAbsensiRoutes, $registerSpmRoutes) {
            Route::get('/', [RoleDashboardController::class, 'programmer'])->name('dashboard');
            $registerAbsensiRoutes();
            $registerSpmRoutes();
        });

    Route::prefix('kepala-puskesmas')
        ->name('kepala-puskesmas.')
        ->middleware('role:kapus')
        ->group(function () use ($registerAbsensiRoutes, $registerAdministrasiRoutes, $registerAuditRoutes, $registerOrgChartRoutes, $registerPegawaiRoutes, $registerSpmRoutes) {
            Route::get('/', [RoleDashboardController::class, 'kapus'])->name('dashboard');
            $registerPegawaiRoutes();
            $registerAbsensiRoutes();
            $registerSpmRoutes();
            $registerOrgChartRoutes();
            $registerAdministrasiRoutes();
            $registerAuditRoutes();
        });

    Route::prefix('kepala-tu')
        ->name('kepala-tu.')
        ->middleware('role:kepala_tu')
        ->group(function () use ($registerAbsensiRoutes, $registerAdministrasiRoutes, $registerAuditRoutes, $registerOrgChartRoutes, $registerPegawaiRoutes, $registerSpmRoutes) {
            Route::get('/', [RoleDashboardController::class, 'kepalaTu'])->name('dashboard');
            $registerPegawaiRoutes();
            $registerAbsensiRoutes();
            $registerSpmRoutes();
            $registerOrgChartRoutes();
            $registerAdministrasiRoutes();
            $registerAuditRoutes();
        });

    Route::prefix('pegawai')
        ->name('pegawai.')
        ->middleware('role:pegawai')
        ->group(function () use ($registerAbsensiRoutes, $registerSpmRoutes) {
            Route::get('/', [RoleDashboardController::class, 'pegawai'])->name('dashboard');
            $registerAbsensiRoutes();
            $registerSpmRoutes();
        });
});

include 'auth.php';
