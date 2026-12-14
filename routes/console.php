<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sirena:impor-kode {file} {--tahun=} {--sheet=}', function (\App\Services\LonglistImporter $importer) {
    $ta = $this->option('tahun')
        ? \App\Models\TahunAnggaran::where('tahun', $this->option('tahun'))->firstOrFail()
        : \App\Models\TahunAnggaran::current();
    $sheet = $this->option('sheet') ?: $this->choice('Sheet', $importer->daftarSheet($this->argument('file')));

    $hasil = $importer->impor($this->argument('file'), $sheet, $ta);
    $this->info("TA {$ta->tahun}: {$hasil['baru']} kode baru, {$hasil['diperbarui']} diperbarui, {$hasil['sub_komponen']} sub komponen ({$hasil['tanpa_unit']} tanpa unit).");
})->purpose('Impor pohon kode anggaran dari Excel longlist');
