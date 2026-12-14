<?php

use App\Http\Controllers\Admin\AntreanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DataStructureController;

Route::redirect('/', '/login');

Route::get('/dashboard', function () {
    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'kurir' => redirect()->route('kurir.dashboard'),
        default => redirect()->route('warga.dashboard'),
    };
})->middleware('auth')->name('dashboard');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/', 'admin.dashboard')->name('dashboard');
    Route::get('/antrean', [AntreanController::class, 'index'])->name('antrean');
    Route::post('/antrean/tugaskan', [AntreanController::class, 'tugaskan'])->name('antrean.tugaskan');
    Route::post('/antrean/undo', [AntreanController::class, 'undo'])->name('antrean.undo');

    // === ROUTE TEMAN B (halaman admin): tulis route baru di antara penanda ini saja ===
    Route::get('/data-structures', [DataStructureController::class, 'index'])->name('data-structures'); // P-03
    Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports'); // P-05
    Route::get('/master-data', [\App\Http\Controllers\Admin\MasterDataController::class, 'index'])->name('master-data'); // P-04
    Route::get('/ringkasan', [\App\Http\Controllers\Admin\RingkasanController::class, 'index'])->name('ringkasan'); // data kartu + tabel tab Peta
    Route::post('/master-data/kurir', [\App\Http\Controllers\Admin\MasterDataController::class, 'storeKurir'])->name('master-data.kurir');
    Route::post('/master-data/warga', [\App\Http\Controllers\Admin\MasterDataController::class, 'storeWarga'])->name('master-data.warga');
    Route::patch('/master-data/rumah/{rumah}/flag', [\App\Http\Controllers\Admin\MasterDataController::class, 'updateFlag'])->name('master-data.flag');
    Route::view('/perangkat', 'admin.perangkat')->name('perangkat'); // Perangkat & Simulasi
    // === AKHIR BLOK TEMAN B ===

    // === ROUTE TEMAN A (peta): tulis route baru di antara penanda ini saja ===

    // === AKHIR BLOK TEMAN A ===
});

Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    // === ROUTE TEMAN B (kurir): tulis route baru di antara penanda ini saja ===
    Route::get('/', [\App\Http\Controllers\Kurir\PanelController::class, 'tugas'])->name('dashboard'); // P-06 Tugas
    Route::get('/data', [\App\Http\Controllers\Kurir\PanelController::class, 'data'])->name('data'); // data Tugas (JSON)
    Route::view('/peta', 'kurir.dashboard')->name('peta'); // peta kurir (halaman lama)
    // === AKHIR BLOK TEMAN B (kurir) ===
});

Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    // === ROUTE TEMAN B (warga): tulis route baru di antara penanda ini saja ===
    Route::get('/', [\App\Http\Controllers\Warga\PanelController::class, 'beranda'])->name('dashboard'); // P-07 Beranda
    Route::get('/lacak', [\App\Http\Controllers\Warga\PanelController::class, 'lacak'])->name('lacak'); // P-07 Lacak
    Route::get('/riwayat', [\App\Http\Controllers\Warga\PanelController::class, 'riwayat'])->name('riwayat'); // P-07 Riwayat
    // === AKHIR BLOK TEMAN B (warga) ===
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/panel-api.php';
require __DIR__.'/auth.php';
