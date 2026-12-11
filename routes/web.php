<?php

use App\Http\Controllers\Admin\AntreanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
});
Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::view('/', 'kurir.dashboard')->name('dashboard');
});
Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    Route::view('/', 'warga.dashboard')->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/panel-api.php';
require __DIR__.'/auth.php';
