<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\JenisBelanjaController;
use App\Http\Controllers\Admin\SatuanController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TahunAnggaranController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/tahun-anggaran/pilih', [TahunAnggaranController::class, 'pilih'])->name('ta.pilih');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/pengguna/{user}/status', [UserController::class, 'toggleActive'])->name('users.toggle');


        Route::get('/tahun-anggaran', [TahunAnggaranController::class, 'index'])->name('ta.index');
        Route::post('/tahun-anggaran', [TahunAnggaranController::class, 'store'])->name('ta.store');
        Route::put('/tahun-anggaran/{tahunAnggaran}', [TahunAnggaranController::class, 'update'])->name('ta.update');

        // Referensi yang dikelola admin
        Route::prefix('referensi')->name('ref.')->group(function () {
            Route::get('/unit', [UnitController::class, 'index'])->name('units.index');
            Route::post('/unit', [UnitController::class, 'store'])->name('units.store');
            Route::put('/unit/{unit}', [UnitController::class, 'update'])->name('units.update');
            Route::patch('/unit/{unit}/status', [UnitController::class, 'toggleActive'])->name('units.toggle');

            Route::get('/akun', [AkunController::class, 'index'])->name('akuns.index');
            Route::post('/akun', [AkunController::class, 'store'])->name('akuns.store');
            Route::put('/akun/{akun}', [AkunController::class, 'update'])->name('akuns.update');
            Route::patch('/akun/{akun}/status', [AkunController::class, 'toggleActive'])->name('akuns.toggle');

            Route::get('/jenis-belanja', [JenisBelanjaController::class, 'index'])->name('jenis.index');
            Route::post('/jenis-belanja', [JenisBelanjaController::class, 'store'])->name('jenis.store');
            Route::put('/jenis-belanja/{jenisBelanja}', [JenisBelanjaController::class, 'update'])->name('jenis.update');
            Route::delete('/jenis-belanja/{jenisBelanja}', [JenisBelanjaController::class, 'destroy'])->name('jenis.destroy');

            Route::get('/satuan', [SatuanController::class, 'index'])->name('satuans.index');
            Route::post('/satuan', [SatuanController::class, 'store'])->name('satuans.store');
            Route::put('/satuan/{satuan}', [SatuanController::class, 'update'])->name('satuans.update');
            Route::patch('/satuan/{satuan}/status', [SatuanController::class, 'toggleActive'])->name('satuans.toggle');
        });
    });
});

require __DIR__.'/auth.php';
