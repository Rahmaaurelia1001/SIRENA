<?php

namespace App\Services\Laporan;

use App\Models\Akun;
use App\Models\JenisBelanja;
use App\Models\KodeAnggaran;
use App\Models\Kppn;
use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\RabRincian;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use Illuminate\Support\Collection;

/**
 * Mengambil item anggaran dari usulan RAB atau versi pagu, lalu menyaringnya.
 * Setiap item dinormalkan menjadi array yang sama apa pun sumbernya.
 */
class LaporanData
{
    public const STATUS_RAB = [
        'rab_diajukan' => ['label' => 'Usulan RAB (sudah diajukan)', 'status' => ['diajukan', 'disetujui', 'diterima']],
        'rab_disetujui' => ['label' => 'Usulan RAB (disetujui atasan)', 'status' => ['disetujui', 'diterima']],
        'rab_diterima' => ['label' => 'Usulan RAB (diterima Umper)', 'status' => ['diterima']],
        'rab_semua' => ['label' => 'Usulan RAB (termasuk draft)', 'status' => ['draft', 'diajukan', 'dikembalikan', 'disetujui', 'diterima']],
    ];

    public Collection $kode;
    public Collection $unit;
    public Collection $akun;
    public Collection $jenis;
    public Collection $sd;
    public Collection $kppn;

    public function __construct(public TahunAnggaran $ta)
    {
        $this->kode = KodeAnggaran::where('tahun_anggaran_id', $ta->id)->orderBy('urutan')->get()->keyBy('id');
        $this->unit = Unit::all()->keyBy('id');
        $this->akun = Akun::all()->keyBy('id');
        $this->jenis = JenisBelanja::orderBy('urutan')->get()->keyBy('id');
        $this->sd = SumberDana::pluck('kode', 'id');
        $this->kppn = Kppn::pluck('kode', 'id');
    }

    /** Pilihan sumber data untuk tahun anggaran ini. */
    public function sumberList(): array
    {
        $out = collect(self::STATUS_RAB)->map(fn ($s) => $s['label'])->all();
        foreach (PaguVersi::where('tahun_anggaran_id', $this->ta->id)->orderBy('id')->get() as $v) {
            $out['versi:'.$v->id] = $v->tahap_label.' · '.$v->label.($v->status === 'terbuka' ? ' (terbuka)' : '');
        }

        return $out;
    }

    public function labelSumber(string $sumber): string
    {
        return $this->sumberList()[$sumber] ?? $sumber;
    }

    public function items(string $sumber, array $f = [], ?array $unitTerlihat = null): Collection
    {
        $items = str_starts_with($sumber, 'versi:')
            ? $this->dariVersi((int) substr($sumber, 6))
            : $this->dariRab(self::STATUS_RAB[$sumber]['status'] ?? self::STATUS_RAB['rab_diajukan']['status']);

        return $this->saring($items, $f, $unitTerlihat);
    }

    public function dariVersi(int $versiId): Collection
    {
        abort_unless(PaguVersi::where('id', $versiId)->where('tahun_anggaran_id', $this->ta->id)->exists(), 404);

        return PaguItem::where('pagu_versi_id', $versiId)->orderBy('urutan')->get()->map(fn ($i) => $this->normal($i, $i->asal_rincian_id ?? 'p'.$i->id));
    }

    public function dariRab(array $status): Collection
    {
        $rabs = Rab::where('tahun_anggaran_id', $this->ta->id)->whereIn('status', $status)->get(['id', 'sub_komponen_id', 'unit_id'])->keyBy('id');
        $semua = RabRincian::whereIn('rab_id', $rabs->keys())->orderBy('urutan')->orderBy('id')->get();
        $byId = $semua->keyBy('id');

        return $semua->where('jenis', 'item')->map(function ($r) use ($byId, $rabs) {
            $kelompok = [];
            $akunId = null;
            for ($p = $byId[$r->parent_id] ?? null; $p; $p = $byId[$p->parent_id] ?? null) {
                if ($p->jenis === 'kelompok') {
                    array_unshift($kelompok, $p->uraian);
                }
                if ($p->jenis === 'akun') {
                    $akunId = $p->akun_id;
                }
            }
            $r->akun_id = $akunId;
            $r->kelompok = $kelompok ? implode(' / ', $kelompok) : null;
            $r->sub_komponen_id = $rabs[$r->rab_id]->sub_komponen_id;
            $r->unit_id = $rabs[$r->rab_id]->unit_id;

            return $this->normal($r, $r->id);
        })->filter(fn ($i) => $i['akun_id'])->values();
    }

    private function normal($i, $asal): array
    {
        $akun = $this->akun[$i->akun_id] ?? null;

        return [
            'asal' => $asal,
            'rab_id' => $i->rab_id,
            'sub_komponen_id' => $i->sub_komponen_id,
            'unit_id' => $i->unit_id,
            'akun_id' => $i->akun_id,
            'jenis_belanja_id' => $akun?->jenis_belanja_id,
            'kelompok' => $i->kelompok,
            'uraian' => $i->uraian,
            'faktor' => collect([1, 2, 3, 4])->filter(fn ($n) => $i->{"f{$n}_sat"})->map(fn ($n) => self::angka($i->{"f{$n}_vol"}).' '.$i->{"f{$n}_sat"})->implode(' x '),
            // Faktor terpisah [[vol, sat], ...] untuk kolom Rincian per faktor seperti format RAB Excel.
            'f' => collect([1, 2, 3, 4])->filter(fn ($n) => $i->{"f{$n}_sat"} || $i->{"f{$n}_vol"})
                ->map(fn ($n) => [(float) $i->{"f{$n}_vol"}, (string) $i->{"f{$n}_sat"}])->values()->all(),
            'volume' => (float) $i->volume,
            'satuan' => $i->satuan,
            'harga_satuan' => (int) $i->harga_satuan,
            'jumlah' => (int) $i->jumlah,
            'sumber_dana_id' => $i->sumber_dana_id,
            'kppn_id' => $i->kppn_id,
            'peran' => $i->peran,
            'catatan' => $i->catatan,
        ];
    }

    /** Filter: unit (array), bidang, kode (simpul mana pun di pohon), akun (array), jenis (array), sd (array). */
    public function saring(Collection $items, array $f, ?array $unitTerlihat): Collection
    {
        $units = $this->unitDipilih($f);
        if ($unitTerlihat !== null) {
            $units = $units === null ? $unitTerlihat : array_values(array_intersect($units, $unitTerlihat));
        }
        $kodeId = ! empty($f['kode']) ? (int) $f['kode'] : null;
        $akun = array_filter((array) ($f['akun'] ?? []));
        $jenis = array_filter((array) ($f['jenis'] ?? []));
        $sd = array_filter((array) ($f['sd'] ?? []));

        return $items->filter(function ($i) use ($units, $kodeId, $akun, $jenis, $sd) {
            return ($units === null || in_array($i['unit_id'], $units))
                && (! $kodeId || in_array($kodeId, $this->leluhurId($i['sub_komponen_id']), true))
                && (! $akun || in_array($i['akun_id'], $akun))
                && (! $jenis || in_array($i['jenis_belanja_id'], $jenis))
                && (! $sd || in_array($i['sumber_dana_id'], $sd));
        })->values();
    }

    /** null = semua unit. */
    public function unitDipilih(array $f): ?array
    {
        $ids = array_map('intval', array_filter((array) ($f['unit'] ?? [])));
        if (! empty($f['bidang'])) {
            $ids = array_merge($ids, Unit::where('parent_id', (int) $f['bidang'])->orWhere('approver_unit_id', (int) $f['bidang'])->pluck('id')->all());
        }

        return $ids ? array_values(array_unique($ids)) : null;
    }

    /** Rantai simpul kode dari Program sampai sub komponen. */
    public function jalur(int $subId): array
    {
        $c = [];
        for ($n = $this->kode[$subId] ?? null; $n; $n = $this->kode[$n->parent_id] ?? null) {
            array_unshift($c, $n);
        }

        return $c;
    }

    private array $cacheLeluhur = [];

    public function leluhurId(int $subId): array
    {
        return $this->cacheLeluhur[$subId] ??= array_map(fn ($n) => $n->id, $this->jalur($subId));
    }

    /** Kode lengkap ala SAKTI, mis. 4627.EBD.953.051.A */
    public function kodeLengkap(int $subId): string
    {
        $j = $this->jalur($subId);
        $bagian = [];
        foreach ($j as $n) {
            if ($n->level === 'program') {
                continue;
            }
            // Kode KRO/RO di longlist sudah memuat induknya (4627.EBD.953); pakai yang paling panjang.
            $bagian = str_contains($n->kode, '.') ? explode('.', $n->kode) : [...$bagian, $n->kode];
        }

        return implode('.', $bagian);
    }

    public function keterangan(string $sumber, array $f): array
    {
        $out = ['Sumber: '.$this->labelSumber($sumber)];
        if ($u = $this->unitDipilih($f)) {
            $out[] = 'Unit: '.collect($u)->map(fn ($id) => $this->unit[$id]->kode ?? $this->unit[$id]->nama ?? $id)->implode(', ');
        }
        if (! empty($f['kode']) && ($k = $this->kode[(int) $f['kode']] ?? null)) {
            $out[] = KodeAnggaran::LEVELS[$k->level].': '.$k->kode.' '.$k->uraian;
        }
        if (! empty($f['akun'])) {
            $out[] = 'Akun: '.collect((array) $f['akun'])->map(fn ($id) => $this->akun[$id]->kode ?? $id)->implode(', ');
        }
        if (! empty($f['jenis'])) {
            $out[] = 'Jenis belanja: '.collect((array) $f['jenis'])->map(fn ($id) => $this->jenis[$id]->nama ?? $id)->implode(', ');
        }
        if (! empty($f['sd'])) {
            $out[] = 'Sumber dana: '.collect((array) $f['sd'])->map(fn ($id) => $this->sd[$id] ?? $id)->implode(', ');
        }

        return $out;
    }

    public static function angka($v): string
    {
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
    }
}
