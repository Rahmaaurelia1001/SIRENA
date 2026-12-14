<?php

namespace App\Services;

use App\Models\KodeAnggaran;
use App\Models\Kppn;
use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\SumberDana;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pembuat file Excel untuk RAB, pagu, dan rekap. */
class Ekspor
{
    private const HIJAU = '0F3F36';
    private const ANGKA = '#,##0';
    private const DESIMAL = '#,##0.##';

    // ---------------------------------------------------------------- RAB

    public function rab(Rab $rab): Spreadsheet
    {
        $rab->loadMissing(['subKomponen', 'unit', 'tahunAnggaran']);
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet()->setTitle('RAB');

        $r = $this->judul($ws, 'RINCIAN ANGGARAN BIAYA (RAB)', "TA {$rab->tahunAnggaran->tahun} · {$rab->unit->label()} · Status: {$rab->status_label}", 'O');
        foreach ($rab->subKomponen->jalur() as $k) {
            $ws->setCellValue("A{$r}", KodeAnggaran::LEVELS[$k->level])->setCellValue("C{$r}", $k->kode)->setCellValue("D{$r}", $k->uraian);
            $ws->getStyle("A{$r}")->getFont()->setBold(true);
            $r++;
        }
        $ws->setCellValue("A{$r}", 'Volume keluaran')->setCellValue("C{$r}", $rab->volume)->setCellValue("D{$r}", $rab->satuan);
        $ws->getStyle("A{$r}")->getFont()->setBold(true);
        $r += 2;

        $head = ['No', 'Kode', 'Uraian', 'Vol 1', 'Sat 1', 'Vol 2', 'Sat 2', 'Vol 3', 'Sat 3', 'Vol 4', 'Sat 4', 'VOL', 'SAT', 'Harga Satuan', 'Jumlah', 'SD'];
        $ws->fromArray($head, null, "A{$r}");
        $this->kepala($ws, "A{$r}:P{$r}");
        $awal = ++$r;

        $sd = SumberDana::pluck('kode', 'id');
        $rows = $rab->rincians()->with('akun')->get();
        $anak = $rows->groupBy(fn ($x) => $x->parent_id ?? 0);
        $no = 0;
        $tulis = function ($pid, $depth) use (&$tulis, $anak, $ws, &$r, &$no, $sd) {
            foreach ($anak[$pid] ?? [] as $x) {
                $indent = str_repeat('   ', $depth);
                if ($x->jenis === 'akun') {
                    $ws->setCellValue("B{$r}", $x->akun?->kode)->setCellValue("C{$r}", $x->akun?->uraian);
                    $this->isi($ws, "A{$r}:P{$r}", 'E6F4EE', true);
                } elseif ($x->jenis === 'kelompok') {
                    $ws->setCellValue("C{$r}", $indent.$x->uraian);
                    $ws->getStyle("A{$r}:P{$r}")->getFont()->setBold(true);
                } else {
                    $ws->setCellValue("A{$r}", ++$no)->setCellValue("C{$r}", $indent.'- '.$x->uraian);
                    foreach ([1, 2, 3, 4] as $i) {
                        $col = chr(ord('D') + ($i - 1) * 2);
                        $ws->setCellValue($col.$r, $x->{"f{$i}_vol"});
                        $ws->setCellValue(chr(ord($col) + 1).$r, $x->{"f{$i}_sat"});
                    }
                    $ws->setCellValue("L{$r}", $x->volume)->setCellValue("M{$r}", $x->satuan)
                        ->setCellValue("N{$r}", $x->harga_satuan)->setCellValue("P{$r}", $sd[$x->sumber_dana_id] ?? null);
                }
                $ws->setCellValue("O{$r}", $x->jumlah);
                $r++;
                $tulis($x->id, $depth + 1);
            }
        };
        $tulis(0, 0);

        $ws->setCellValue("C{$r}", 'JUMLAH')->setCellValue("O{$r}", $rab->total);
        $this->isi($ws, "A{$r}:P{$r}", self::HIJAU, true, 'FFFFFF');
        $this->garis($ws, "A".($awal - 1).":P{$r}");
        $ws->getStyle("D{$awal}:D{$r}")->getNumberFormat()->setFormatCode(self::DESIMAL);
        foreach (['D', 'F', 'H', 'J', 'L'] as $c) {
            $ws->getStyle("{$c}{$awal}:{$c}{$r}")->getNumberFormat()->setFormatCode(self::DESIMAL);
        }
        $ws->getStyle("N{$awal}:O{$r}")->getNumberFormat()->setFormatCode(self::ANGKA);
        $this->lebar($ws, ['A' => 5, 'B' => 9, 'C' => 48, 'D' => 7, 'E' => 7, 'F' => 7, 'G' => 7, 'H' => 7, 'I' => 7, 'J' => 7, 'K' => 7, 'L' => 9, 'M' => 7, 'N' => 14, 'O' => 16, 'P' => 6]);
        $ws->freezePane('A'.$awal);

        return $ss;
    }

    // ---------------------------------------------------------------- Pagu

    public function pagu(PaguVersi $versi, ?array $unitIds = null): Spreadsheet
    {
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet()->setTitle(mb_substr($versi->tahap_label, 0, 31));
        $versi->loadMissing('sumber');
        $pemb = $versi->sumber;
        $sub = $pemb ? ' · dibandingkan dengan '.$pemb->tahap_label.' '.$pemb->label : '';
        $r = $this->judul($ws, mb_strtoupper($versi->tahap_label).' · '.$versi->label, 'TA '.$versi->tahunAnggaran()->value('tahun').$sub.($versi->alasan ? ' · Alasan: '.$versi->alasan : ''), 'K');

        $ws->fromArray(['Kode', 'Uraian', 'Vol', 'Sat', 'Harga Satuan', 'Jumlah', $pemb ? $pemb->label : 'Sebelumnya', 'Selisih', 'Unit', 'SD', 'KPPN'], null, "A{$r}");
        $this->kepala($ws, "A{$r}:K{$r}");
        $awal = ++$r;

        $items = PaguItem::where('pagu_versi_id', $versi->id)->when($unitIds !== null, fn ($q) => $q->whereIn('unit_id', $unitIds))
            ->with(['akun:id,kode,uraian'])->orderBy('urutan')->get();
        $lama = $pemb ? PaguItem::where('pagu_versi_id', $pemb->id)->pluck('jumlah', 'asal_rincian_id') : collect();
        $unit = \App\Models\Unit::pluck('kode', 'id');
        $sd = SumberDana::pluck('kode', 'id');
        $kppn = Kppn::pluck('kode', 'id');

        // Pohon kode: kumpulkan semua leluhur sub komponen.
        $kode = KodeAnggaran::where('tahun_anggaran_id', $versi->tahun_anggaran_id)->get()->keyBy('id');
        $jalur = fn ($id) => collect((function () use ($id, $kode) {
            $c = [];
            for ($n = $kode[$id] ?? null; $n; $n = $kode[$n->parent_id] ?? null) {
                array_unshift($c, $n);
            }

            return $c;
        })());

        $bySub = $items->groupBy('sub_komponen_id')->sortBy(fn ($g, $id) => $kode[$id]->urutan ?? 0);
        $totalNode = [];
        $lamaNode = [];
        foreach ($bySub as $subId => $g) {
            foreach ($jalur($subId) as $n) {
                $totalNode[$n->id] = ($totalNode[$n->id] ?? 0) + $g->sum('jumlah');
                $lamaNode[$n->id] = ($lamaNode[$n->id] ?? 0) + $g->sum(fn ($i) => $lama[$i->asal_rincian_id] ?? 0);
            }
        }

        $warna = ['program' => 'C9E7D9', 'kegiatan' => 'D7EEE3', 'kro' => 'E2F3EA', 'ro' => 'EAF6EF', 'komponen' => 'F1F9F4', 'sub_komponen' => 'FAFDF2'];
        $sudah = [];
        foreach ($bySub as $subId => $g) {
            foreach ($jalur($subId) as $n) {
                if (isset($sudah[$n->id])) {
                    continue;
                }
                $sudah[$n->id] = true;
                $ws->setCellValueExplicit("A{$r}", $n->kode, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING)
                    ->setCellValue("B{$r}", $n->uraian)->setCellValue("D{$r}", $n->satuan)
                    ->setCellValue("F{$r}", $totalNode[$n->id])->setCellValue("G{$r}", $pemb ? $lamaNode[$n->id] : null)
                    ->setCellValue("H{$r}", $pemb ? $totalNode[$n->id] - $lamaNode[$n->id] : null)
                    ->setCellValue("I{$r}", $n->level === 'sub_komponen' ? ($unit[$n->unit_id] ?? null) : null);
                $this->isi($ws, "A{$r}:K{$r}", $warna[$n->level], true);
                $r++;
            }
            foreach ($g->groupBy('akun_id') as $akunItems) {
                $a = $akunItems->first()->akun;
                $j = $akunItems->sum('jumlah');
                $l = $akunItems->sum(fn ($i) => $lama[$i->asal_rincian_id] ?? 0);
                $ws->setCellValueExplicit("A{$r}", $a?->kode, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING)->setCellValue("B{$r}", $a?->uraian)
                    ->setCellValue("F{$r}", $j)->setCellValue("G{$r}", $pemb ? $l : null)->setCellValue("H{$r}", $pemb ? $j - $l : null);
                $ws->getStyle("A{$r}:K{$r}")->getFont()->setBold(true);
                $r++;
                foreach ($akunItems as $i) {
                    $l = $lama[$i->asal_rincian_id] ?? null;
                    $ws->setCellValue("B{$r}", '   - '.($i->kelompok ? $i->kelompok.' / ' : '').$i->uraian.($i->catatan ? " ({$i->catatan})" : ''))
                        ->setCellValue("C{$r}", $i->volume)->setCellValue("D{$r}", $i->satuan)->setCellValue("E{$r}", $i->harga_satuan)
                        ->setCellValue("F{$r}", $i->jumlah)->setCellValue("G{$r}", $l)->setCellValue("H{$r}", $l !== null ? $i->jumlah - $l : null)
                        ->setCellValue("I{$r}", $unit[$i->unit_id] ?? null)->setCellValue("J{$r}", $sd[$i->sumber_dana_id] ?? null)->setCellValue("K{$r}", $kppn[$i->kppn_id] ?? null);
                    $r++;
                }
            }
        }
        $total = $items->sum('jumlah');
        $totalLama = $items->sum(fn ($i) => $lama[$i->asal_rincian_id] ?? 0);
        $ws->setCellValue("B{$r}", 'JUMLAH')->setCellValue("F{$r}", $total)->setCellValue("G{$r}", $pemb ? $totalLama : null)->setCellValue("H{$r}", $pemb ? $total - $totalLama : null);
        $this->isi($ws, "A{$r}:K{$r}", self::HIJAU, true, 'FFFFFF');
        if ($versi->pagu_batas && $unitIds === null) {
            $r++;
            $ws->setCellValue("B{$r}", 'Pagu batas')->setCellValue("F{$r}", $versi->pagu_batas)->setCellValue("H{$r}", $versi->pagu_batas - $total);
            $ws->getStyle("A{$r}:K{$r}")->getFont()->setBold(true);
        }

        $this->garis($ws, 'A'.($awal - 1).":K{$r}");
        $ws->getStyle("C{$awal}:C{$r}")->getNumberFormat()->setFormatCode(self::DESIMAL);
        $ws->getStyle("E{$awal}:H{$r}")->getNumberFormat()->setFormatCode(self::ANGKA.';[Red]-'.self::ANGKA);
        $this->lebar($ws, ['A' => 14, 'B' => 60, 'C' => 9, 'D' => 10, 'E' => 14, 'F' => 16, 'G' => 16, 'H' => 14, 'I' => 9, 'J' => 6, 'K' => 7]);
        $ws->freezePane('C'.$awal);

        return $ss;
    }

    // ---------------------------------------------------------------- Rekap

    /** @param array{perUnit:Collection|array, perKomponen:Collection|array, perAkun:Collection|array, perJenis:Collection|array} $data */
    public function rekap(array $data, int $tahun, string $keteranganStatus): Spreadsheet
    {
        $ss = new Spreadsheet;
        $lembar = [
            'Per Unit' => [['Unit', 'Nama', 'Jumlah RAB', 'Jumlah'], fn ($u) => [$u['kode'], $u['nama'], $u['jumlah_rab'], $u['total']], $data['perUnit']],
            'Per Komponen' => [['RO', 'Komponen', 'Uraian', 'Sifat', 'Jumlah'], fn ($k) => [$k['ro'], $k['kode'], $k['uraian'], $k['sifat'], (int) $k['total']], $data['perKomponen']],
            'Per Akun' => [['Akun', 'Uraian', 'Jenis Belanja', 'Jumlah'], fn ($a) => [$a['kode'], $a['uraian'], $a['jenis'], (int) $a['total']], $data['perAkun']],
            'Per Jenis Belanja' => [['Jenis Belanja', 'Jumlah'], fn ($j) => [$j['nama'], (int) $j['total']], $data['perJenis']],
        ];
        $first = true;
        foreach ($lembar as $nama => [$head, $map, $rows]) {
            $ws = $first ? $ss->getActiveSheet()->setTitle($nama) : $ss->createSheet()->setTitle($nama);
            $first = false;
            $kolAkhir = chr(ord('A') + count($head) - 1);
            $r = $this->judul($ws, 'REKAP USULAN · '.mb_strtoupper($nama), "TA {$tahun} · {$keteranganStatus}", $kolAkhir);
            $ws->fromArray($head, null, "A{$r}");
            $this->kepala($ws, "A{$r}:{$kolAkhir}{$r}");
            $awal = ++$r;
            foreach ($rows as $row) {
                $vals = $map(is_array($row) ? $row : (array) $row->toArray());
                foreach ($vals as $i => $v) {
                    $ws->setCellValueExplicit(chr(ord('A') + $i).$r, $v, is_int($v) ? \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC : \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
                $r++;
            }
            $ws->setCellValue("A{$r}", 'JUMLAH')->setCellValue("{$kolAkhir}{$r}", "=SUM({$kolAkhir}{$awal}:{$kolAkhir}".($r - 1).')');
            $this->isi($ws, "A{$r}:{$kolAkhir}{$r}", self::HIJAU, true, 'FFFFFF');
            $this->garis($ws, 'A'.($awal - 1).":{$kolAkhir}{$r}");
            $ws->getStyle("{$kolAkhir}{$awal}:{$kolAkhir}{$r}")->getNumberFormat()->setFormatCode(self::ANGKA);
            foreach (range('A', $kolAkhir) as $c) {
                $ws->getColumnDimension($c)->setAutoSize(true);
            }
        }
        $ss->setActiveSheetIndex(0);

        return $ss;
    }

    // ---------------------------------------------------------------- Bantuan

    public function unduh(Spreadsheet $ss, string $nama): StreamedResponse
    {
        $nama = preg_replace('/[^A-Za-z0-9 _.-]+/', '', $nama).'.xlsx';

        return response()->streamDownload(fn () => (new Xlsx($ss))->save('php://output'), $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function judul(Worksheet $ws, string $judul, string $sub, string $kolAkhir): int
    {
        $ws->setCellValue('A1', $judul)->setCellValue('A2', $sub)->setCellValue('A3', 'Diunduh dari SIRENA, '.now()->translatedFormat('d F Y H:i'));
        $ws->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::HIJAU);
        $ws->getStyle('A2:A3')->getFont()->setSize(9)->getColor()->setRGB('64748B');

        return 5;
    }

    private function kepala(Worksheet $ws, string $range): void
    {
        $this->isi($ws, $range, self::HIJAU, true, 'FFFFFF');
        $ws->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    }

    private function isi(Worksheet $ws, string $range, string $warna, bool $tebal = false, ?string $huruf = null): void
    {
        $s = $ws->getStyle($range);
        $s->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna);
        $s->getFont()->setBold($tebal);
        if ($huruf) {
            $s->getFont()->getColor()->setRGB($huruf);
        }
    }

    private function garis(Worksheet $ws, string $range): void
    {
        $ws->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
    }

    private function lebar(Worksheet $ws, array $lebar): void
    {
        foreach ($lebar as $c => $w) {
            $ws->getColumnDimension($c)->setWidth($w);
        }
    }
}
