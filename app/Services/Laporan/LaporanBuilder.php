<?php

namespace App\Services\Laporan;

use App\Models\KodeAnggaran;
use App\Models\PaguVersi;
use App\Models\User;
use Illuminate\Support\Collection;

/** Menyusun laporan (daftar Tabel) dari item yang sudah disaring. */
class LaporanBuilder
{
    public const JENIS = [
        'longlist' => 'Longlist RKA-K/L',
        'per_akun' => 'Data per akun',
        'per_kegiatan' => 'Data per kegiatan dan komponen',
        'per_unit' => 'Data per bidang/bagian dan unit',
        'semua' => 'Semua data (satu baris per item)',
        'perbandingan' => 'Perbandingan tahap pagu',
        'semua_tahap' => 'Longlist semua tahap (per versi)',
        'ringkasan' => 'Ringkasan jenis belanja',
        'rab_unit' => 'RAB per unit (kop dan tanda tangan)',
    ];

    private const LEVEL_GAYA = ['program' => 'judul0', 'kegiatan' => 'judul1', 'kro' => 'judul2', 'ro' => 'judul3', 'komponen' => 'judul4', 'sub_komponen' => 'judul5'];

    /** Kedalaman rincian laporan pohon, seperti "Pilih Level" di SAKTI. */
    public const LEVEL = [
        'program' => 'Program', 'kegiatan' => 'Kegiatan', 'kro' => 'KRO (Output)', 'ro' => 'RO (Sub Output)',
        'komponen' => 'Komponen', 'sub_komponen' => 'Sub Komponen', 'akun' => 'Akun', 'item' => 'Detil (sampai item)',
    ];

    private string $level = 'item';

    public function __construct(private LaporanData $d) {}

    private function tampil(string $level): bool
    {
        $urut = array_keys(self::LEVEL);

        return array_search($level, $urut, true) <= array_search($this->level, $urut, true);
    }

    /** @return Tabel[] */
    public function susun(string $jenis, string $sumber, array $f, ?array $unitTerlihat): array
    {
        $this->level = isset(self::LEVEL[$f['level'] ?? '']) ? $f['level'] : 'item';
        $ket = $this->d->keterangan($sumber, $f);
        if ($this->level !== 'item') {
            $ket[] = 'Level: '.self::LEVEL[$this->level];
        }
        $label = self::JENIS[$jenis] ?? abort(422);

        return match ($jenis) {
            'perbandingan' => [$this->perbandingan($f, $unitTerlihat)],
            'semua_tahap' => $this->semuaTahap($f, $unitTerlihat),
            default => (function () use ($jenis, $sumber, $f, $unitTerlihat, $ket, $label) {
                $items = $this->d->items($sumber, $f, $unitTerlihat);

                return match ($jenis) {
                    'longlist' => [$this->longlist($items, $label, $ket)],
                    'per_akun' => [$this->perAkun($items, $label, $ket)],
                    'per_kegiatan' => [$this->perKegiatan($items, $label, $ket)],
                    'per_unit' => [$this->perUnit($items, $label, $ket)],
                    'semua' => [$this->semua($items, $label, $ket)],
                    'ringkasan' => [$this->ringkasan($items, $label, $ket)],
                    'rab_unit' => $this->rabUnit($items, $ket),
                };
            })(),
        };
    }

    // ------------------------------------------------------------------

    public function longlist(Collection $items, string $judul, array $ket, string $nama = 'Longlist'): Tabel
    {
        $t = new Tabel($nama, $judul, $ket);
        $t->kolom('Kode', 'kode', 14)->kolom('Uraian', 'teks', 58)->kolom('Vol', 'desimal', 8)->kolom('Sat', 'teks', 8)
            ->kolom('Harga Satuan', 'angka', 14)->kolom('Jumlah', 'angka', 16)->kolom('Unit', 'teks', 8)->kolom('Jenis', 'teks', 9)->kolom('SD', 'teks', 6);

        $this->pohon($items, $t, function (Collection $akunItems, Tabel $t) {
            foreach ($akunItems as $i) {
                $t->baris(['', '- '.($i['kelompok'] ? $i['kelompok'].' / ' : '').$i['uraian'], $i['volume'], $i['satuan'], $i['harga_satuan'], $i['jumlah'],
                    $this->d->unit[$i['unit_id']]->kode ?? '', $this->d->jenis[$i['jenis_belanja_id']]->nama ?? '', $this->d->sd[$i['sumber_dana_id']] ?? ''], 'item');
            }
        }, fn ($kode, $uraian, $jumlah, $gaya, $extra) => [$kode, $uraian, $extra['vol'] ?? null, $extra['sat'] ?? null, null, $jumlah, $extra['unit'] ?? null, null, null]);

        $t->baris(['', 'JUMLAH', null, null, null, $items->sum('jumlah'), null, null, null], 'total');

        return $t;
    }

    /**
     * Tulis pohon kode > akun > item. $barisSimpul membentuk sel untuk baris simpul/akun.
     */
    private function pohon(Collection $items, Tabel $t, callable $tulisItem, callable $barisSimpul): void
    {
        $bySub = $items->groupBy('sub_komponen_id')->sortBy(fn ($g, $id) => $this->d->kode[$id]->urutan ?? 0);
        $total = [];
        $isi = [];
        foreach ($bySub as $subId => $g) {
            foreach ($this->d->leluhurId($subId) as $nid) {
                $total[$nid] = ($total[$nid] ?? 0) + $g->sum('jumlah');
                $isi[$nid] = ($isi[$nid] ?? collect())->concat($g);
            }
        }
        $sudah = [];
        foreach ($bySub as $subId => $g) {
            foreach ($this->d->jalur($subId) as $n) {
                if (isset($sudah[$n->id]) || ! $this->tampil($n->level)) {
                    continue;
                }
                $sudah[$n->id] = true;
                $extra = $n->level === 'sub_komponen' ? ['unit' => $this->d->unit[$n->unit_id]->kode ?? null] : [];
                $t->baris($barisSimpul($n->kode, $n->uraian, $total[$n->id], self::LEVEL_GAYA[$n->level], $extra, $isi[$n->id]), self::LEVEL_GAYA[$n->level]);
            }
            if (! $this->tampil('akun')) {
                continue;
            }
            foreach ($g->groupBy('akun_id') as $akunId => $ai) {
                $a = $this->d->akun[$akunId];
                $t->baris($barisSimpul($a->kode, $a->uraian, $ai->sum('jumlah'), 'akun', [], $ai), 'akun');
                if ($this->level === 'item') {
                    $tulisItem($ai, $t);
                }
            }
        }
    }

    public function perAkun(Collection $items, string $judul, array $ket): Tabel
    {
        $t = new Tabel('Per Akun', $judul, $ket, 'portrait');
        $t->kolom('Akun', 'kode', 10)->kolom('Uraian', 'teks', 50)->kolom('Jenis Belanja', 'teks', 14)->kolom('Item', 'desimal', 7)->kolom('Jumlah', 'angka', 18);
        foreach ($items->groupBy('jenis_belanja_id')->sortBy(fn ($g, $id) => $this->d->jenis[$id]->urutan ?? 99) as $jid => $gj) {
            $t->baris(['', $this->d->jenis[$jid]->nama ?? 'Lainnya', '', $gj->count(), $gj->sum('jumlah')], 'judul3');
            foreach ($gj->groupBy('akun_id')->sortBy(fn ($g, $id) => $this->d->akun[$id]->kode) as $aid => $ga) {
                $a = $this->d->akun[$aid];
                $t->baris([$a->kode, $a->uraian, $this->d->jenis[$jid]->nama ?? '', $ga->count(), $ga->sum('jumlah')], 'item');
            }
        }
        $t->baris(['', 'JUMLAH', '', $items->count(), $items->sum('jumlah')], 'total');

        return $t;
    }

    public function perKegiatan(Collection $items, string $judul, array $ket): Tabel
    {
        $t = new Tabel('Per Kegiatan', $judul, $ket, 'portrait');
        $t->kolom('Kode', 'kode', 16)->kolom('Uraian', 'teks', 60)->kolom('Sifat', 'teks', 14)->kolom('Jumlah', 'angka', 18);
        $simpulTotal = [];
        foreach ($items as $i) {
            foreach ($this->d->jalur($i['sub_komponen_id']) as $n) {
                if (in_array($n->level, ['program', 'kegiatan', 'kro', 'ro', 'komponen'], true)) {
                    $simpulTotal[$n->id] = ($simpulTotal[$n->id] ?? 0) + $i['jumlah'];
                }
            }
        }
        foreach ($this->d->kode->only(array_keys($simpulTotal))->sortBy('urutan') as $n) {
            $t->baris([$n->kode, $n->uraian, $n->sifat === 'operasional' ? 'Operasional' : ($n->sifat ? 'Non operasional' : ''), $simpulTotal[$n->id]], $n->level === 'komponen' ? 'item' : self::LEVEL_GAYA[$n->level]);
        }
        $t->baris(['', 'JUMLAH', '', $items->sum('jumlah')], 'total');

        return $t;
    }

    public function perUnit(Collection $items, string $judul, array $ket): Tabel
    {
        $t = new Tabel('Per Unit', $judul, $ket);
        $jenis = $this->d->jenis->values();
        $t->kolom('Unit', 'kode', 10)->kolom('Nama', 'teks', 46);
        foreach ($jenis as $j) {
            $t->kolom($j->nama, 'angka', 16);
        }
        $t->kolom('Jumlah', 'angka', 18);
        $baris = fn ($kode, $nama, Collection $g, $gaya) => $t->baris(array_merge([$kode, $nama], $jenis->map(fn ($j) => $g->where('jenis_belanja_id', $j->id)->sum('jumlah'))->all(), [$g->sum('jumlah')]), $gaya);

        foreach ($items->groupBy(fn ($i) => $this->d->unit[$i['unit_id']]->parent_id ?? 0)->sortKeys() as $pid => $gb) {
            $baris('', $this->d->unit[$pid]->nama ?? 'Tanpa induk', $gb, 'judul3');
            foreach ($gb->groupBy('unit_id')->sortBy(fn ($g, $uid) => $this->d->unit[$uid]->kode) as $uid => $gu) {
                $baris($this->d->unit[$uid]->kode, $this->d->unit[$uid]->nama, $gu, 'item');
            }
        }
        $baris('', 'JUMLAH', $items, 'total');

        return $t;
    }

    public function semua(Collection $items, string $judul, array $ket): Tabel
    {
        $t = new Tabel('Semua Data', $judul, $ket);
        $nf = $this->jumlahFaktor($items);
        $t->kolom('Kode lengkap', 'kode', 22)->kolom('Sub komponen', 'teks', 30)->kolom('Unit', 'teks', 8)->kolom('Akun', 'kode', 9)->kolom('Uraian', 'teks', 40);
        $this->kolomFaktor($t, $nf);
        $t->kolom('Vol', 'desimal', 8)->kolom('Sat', 'teks', 7)->kolom('Harga Satuan', 'angka', 14)->kolom('Jumlah', 'angka', 16)
            ->kolom('Jenis', 'teks', 9)->kolom('SD', 'teks', 6)->kolom('KPPN', 'teks', 6)->kolom('U/P', 'teks', 5);
        foreach ($items->sortBy(fn ($i) => [$this->d->kode[$i['sub_komponen_id']]->urutan ?? 0, $this->d->akun[$i['akun_id']]->kode]) as $i) {
            $t->baris([
                $this->d->kodeLengkap($i['sub_komponen_id']), $this->d->kode[$i['sub_komponen_id']]->uraian ?? '', $this->d->unit[$i['unit_id']]->kode ?? '',
                $this->d->akun[$i['akun_id']]->kode, ($i['kelompok'] ? $i['kelompok'].' / ' : '').$i['uraian'], ...$this->selFaktor($i, $nf), $i['volume'], $i['satuan'],
                $i['harga_satuan'], $i['jumlah'], $this->d->jenis[$i['jenis_belanja_id']]->nama ?? '', $this->d->sd[$i['sumber_dana_id']] ?? '', $this->d->kppn[$i['kppn_id']] ?? '',
                ['utama' => 'U', 'pendukung' => 'P'][$i['peran'] ?? ''] ?? '',
            ], 'item');
        }
        $t->baris(['', 'JUMLAH', '', '', '', ...$this->selFaktor(null, $nf), null, '', null, $items->sum('jumlah'), '', '', '', ''], 'total');

        return $t;
    }

    public function ringkasan(Collection $items, string $judul, array $ket): Tabel
    {
        $t = new Tabel('Ringkasan', $judul, $ket, 'portrait');
        $jenis = $this->d->jenis->values();
        $t->kolom('Kelompok', 'teks', 36);
        foreach ($jenis as $j) {
            $t->kolom($j->nama, 'angka', 16);
        }
        $t->kolom('Jumlah', 'angka', 18);
        $baris = fn ($label, Collection $g, $gaya = 'item') => $t->baris(array_merge([$label], $jenis->map(fn ($j) => $g->where('jenis_belanja_id', $j->id)->sum('jumlah'))->all(), [$g->sum('jumlah')]), $gaya);

        $sifat = function ($i) {
            foreach ($this->d->jalur($i['sub_komponen_id']) as $n) {
                if ($n->level === 'komponen') {
                    return $n->sifat ?? '';
                }
            }

            return '';
        };
        $t->baris(array_merge(['Menurut sifat komponen'], array_fill(0, $jenis->count() + 1, null)), 'judul3');
        foreach (['operasional' => 'Operasional', 'non_operasional' => 'Non operasional', '' => 'Belum ditentukan'] as $k => $l) {
            $g = $items->filter(fn ($i) => $sifat($i) === $k);
            if ($g->isNotEmpty()) {
                $baris($l, $g);
            }
        }
        $t->baris(array_merge(['Menurut sumber dana'], array_fill(0, $jenis->count() + 1, null)), 'judul3');
        foreach ($items->groupBy('sumber_dana_id') as $sid => $g) {
            $baris($this->d->sd[$sid] ?? 'Tanpa sumber dana', $g);
        }
        $baris('JUMLAH', $items, 'total');

        return $t;
    }

    /** @return Tabel[] */
    public function rabUnit(Collection $items, array $ket): array
    {
        $out = [];
        foreach ($items->groupBy('unit_id')->sortBy(fn ($g, $uid) => $this->d->unit[$uid]->kode) as $uid => $gu) {
            $unit = $this->d->unit[$uid];
            $ttd = $this->penandatangan($unit);

            $rekap = new Tabel(mb_substr('Rekap '.$unit->kode, 0, 31), 'REKAP RAB '.mb_strtoupper($unit->label()), $ket, 'portrait');
            $rekap->kolom('Kode', 'kode', 22)->kolom('Komponen / Sub komponen', 'teks', 60)->kolom('Jumlah', 'angka', 18);
            foreach ($gu->groupBy(fn ($i) => $this->d->kode[$i['sub_komponen_id']]->parent_id)->sortBy(fn ($g, $kid) => $this->d->kode[$kid]->urutan ?? 0) as $kid => $gk) {
                $k = $this->d->kode[$kid];
                $rekap->baris([$k?->kode, $k?->uraian, $gk->sum('jumlah')], 'judul4');
                foreach ($gk->groupBy('sub_komponen_id')->sortBy(fn ($g, $sid) => $this->d->kode[$sid]->urutan) as $sid => $gs) {
                    $rekap->baris([$this->d->kodeLengkap($sid), $this->d->kode[$sid]->uraian, $gs->sum('jumlah')], 'item');
                }
            }
            $rekap->baris(['', 'JUMLAH', $gu->sum('jumlah')], 'total');
            $rekap->ttd = $ttd;
            $out[] = $rekap;

            foreach ($gu->groupBy('sub_komponen_id')->sortBy(fn ($g, $sid) => $this->d->kode[$sid]->urutan) as $sid => $gs) {
                $s = $this->d->kode[$sid];
                $t = new Tabel(mb_substr($unit->kode.' '.$s->kode, 0, 31), 'RINCIAN ANGGARAN BIAYA', array_merge(
                    collect($this->d->jalur($sid))->map(fn ($n) => KodeAnggaran::LEVELS[$n->level].' '.$n->kode.' '.$n->uraian)->all(),
                    ['Unit: '.$unit->label()]
                ));
                $nf = $this->jumlahFaktor($gs);
                $t->kolom('Akun', 'kode', 9)->kolom('Uraian', 'teks', 44);
                $this->kolomFaktor($t, $nf);
                $t->kolom('Vol', 'desimal', 8)->kolom('Sat', 'teks', 7)->kolom('Harga Satuan', 'angka', 14)->kolom('Jumlah', 'angka', 16)->kolom('SD', 'teks', 6);
                $kosong = $this->selFaktor(null, $nf);
                foreach ($gs->groupBy('akun_id') as $aid => $ga) {
                    $a = $this->d->akun[$aid];
                    $t->baris([$a->kode, $a->uraian, ...$kosong, null, '', null, $ga->sum('jumlah'), ''], 'akun');
                    foreach ($ga as $i) {
                        $t->baris(['', '- '.($i['kelompok'] ? $i['kelompok'].' / ' : '').$i['uraian'], ...$this->selFaktor($i, $nf), $i['volume'], $i['satuan'], $i['harga_satuan'], $i['jumlah'], $this->d->sd[$i['sumber_dana_id']] ?? ''], 'item');
                    }
                }
                $t->baris(['', 'JUMLAH', ...$kosong, null, '', null, $gs->sum('jumlah'), ''], 'total');
                $t->ttd = $ttd;
                $out[] = $t;
            }
        }

        return $out ?: [tap(new Tabel('RAB', 'RAB per unit', $ket), fn ($t) => $t->kolom('Keterangan')->baris(['Tidak ada data untuk filter ini.']))];
    }

    /** Banyak faktor terbanyak yang dipakai item (minimal 1), agar kolom tidak berlebih. */
    private function jumlahFaktor(Collection $items): int
    {
        return max(1, (int) $items->max(fn ($i) => count($i['f'] ?? [])));
    }

    /** Kolom Rincian: vol | sat | x | vol | sat ... seperti format RAB Excel. */
    private function kolomFaktor(Tabel $t, int $n): void
    {
        for ($k = 1; $k <= $n; $k++) {
            if ($k > 1) {
                $t->kolom('', 'teks', 2);
            }
            $t->kolom($k === 1 ? 'Rincian' : '', 'desimal', 6)->kolom('', 'teks', 7);
        }
    }

    private function selFaktor(?array $i, int $n): array
    {
        $out = [];
        $f = $i['f'] ?? [];
        for ($k = 0; $k < $n; $k++) {
            if ($k > 0) {
                $out[] = isset($f[$k]) ? 'x' : '';
            }
            $out[] = isset($f[$k]) ? $f[$k][0] : null;
            $out[] = $f[$k][1] ?? '';
        }

        return $out;
    }

    private function penandatangan($unit): array
    {
        $pic = User::where('unit_id', $unit->id)->where('role', User::ROLE_PIC)->where('is_active', true)->first();
        $atasanUnit = $unit->approvingUnit();
        $atasan = $atasanUnit ? User::where('unit_id', $atasanUnit->id)->where('role', User::ROLE_KABID)->where('is_active', true)->first() : null;

        return [
            ['jabatan' => 'PIC '.$unit->kode, 'nama' => $pic?->name, 'nip' => $pic?->nip, 'kata' => 'Disusun oleh,'],
            ['jabatan' => 'Kepala '.($atasanUnit?->nama ?? ''), 'nama' => $atasan?->name, 'nip' => $atasan?->nip, 'kata' => 'Menyetujui,'],
        ];
    }

    // ------------------------------------------------------------------

    public function perbandingan(array $f, ?array $unitTerlihat): Tabel
    {
        $versi = collect(PaguVersi::TAHAP)->keys()->mapWithKeys(fn ($t) => [$t => PaguVersi::terakhir($this->d->ta->id, $t)])->filter();
        $t = new Tabel('Perbandingan', 'PERBANDINGAN TAHAP PAGU', array_merge(
            $versi->map(fn ($v) => $v->tahap_label.': '.$v->label)->values()->all(),
            array_slice($this->d->keterangan('x', $f), 1)
        ));
        $t->kolom('Kode', 'kode', 14)->kolom('Uraian', 'teks', 52);
        foreach ($versi as $v) {
            $t->kolom(str_replace('Pagu ', '', $v->tahap_label), 'angka', 15);
        }
        $t->kolom('Selisih', 'angka', 14);

        if ($versi->isEmpty()) {
            $t->baris(['', 'Belum ada tahap pagu.', null]);

            return $t;
        }

        $data = $versi->map(fn ($v) => $this->d->saring($this->d->dariVersi($v->id), $f, $unitTerlihat)->keyBy('asal'));
        $dasar = $data->first();
        $nilai = fn (Collection $kumpulan) => $data->map(fn ($set) => $kumpulan->sum(fn ($i) => $set[$i['asal']]['jumlah'] ?? 0))->values()->all();
        $sel = function (array $v) {
            return [...$v, end($v) - reset($v)];
        };

        $this->pohon($dasar, $t, function (Collection $ai, Tabel $t) use ($sel, $nilai) {
            foreach ($ai as $i) {
                $t->baris(['', '- '.$i['uraian'], ...$sel($nilai(collect([$i])))], 'item');
            }
        }, fn ($kode, $uraian, $jumlah, $gaya, $extra, Collection $kumpulan) => [$kode, $uraian, ...$sel($nilai($kumpulan))]);
        $t->baris(['', 'JUMLAH', ...$sel($nilai($dasar))], 'total');

        return $t;
    }

    /** @return Tabel[] */
    public function semuaTahap(array $f, ?array $unitTerlihat): array
    {
        $out = [];
        foreach (PaguVersi::where('tahun_anggaran_id', $this->d->ta->id)->orderBy('id')->get() as $v) {
            $items = $this->d->saring($this->d->dariVersi($v->id), $f, $unitTerlihat);
            $out[] = $this->longlist($items, mb_strtoupper($v->tahap_label).' · '.$v->label, array_merge([$v->alasan ? 'Alasan: '.$v->alasan : 'Versi '.$v->nomor], array_slice($this->d->keterangan('x', $f), 1)),
                mb_substr(str_replace('Pagu ', '', $v->tahap_label).' '.$v->label, 0, 31));
        }

        return $out ?: [tap(new Tabel('Tahap', 'Longlist semua tahap', []), fn ($t) => $t->kolom('Keterangan')->baris(['Belum ada tahap pagu.']))];
    }
}
