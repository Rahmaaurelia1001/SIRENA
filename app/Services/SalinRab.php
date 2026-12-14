<?php

namespace App\Services;

use App\Models\Aktivitas;
use App\Models\KodeAnggaran;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\RabRincian;
use App\Models\TahunAnggaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F-10: salin RAB tahun lalu sebagai titik awal.
 * Sub komponen tahun lalu dicari lewat kode lengkap (program s.d. sub komponen),
 * lalu unit + uraian bila kodenya berubah. Sumber yang dipakai, berurutan:
 * versi pagu terakhir tahun lalu (Alokasi lebih dulu), lalu RAB tahun lalu.
 */
class SalinRab
{
    public function __construct(private RabCalculator $calc) {}

    /** @return array{label:string, item:int, total:int, baris:Collection}|null */
    public function sumber(Rab $rab): ?array
    {
        $rab->loadMissing('subKomponen', 'tahunAnggaran');
        $lalu = TahunAnggaran::where('tahun', '<', $rab->tahunAnggaran->tahun)->orderByDesc('tahun')->first();
        if (! $lalu) {
            return null;
        }
        $sub = $this->subLalu($rab, $lalu);
        if (! $sub) {
            return null;
        }

        foreach (array_reverse(array_keys(PaguVersi::TAHAP)) as $tahap) {
            $versi = PaguVersi::where('tahun_anggaran_id', $lalu->id)->where('tahap', $tahap)->orderByDesc('nomor')->first();
            $items = $versi?->items()->where('sub_komponen_id', $sub->id)->where('jumlah', '>', 0)->orderBy('urutan')->get();
            if ($items && $items->isNotEmpty()) {
                return [
                    'label' => PaguVersi::TAHAP[$tahap].' TA '.$lalu->tahun.($versi->label ? ' ('.$versi->label.')' : ''),
                    'item' => $items->count(),
                    'total' => (int) $items->sum('jumlah'),
                    'baris' => $this->dariPagu($items),
                ];
            }
        }

        $lama = Rab::where('tahun_anggaran_id', $lalu->id)->where('sub_komponen_id', $sub->id)->first();
        $rows = $lama?->rincians()->get();
        if ($rows && $rows->where('jenis', 'item')->isNotEmpty()) {
            return [
                'label' => 'RAB TA '.$lalu->tahun.' ('.$lama->status_label.')',
                'item' => $rows->where('jenis', 'item')->count(),
                'total' => (int) $lama->total,
                'baris' => $rows->map(fn ($r) => ['id' => $r->id, 'parent' => $r->parent_id] + $r->only($this->kolom())),
            ];
        }

        return null;
    }

    public function salin(Rab $rab, int $userId): array
    {
        abort_if($rab->rincians()->exists(), 422, 'RAB sudah berisi. Salin hanya untuk RAB yang masih kosong.');
        $src = $this->sumber($rab);
        abort_unless($src, 404, 'Tidak ada RAB tahun lalu untuk sub komponen ini.');

        DB::transaction(function () use ($rab, $src, $userId) {
            RabRincian::withoutEvents(function () use ($rab, $src) {
                $peta = [];
                foreach ($src['baris']->values() as $i => $b) {
                    $baru = $rab->rincians()->create(array_merge(
                        collect($b)->only($this->kolom())->all(),
                        ['parent_id' => $b['parent'] ? ($peta[$b['parent']] ?? null) : null, 'urutan' => $i + 1],
                    ));
                    $peta[$b['id']] = $baru->id;
                }
            });
            $rab->updated_by = $userId;
            $this->calc->hitungUlang($rab);
            $rab->loadMissing('unit', 'subKomponen');
            Aktivitas::catat('salin', "Menyalin {$src['item']} item dari {$src['label']} ke RAB {$rab->unit->kode} {$rab->subKomponen->kode} {$rab->subKomponen->uraian}", $rab, [], $rab->id);
        });

        return $src;
    }

    private function kolom(): array
    {
        return ['jenis', 'akun_id', 'uraian', 'f1_vol', 'f1_sat', 'f2_vol', 'f2_sat', 'f3_vol', 'f3_sat', 'f4_vol', 'f4_sat',
            'satuan', 'harga_satuan', 'sumber_dana_id', 'kppn_id', 'peran', 'catatan'];
    }

    private function subLalu(Rab $rab, TahunAnggaran $lalu): ?KodeAnggaran
    {
        $kode = $this->kodeLengkap($rab->subKomponen);
        $calon = KodeAnggaran::where('tahun_anggaran_id', $lalu->id)->where('level', 'sub_komponen')->where('kode', $rab->subKomponen->kode)->get();
        $cocok = $calon->first(fn ($k) => $this->kodeLengkap($k) === $kode);

        return $cocok ?? KodeAnggaran::where('tahun_anggaran_id', $lalu->id)->where('level', 'sub_komponen')
            ->where('unit_id', $rab->unit_id)->where('uraian', $rab->subKomponen->uraian)->first();
    }

    private function kodeLengkap(KodeAnggaran $k): string
    {
        return collect($k->jalur())->pluck('kode')->implode('|');
    }

    /** Susun ulang pohon akun > kelompok > item dari item pagu. */
    private function dariPagu(Collection $items): Collection
    {
        $out = collect();
        $n = 0;
        $kunci = [];
        foreach ($items as $it) {
            $akunKey = 'a'.$it->akun_id;
            if (! isset($kunci[$akunKey])) {
                $kunci[$akunKey] = ++$n;
                $out->push(['id' => $n, 'parent' => null, 'jenis' => 'akun', 'akun_id' => $it->akun_id]);
            }
            $induk = $kunci[$akunKey];
            $jalur = $akunKey;
            foreach (array_filter(explode(' / ', (string) $it->kelompok)) as $kel) {
                $jalur .= '/'.$kel;
                if (! isset($kunci[$jalur])) {
                    $kunci[$jalur] = ++$n;
                    $out->push(['id' => $n, 'parent' => $induk, 'jenis' => 'kelompok', 'uraian' => $kel]);
                }
                $induk = $kunci[$jalur];
            }
            $out->push(['id' => ++$n, 'parent' => $induk, 'jenis' => 'item'] + $it->only(['uraian', 'f1_vol', 'f1_sat', 'f2_vol', 'f2_sat', 'f3_vol', 'f3_sat', 'f4_vol', 'f4_sat', 'satuan', 'harga_satuan', 'sumber_dana_id', 'kppn_id', 'peran', 'catatan']));
        }

        return $out;
    }
}
