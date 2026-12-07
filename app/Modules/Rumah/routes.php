<?php

use App\Modules\Rumah\Http\Controllers\RumahController;
use Illuminate\Support\Facades\Route;

// Daftar & detail rumah hanya untuk Surveyor, Verifikator, dan Admin (Pimpinan tidak membuka detail rumah — FR-29)
Route::middleware('role:surveyor|verifikator|admin')->group(function () {
    Route::get('/', [RumahController::class, 'index'])->name('index');
    Route::get('/ekspor', [RumahController::class, 'ekspor'])->name('ekspor');
    Route::get('/surveyor-by-wilayah', [RumahController::class, 'surveyorByWilayah'])->name('surveyor-by-wilayah');
});

// RBAC: Hanya Admin yang boleh input rumah baru (FR-10)
Route::middleware('role:admin')->group(function () {
    Route::get('/create', [RumahController::class, 'create'])->name('create');
    Route::post('/',      [RumahController::class, 'store'])->name('store');
});

Route::middleware('role:surveyor|verifikator|admin')->group(function () {
    Route::get('/{rumah}',      [RumahController::class, 'show'])->name('show');
    Route::get('/{rumah}/edit', [RumahController::class, 'edit'])->name('edit');
    Route::put('/{rumah}',      [RumahController::class, 'update'])->name('update');
});
