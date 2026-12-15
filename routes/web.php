<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\JenisBelanjaController;
use App\Http\Controllers\Admin\KodeAnggaranController;
use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\SatuanController;
use App\Http\Controllers\Admin\UnitController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\PaguController;
use App\Http\Controllers\PemeriksaanController;
use App\Http\Controllers\PersetujuanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RabController;
use App\Http\Controllers\RabPendukungController;
use App\Http\Controllers\TahunAnggaranController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/rab', [RabController::class, 'index'])->middleware('role:pic,admin')->name('rab.index');
    Route::post('/rab/buka/{sub}', [RabController::class, 'buka'])->name('rab.buka');
    Route::middleware('role:pic')->group(function () {
        Route::post('/sub-komponen', [\App\Http\Controllers\SubKomponenUnitController::class, 'store'])->name('subkomponen.store');
        Route::put('/sub-komponen/{sub}', [\App\Http\Controllers\SubKomponenUnitController::class, 'update'])->name('subkomponen.update');
        Route::delete('/sub-komponen/{sub}', [\App\Http\Controllers\SubKomponenUnitController::class, 'destroy'])->name('subkomponen.destroy');
    });
    Route::get('/rab/{rab}', [RabController::class, 'show'])->name('rab.show');
    Route::put('/rab/{rab}', [RabController::class, 'update'])->name('rab.update');
    Route::post('/rab/{rab}/baris', [RabController::class, 'tambahBaris'])->name('rab.baris.store');
    Route::put('/rab/{rab}/baris/{baris}', [RabController::class, 'ubahBaris'])->name('rab.baris.update');
    Route::delete('/rab/{rab}/baris/{baris}', [RabController::class, 'hapusBaris'])->name('rab.baris.destroy');
    Route::post('/rab/{rab}/catatan', [RabPendukungController::class, 'catatanStore'])->name('rab.catatan.store');
    Route::patch('/rab/{rab}/catatan/{catatan}', [RabPendukungController::class, 'catatanSelesai'])->name('rab.catatan.selesai');
    Route::delete('/rab/{rab}/catatan/{catatan}', [RabPendukungController::class, 'catatanHapus'])->name('rab.catatan.destroy');
    Route::post('/rab/{rab}/lampiran', [RabPendukungController::class, 'lampiranStore'])->name('rab.lampiran.store');
    Route::get('/rab/{rab}/lampiran/{lampiran}', [RabPendukungController::class, 'lampiranUnduh'])->name('rab.lampiran.show');
    Route::delete('/rab/{rab}/lampiran/{lampiran}', [RabPendukungController::class, 'lampiranHapus'])->name('rab.lampiran.destroy');
    Route::post('/rab/{rab}/salin', [RabPendukungController::class, 'salin'])->name('rab.salin');
    Route::post('/notifikasi/baca', [RabPendukungController::class, 'notifikasiBaca'])->name('notifikasi.baca');
    Route::post('/rab/{rab}/{aksi}', [PersetujuanController::class, 'aksi'])->whereIn('aksi', ['ajukan', 'tarik', 'setujui', 'kembalikan', 'terima', 'buka'])->name('rab.aksi');
    Route::get('/persetujuan', [PersetujuanController::class, 'index'])->middleware('role:kabid')->name('persetujuan.index');
    Route::get('/pemeriksaan', [PemeriksaanController::class, 'index'])->middleware('role:admin')->name('pemeriksaan.index');
    Route::get('/rekap', [PemeriksaanController::class, 'rekap'])->middleware('role:admin,pimpinan')->name('rekap.index');
    Route::get('/laporan', [EksporController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/pratinjau', [EksporController::class, 'pratinjau'])->name('laporan.pratinjau');
    Route::get('/laporan/unduh', [EksporController::class, 'unduh'])->name('laporan.unduh');
    Route::get('/unduh/rab/{rab}.xlsx', [EksporController::class, 'rabExcel'])->name('unduh.rab.excel');
    Route::get('/unduh/rab/{rab}.pdf', [EksporController::class, 'rabPdf'])->name('unduh.rab.pdf');
    Route::get('/unduh/pagu/{versi}.xlsx', [EksporController::class, 'paguExcel'])->name('unduh.pagu.excel');
    Route::get('/unduh/rekap.xlsx', [EksporController::class, 'rekapExcel'])->name('unduh.rekap.excel');

    Route::get('/pagu', [PaguController::class, 'index'])->name('pagu.index');
    Route::put('/pagu/item/{item}', [PaguController::class, 'ubahItem'])->name('pagu.item.update');
    Route::middleware('role:admin')->group(function () {
        Route::post('/pagu/versi', [PaguController::class, 'buat'])->name('pagu.versi.store');
        Route::put('/pagu/versi/{versi}', [PaguController::class, 'ubahVersi'])->name('pagu.versi.update');
        Route::post('/pagu/versi/{versi}/tetapkan', [PaguController::class, 'tetapkan'])->name('pagu.versi.tetapkan');
        Route::delete('/pagu/versi/{versi}', [PaguController::class, 'hapus'])->name('pagu.versi.destroy');
    });
    Route::get('/admin/pengaturan', [PengaturanController::class, 'edit'])->middleware('role:admin')->name('admin.pengaturan');
    Route::put('/admin/pengaturan', [PengaturanController::class, 'update'])->middleware('role:admin')->name('admin.pengaturan.update');
    Route::get('/admin/aktivitas', [PemeriksaanController::class, 'aktivitas'])->middleware('role:admin')->name('admin.aktivitas');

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

            Route::get('/kode-anggaran', [KodeAnggaranController::class, 'index'])->name('kode.index');
            Route::post('/kode-anggaran', [KodeAnggaranController::class, 'store'])->name('kode.store');
            Route::put('/kode-anggaran/{kode}', [KodeAnggaranController::class, 'update'])->name('kode.update');
            Route::patch('/kode-anggaran/{kode}/status', [KodeAnggaranController::class, 'toggleActive'])->name('kode.toggle');
            Route::post('/kode-anggaran/impor/cek', [KodeAnggaranController::class, 'cekImpor'])->name('kode.impor.cek');
            Route::post('/kode-anggaran/impor', [KodeAnggaranController::class, 'impor'])->name('kode.impor');

            Route::get('/lookup/{jenis}', [LookupController::class, 'index'])->name('lookup.index');
            Route::post('/lookup/{jenis}', [LookupController::class, 'store'])->name('lookup.store');
            Route::put('/lookup/{jenis}/{id}', [LookupController::class, 'update'])->name('lookup.update');
            Route::patch('/lookup/{jenis}/{id}/status', [LookupController::class, 'toggleActive'])->name('lookup.toggle');

            Route::get('/satuan', [SatuanController::class, 'index'])->name('satuans.index');
            Route::post('/satuan', [SatuanController::class, 'store'])->name('satuans.store');
            Route::put('/satuan/{satuan}', [SatuanController::class, 'update'])->name('satuans.update');
            Route::patch('/satuan/{satuan}/status', [SatuanController::class, 'toggleActive'])->name('satuans.toggle');
        });
    });
});

require __DIR__.'/auth.php';
