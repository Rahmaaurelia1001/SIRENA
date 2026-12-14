<?php

namespace App\Services;

use App\Models\KodeAnggaran;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Impor pohon kode anggaran dari file Excel longlist RKA-K/L.
 *
 * Format longlist PPSDMAP: kolom A = kode, D = uraian, R = penanda baris
 * (Prog, KEG, KRO, RO, Komp, sKmp, akun, atau kode unit untuk baris detil),
 * T = satuan volume, W-Y = belanja operasional, Z-AC = non operasional/modal.
 */
class LonglistImporter
{
    private const PENANDA = [
        'prog' => 'program',
        'keg' => 'kegiatan',
        'kro' => 'kro',
        'ro' => 'ro',
        'komp' => 'komponen',
        'skmp' => 'sub_komponen',
    ];

    public function daftarSheet(string $path): array
    {
        return IOFactory::createReaderForFile($path)->listWorksheetNames($path);
    }

    /** @return array{baru:int, diperbarui:int, sub_komponen:int, tanpa_unit:int} */
    public function impor(string $path, string $sheet, TahunAnggaran $ta): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly([$sheet]);
        // Hanya kolom A sampai AC yang dibaca, supaya hemat memori.
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return strlen($columnAddress) === 1 || $columnAddress <= 'AC';
            }
        });
        $ws = $reader->load($path)->getSheetByName($sheet);
        $lastRow = max($ws->getHighestDataRow('A'), $ws->getHighestDataRow('R'), 1);
        $rows = $ws->rangeToArray("A1:AC{$lastRow}", null, false, false, false);

        // Peta kode unit tanpa spasi ("SF1" dan "SF 1" sama).
        $unitByKode = Unit::whereNotNull('kode')->get()->keyBy(fn ($u) => $this->normalKode($u->kode));

        $stat = ['baru' => 0, 'diperbarui' => 0, 'sub_komponen' => 0, 'tanpa_unit' => 0];
        $stack = [];          // level => model
        $urutan = 0;
        $unitHitung = [];     // sub_komponen id => [unit_id => jumlah baris]
        $sifatHitung = [];    // komponen id => ['op' => n, 'non' => n]
        $satuanBaru = [];

        DB::transaction(function () use ($rows, $ta, $unitByKode, &$stat, &$stack, &$urutan, &$unitHitung, &$sifatHitung, &$satuanBaru) {
            $levels = array_keys(KodeAnggaran::LEVELS);

            foreach ($rows as $r) {
                $penanda = strtolower(trim((string) ($r[17] ?? '')));
                $level = self::PENANDA[$penanda] ?? null;

                if ($level) {
                    $kode = trim((string) ($r[0] ?? ''));
                    if ($kode === '') {
                        continue;
                    }
                    $idx = array_search($level, $levels, true);
                    $parent = null;
                    for ($i = $idx - 1; $i >= 0; $i--) {
                        if (isset($stack[$levels[$i]])) {
                            $parent = $stack[$levels[$i]];
                            break;
                        }
                    }
                    $satuan = $this->teks($r[19] ?? null);

                    $model = KodeAnggaran::firstOrNew([
                        'tahun_anggaran_id' => $ta->id,
                        'parent_id' => $parent?->id,
                        'level' => $level,
                        'kode' => $kode,
                    ]);
                    $model->exists ? $stat['diperbarui']++ : $stat['baru']++;
                    $model->fill([
                        'uraian' => $this->teks($r[3] ?? null) ?? $kode,
                        'satuan' => $satuan ?? $model->satuan,
                        'urutan' => ++$urutan,
                    ])->save();

                    if ($satuan) {
                        $satuanBaru[strtoupper($satuan)] = true;
                    }

                    $stack[$level] = $model;
                    foreach (array_slice($levels, $idx + 1) as $lebihDalam) {
                        unset($stack[$lebihDalam]);
                    }

                    continue;
                }

                // Baris detil: penanda berisi kode unit.
                $unit = $unitByKode[$this->normalKode($penanda)] ?? null;
                if ($unit && isset($stack['sub_komponen'])) {
                    $sid = $stack['sub_komponen']->id;
                    $unitHitung[$sid][$unit->id] = ($unitHitung[$sid][$unit->id] ?? 0) + 1;
                }
                if ($unit && isset($stack['komponen'])) {
                    $kid = $stack['komponen']->id;
                    $op = ! empty($r[22]) || ! empty($r[23]) || ! empty($r[24]);
                    $sifatHitung[$kid][$op ? 'op' : 'non'] = ($sifatHitung[$kid][$op ? 'op' : 'non'] ?? 0) + 1;
                }
            }

            // Unit pemilik sub komponen = unit yang paling banyak mengisi detilnya.
            KodeAnggaran::where('tahun_anggaran_id', $ta->id)->where('level', 'sub_komponen')->get()
                ->each(function (KodeAnggaran $s) use ($unitHitung, &$stat) {
                    $stat['sub_komponen']++;
                    if (! empty($unitHitung[$s->id])) {
                        arsort($unitHitung[$s->id]);
                        $s->update(['unit_id' => array_key_first($unitHitung[$s->id])]);
                    } elseif (! $s->unit_id) {
                        $stat['tanpa_unit']++;
                    }
                });

            foreach ($sifatHitung as $kid => $n) {
                KodeAnggaran::whereKey($kid)->update([
                    'sifat' => ($n['op'] ?? 0) > ($n['non'] ?? 0) ? 'operasional' : 'non_operasional',
                ]);
            }

            foreach (array_keys($satuanBaru) as $kode) {
                Satuan::firstOrCreate(['kode' => $kode], ['nama' => ucfirst(strtolower($kode))]);
            }
        });

        return $stat;
    }

    private function teks($v): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', str_replace("\u{a0}", ' ', (string) $v)));

        return ($v === '' || str_starts_with($v, '=')) ? null : $v;
    }

    private function normalKode(string $kode): string
    {
        return strtoupper(str_replace(' ', '', $kode));
    }
}
