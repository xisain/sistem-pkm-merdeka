<?php

use App\Http\Controllers\Absensi\AbsensiController;
use App\Http\Controllers\Absensi\AbsensiNotifikasiController;
use App\Http\Controllers\Absensi\AbsensiPengajuanController;
use App\Http\Controllers\Api\V1\AbsensiApiController;
use App\Http\Controllers\Api\V1\AbsensiPengajuanApiController;
use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:api-login')
            ->name('login');

        Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])->name('me');
            Route::post('/fcm-token', [AuthController::class, 'storeFcmToken'])->name('fcm-token');
            Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('/logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
        });
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])
        ->prefix('absensi')
        ->name('absensi.')
        ->group(function (): void {
            Route::get('/status', [AbsensiApiController::class, 'status'])->name('status');
            Route::post('/cek-lokasi', [AbsensiController::class, 'cekLokasi'])
                ->middleware('throttle:absensi-check')
                ->name('cek-lokasi');
            Route::post('/masuk', [AbsensiController::class, 'masuk'])
                ->middleware('throttle:absensi-submit')
                ->name('masuk');
            Route::post('/keluar', [AbsensiController::class, 'keluar'])
                ->middleware('throttle:absensi-submit')
                ->name('keluar');
            Route::get('/riwayat', [AbsensiApiController::class, 'riwayat'])->name('riwayat');
            Route::get('/rekap', [AbsensiApiController::class, 'rekap'])->name('rekap');
            Route::get('/foto/{absensi}/{tipe}', [AbsensiController::class, 'foto'])
                ->whereIn('tipe', ['masuk', 'keluar'])
                ->name('foto');

            Route::prefix('pengajuan')->name('pengajuan.')->group(function (): void {
                Route::get('/', [AbsensiPengajuanApiController::class, 'index'])->name('index');
                Route::post('/', [AbsensiPengajuanApiController::class, 'store'])->name('store');
                Route::get('/{pengajuan}', [AbsensiPengajuanApiController::class, 'show'])->name('show');
                Route::get('/{pengajuan}/lampiran', [AbsensiPengajuanController::class, 'lampiran'])->name('lampiran');
            });

            Route::middleware('role:admin,kapus,kepala_tu')
                ->prefix('notifikasi')
                ->name('notifikasi.')
                ->group(function (): void {
                    Route::post('/kirim', [AbsensiNotifikasiController::class, 'sendApi'])->name('send');
                });
        });
});
