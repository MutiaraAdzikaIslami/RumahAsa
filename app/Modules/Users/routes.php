<?php

use App\Modules\Users\Http\Controllers\RoleController;
use App\Modules\Users\Http\Controllers\UserController;
use App\Modules\Users\Http\Controllers\UserFormDataController;
use Illuminate\Support\Facades\Route;

// scrum-15: Endpoint untuk form user
Route::get('/form-data',  [UserFormDataController::class, 'index'])->name('form-data');
Route::get('/roles',      [RoleController::class, 'index'])->name('roles');

// scrum-14: CRUD user
Route::get('/',                      [UserController::class, 'index'])->name('index');
Route::get('/create',                [UserController::class, 'create'])->name('create');
Route::get('/{user}/edit',           [UserController::class, 'edit'])->name('edit');
Route::get('/{user}/turnover-info',  [UserController::class, 'turnoverInfo'])->name('turnover-info');
Route::get('/{user}',                [UserController::class, 'show'])->name('show');
Route::post('/',                     [UserController::class, 'store'])->name('store');
Route::put('/{user}',                [UserController::class, 'update'])->name('update');
Route::patch('/{user}/toggle-aktif', [UserController::class, 'toggleAktif'])->name('toggle-aktif');
Route::delete('/{user}',             [UserController::class, 'destroy'])->name('destroy');
Route::post('/{userId}/restore',     [UserController::class, 'restore'])->name('restore');

// scrum-16: Reset password (FR-07) — harus sebelum /{user} supaya route-nya ke-match
Route::post('/{user}/reset-password', [UserController::class, 'resetPassword'])->name('reset-password');
