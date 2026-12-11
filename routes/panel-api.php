<?php

use App\Http\Controllers\Admin\PetaApiController;
use App\Http\Controllers\Api\GalonController;
use Illuminate\Support\Facades\Route;

/*
| API internal yang dipanggil dari halaman (fetch) memakai sesi login, jadi aman lewat middleware auth + role.
| File ini milik pemilik repo. Teman A dan B tidak menyunting file ini.
| Setiap POST wajib mengirim header X-CSRF-TOKEN (dari <meta name="csrf-token">) dan Accept: application/json.
*/

// ===================== ADMIN =====================
Route::middleware(['auth', 'role:admin'])->prefix('admin/api')->name('admin.api.')->group(function () {
    Route::get('/peta', [PetaApiController::class, 'index'])->name('peta');
    Route::post('/galon/{galon}/level', [GalonController::class, 'adminLevel'])->name('galon.level');
});

// ===================== WARGA =====================
Route::middleware(['auth', 'role:warga'])->prefix('warga/api')->name('warga.api.')->group(function () {
    Route::post('/galon/level', [GalonController::class, 'wargaLevel'])->name('galon.level');
});