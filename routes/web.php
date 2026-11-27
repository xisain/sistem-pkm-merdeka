<?php

use App\Http\Controllers\Absensi\AbsensiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Master\JabatanController;
use App\Http\Controllers\Master\LokasiController;
use App\Http\Controllers\Master\PegawaiController;
use App\Http\Controllers\Master\UnitController;
use App\Http\Controllers\SPM\IndikatorController;
use App\Http\Controllers\SPM\SPMController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::post('/sidebar/toggle', function (Request $request) {
    $request->session()->put('sidebar_open', $request->boolean('open'));

    return response()->json(['success' => true]);
})->name('sidebar.toggle');

// Authentication (Guest)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'loginPage'])->name('login');
    Route::post('login', [LoginController::class, 'login']);
    Route::get('register', [RegisterController::class, 'create'])->name('register');
    Route::post('register', [RegisterController::class, 'store']);
});

Route::post('logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

$registerAbsensiRoutes = static function (): void {
    Route::prefix('absensi')->name('absensi.')->group(function (): void {
        Route::get('/', [AbsensiController::class, 'absensiPage'])->name('dashboard');
        Route::post('/cek-lokasi', [AbsensiController::class, 'cekLokasi'])->name('cek-lokasi');
        Route::post('/masuk', [AbsensiController::class, 'masuk'])->name('masuk');
        Route::post('/keluar', [AbsensiController::class, 'keluar'])->name('keluar');
        Route::get('/data', [AbsensiController::class, 'index'])->name('index');
        Route::get('/rekap', [AbsensiController::class, 'rekap'])->name('rekap');
    });
};

$registerSPMRoutes = static function (): void {
    Route::prefix('standar-pelayanan-minimal')->name('spm.')->group(function (): void {
        Route::get('/', [SPMController::class, 'index'])->name('dashboard');
        Route::resource('indikator', IndikatorController::class)->names('indikator');
    });
};

// Protected Role-Based Routes
Route::middleware(['auth'])->group(function () use ($registerAbsensiRoutes, $registerSPMRoutes) {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user()->loadMissing('role');

        if ($user->role !== null) {
            return redirect()->to($user->homeUrl());
        }

        return view('master.dashboard');
    })->name('dashboard');

    // Shared Absensi Routes (accessible by all authenticated roles)
    $registerAbsensiRoutes();

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin,programmer')
        ->group(function () use ($registerAbsensiRoutes, $registerSPMRoutes) {
            Route::resource('pegawai', PegawaiController::class);
            Route::resource('unit', UnitController::class);
            Route::resource('jabatan', JabatanController::class);
            Route::resource('lokasi', LokasiController::class);
            $registerSPMRoutes();
            $registerAbsensiRoutes();
        });

    Route::prefix('kepala-puskesmas')
        ->name('kepala-puskesmas.')
        ->middleware('role:kapus')
        ->group(function () use ($registerAbsensiRoutes) {
            Route::resource('pegawai', PegawaiController::class);
            $registerAbsensiRoutes();
        });

    Route::prefix('kepala-tu')
        ->name('kepala-tu.')
        ->middleware('role:kepala_tu')
        ->group(function () use ($registerAbsensiRoutes) {
            Route::resource('pegawai', PegawaiController::class);
            $registerAbsensiRoutes();
        });

    Route::prefix('pegawai')
        ->name('pegawai.')
        ->middleware('role:pegawai')
        ->group(function () use ($registerAbsensiRoutes) {
            Route::get('/', function () {
                return view('master.dashboard');
            })->name('dashboard');
            $registerAbsensiRoutes();
        });
});

include 'auth.php';
