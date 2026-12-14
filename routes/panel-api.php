<?php

use App\Http\Controllers\Admin\PenugasanApiController;
use App\Http\Controllers\Admin\PetaApiController;
use App\Http\Controllers\Admin\SimulasiApiController;
use App\Http\Controllers\Api\GalonController;
use App\Http\Controllers\Kurir\TugasApiController;
use App\Http\Controllers\PosisiKurirController;
use Illuminate\Support\Facades\Route;

/*
| API internal yang dipanggil dari halaman (fetch) memakai sesi login, jadi aman lewat middleware auth + role.
| File ini milik pemilik repo. Teman A dan B tidak menyunting file ini.
| Setiap POST wajib mengirim header X-CSRF-TOKEN (dari <meta name="csrf-token">) dan Accept: application/json.
*/

// ===================== ADMIN =====================
Route::middleware(['auth', 'role:admin'])->prefix('admin/api')->name('admin.api.')->group(function () {
    Route::get('/peta', [PetaApiController::class, 'index'])->name('peta');
    Route::get('/antrean', [PenugasanApiController::class, 'antrean'])->name('antrean');
    Route::post('/tugaskan', [PenugasanApiController::class, 'tugaskan'])->name('tugaskan');
    Route::post('/undo', [PenugasanApiController::class, 'undo'])->name('undo');
    Route::post('/galon/{galon}/level', [GalonController::class, 'adminLevel'])->name('galon.level');
    Route::post('/simulasi', [SimulasiApiController::class, 'putaran'])->name('simulasi');
    Route::post('/simulasi/reset', [SimulasiApiController::class, 'reset'])->name('simulasi.reset');
});

// ===================== KURIR =====================
Route::middleware(['auth', 'role:kurir'])->prefix('kurir/api')->name('kurir.api.')->group(function () {
    Route::get('/peta', [PetaApiController::class, 'kurir'])->name('peta');
    Route::post('/tugas/{tugas}/tiba', [TugasApiController::class, 'tiba'])->name('tugas.tiba');
    Route::post('/mulai', [TugasApiController::class, 'mulai'])->name('mulai');
    Route::post('/posisi', [PosisiKurirController::class, 'simpan'])->name('posisi');
});

// ===================== WARGA =====================
Route::middleware(['auth', 'role:warga'])->prefix('warga/api')->name('warga.api.')->group(function () {
    Route::get('/peta', [PetaApiController::class, 'warga'])->name('peta');
    Route::get('/posisi', [PosisiKurirController::class, 'warga'])->name('posisi');
    Route::post('/galon/level', [GalonController::class, 'wargaLevel'])->name('galon.level');
});