<?php

use App\Http\Controllers\Admin\PetaApiController;
use Illuminate\Support\Facades\Route;

/*
| API internal yang dipanggil dari halaman (fetch) memakai sesi login, jadi aman lewat middleware auth + role.
| File ini milik pemilik repo. Teman A dan B tidak menyunting file ini.
*/

// ===================== ADMIN =====================
Route::middleware(['auth', 'role:admin'])->prefix('admin/api')->name('admin.api.')->group(function () {
    Route::get('/peta', [PetaApiController::class, 'index'])->name('peta');
});