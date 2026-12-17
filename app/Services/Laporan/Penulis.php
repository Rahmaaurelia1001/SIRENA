<?php

namespace App\Services\Laporan;

use App\Models\Pengaturan;
use Barryvdh\DomPDF\Facade\Pdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Menulis daftar Tabel ke Excel atau PDF dengan gaya yang sama. */
class Penulis
{
    /** Warna latar per gaya baris (hex tanpa #) dan tebal/tidak. */
    public const GAYA = [
        'judul0' => ['C9E7D9', true], 'judul1' => ['D7EEE3', true], 'judul2' => ['E2F3EA', true],
        'judul3' => ['EAF6EF', true], 'judul4' => ['F1F9F4', true], 'judul5' => ['FAFDF2', true],
        'akun' => ['FFFFFF', true], 'kelompok' => ['FFFFFF', true], 'item' => [null, false],
        'sub' => ['F1F5F9', true], 'total' => ['0F3F36', true],
    ];

    /** @param Tabel[] $tabel */
    public function excel(array $tabel, string $nama)
    {
        $ss = new Spreadsheet;
        $kop = Pengaturan::semua();
        foreach ($tabel as $idx => $t) {
            $ws = $idx === 0 ? $ss->getActiveSheet() : $ss->createSheet();
            $ws->setTitle($this->namaSheet($t->nama, $ss, $idx));
            $n = count($t->kolom);
            $akhir = Coordinate::stringFromColumnIndex($n);

            $r = 1;
            $ws->setCellValue("A{$r}", trim(($kop['nama_satker'] ?? '').($kop['kode_satker'] ? ' ('.$kop['kode_satker'].')' : '')));
            $ws->getStyle("A{$r}")->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('64748B');
            $r++;
            $ws->setCellValue("A{$r}", $t->judul);
            $ws->getStyle("A{$r}")->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('0F3F36');
            $r++;
            foreach ($t->keterangan as $k) {
                $ws->setCellValue("A{$r}", $k);
                $ws->getStyle("A{$r}")->getFont()->setSize(9)->getColor()->setRGB('475569');
                $r++;
            }
            $r++;

            foreach ($t->kolom as $i => $k) {
                $c = Coordinate::stringFromColumnIndex($i + 1);
                $ws->setCellValue($c.$r, $k['label']);
                $ws->getColumnDimension($c)->setWidth($k['lebar']);
            }
            // Label kosong menyatu dengan kolom sebelumnya (mis. Rincian per faktor).
            $mulai = null;
            foreach ($t->kolom as $i => $k) {
                if ($k['label'] !== '' && $mulai !== null && $i - 1 > $mulai) {
                    $ws->mergeCells(Coordinate::stringFromColumnIndex($mulai + 1).$r.':'.Coordinate::stringFromColumnIndex($i).$r);
                }
                if ($k['label'] !== '') {
                    $mulai = $i;
                }
            }
            if ($mulai !== null && $n - 1 > $mulai) {
                $ws->mergeCells(Coordinate::stringFromColumnIndex($mulai + 1).$r.':'.$akhir.$r);
            }
            $head = "A{$r}:{$akhir}{$r}";
            $ws->getStyle($head)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0F3F36');
            $ws->getStyle($head)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $ws->getStyle($head)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setWrapText(true);
            $awal = ++$r;
            $ws->freezePane('A'.$awal);

            foreach ($t->baris as $b) {
                foreach ($b['sel'] as $i => $v) {
                    if ($v === null || $v === '') {
                        continue;
                    }
                    $tipe = $t->kolom[$i]['tipe'] ?? 'teks';
                    $c = Coordinate::stringFromColumnIndex($i + 1).$r;
                    in_array($tipe, ['angka', 'desimal'], true) && is_numeric($v)
                        ? $ws->setCellValueExplicit($c, $v, DataType::TYPE_NUMERIC)
                        : $ws->setCellValueExplicit($c, (string) $v, DataType::TYPE_STRING);
                }
                [$warna, $tebal] = self::GAYA[$b['gaya']] ?? [null, false];
                $rng = "A{$r}:{$akhir}{$r}";
                if ($warna) {
                    $ws->getStyle($rng)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna);
                }
                if ($tebal) {
                    $ws->getStyle($rng)->getFont()->setBold(true);
                }
                if ($b['gaya'] === 'total') {
                    $ws->getStyle($rng)->getFont()->getColor()->setRGB('FFFFFF');
                }
                $r++;
            }
            if ($r > $awal) {
                $ws->getStyle('A'.($awal - 1).":{$akhir}".($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');
                foreach ($t->kolom as $i => $k) {
                    $c = Coordinate::stringFromColumnIndex($i + 1);
                    if ($k['tipe'] === 'angka') {
                        $ws->getStyle("{$c}{$awal}:{$c}".($r - 1))->getNumberFormat()->setFormatCode('#,##0;[Red]-#,##0');
                    } elseif ($k['tipe'] === 'desimal') {
                        $ws->getStyle("{$c}{$awal}:{$c}".($r - 1))->getNumberFormat()->setFormatCode('#,##0.##');
                    }
                }
            }
            $r++;
            $ws->setCellValue("A{$r}", 'Diunduh dari SIRENA, '.now()->translatedFormat('d F Y H:i'));
            $ws->getStyle("A{$r}")->getFont()->setSize(8)->setItalic(true)->getColor()->setRGB('94A3B8');
            $ws->getPageSetup()->setOrientation($t->orientasi)->setFitToWidth(1)->setFitToHeight(0);
        }
        $ss->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($ss))->save('php://output'), $this->namaFile($nama).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @param Tabel[] $tabel */
    public function pdf(array $tabel, string $nama)
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);
        $kop = Pengaturan::semua();
        $orientasi = collect($tabel)->contains(fn ($t) => $t->orientasi === 'landscape') ? 'landscape' : 'portrait';

        return Pdf::loadView('pdf.laporan', ['tabel' => $tabel, 'kop' => $kop, 'gaya' => self::GAYA])
            ->setPaper('a4', $orientasi)
            ->setOption('isFontSubsettingEnabled', true)
            ->download($this->namaFile($nama).'.pdf');
    }

    private function namaSheet(string $nama, Spreadsheet $ss, int $idx): string
    {
        $nama = mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', $nama), 0, 28);
        $hasil = $nama;
        for ($i = 2; $ss->sheetNameExists($hasil) && $idx > 0; $i++) {
            $hasil = $nama.' '.$i;
        }

        return $hasil;
    }

    private function namaFile(string $nama): string
    {
        return trim(preg_replace('/[^A-Za-z0-9 _.-]+/', ' ', $nama));
    }
}
