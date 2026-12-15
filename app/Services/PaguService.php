<?php

namespace App\Services;

use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\RabRincian;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan tahap pagu (keputusan pengguna):
 * - Kebutuhan = dasar, disalin dari rincian RAB yang sudah diterima Umper.
 * - Indikatif, Anggaran, Alokasi = salinan tahap sebelumnya yang nilainya boleh naik/turun,
 *   tetapi tidak boleh ada item, akun, atau sub komponen baru di luar Kebutuhan.
 * - Setiap tahap boleh punya beberapa versi (revisi) dengan alasan tercatat.
 *   Alokasi tetap bisa direvisi kapan pun lewat versi baru.
 * - Hanya satu versi terbuka (bisa diubah) dalam satu tahun anggaran pada satu waktu.
 */
class PaguService
{
    /** Ringkasan penyegaran dari RAB pada revisi Pagu Kebutuhan terakhir (untuk pesan ke Admin). */
    public array $ringkasanSegar = [];

    public function buatVersi(TahunAnggaran $ta, string $tahap, User $user, array $data): PaguVersi
    {
        abort_unless(isset(PaguVersi::TAHAP[$tahap]), 422);

        if (PaguVersi::where('tahun_anggaran_id', $ta->id)->where('status', 'terbuka')->exists()) {
            throw ValidationException::withMessages(['versi' => 'Masih ada versi yang terbuka. Tetapkan atau hapus dulu sebelum membuat versi baru.']);
        }

        $terakhirTahapIni = PaguVersi::terakhir($ta->id, $tahap);
        $sebelum = PaguVersi::tahapSebelum($tahap);
        $sumber = $terakhirTahapIni;
        if (! $sumber && $sebelum) {
            $sumber = PaguVersi::terakhir($ta->id, $sebelum);
            if (! $sumber) {
                throw ValidationException::withMessages(['versi' => PaguVersi::TAHAP[$sebelum].' belum ada.']);
            }
        }
        // Tahap berikutnya yang sudah dimulai menutup revisi tahap sebelumnya (kecuali Kebutuhan dibangun ulang).
        $sesudah = PaguVersi::tahapSesudah($tahap);
        if ($sesudah && PaguVersi::terakhir($ta->id, $sesudah)) {
            throw ValidationException::withMessages(['versi' => PaguVersi::TAHAP[$sesudah].' sudah dimulai, tahap ini tidak bisa direvisi lagi.']);
        }
        if ($terakhirTahapIni && blank($data['alasan'] ?? null)) {
            throw ValidationException::withMessages(['alasan' => 'Tulis alasan revisi.']);
        }

        return DB::transaction(function () use ($ta, $tahap, $user, $data, $sumber, $terakhirTahapIni) {
            $nomor = ($terakhirTahapIni?->nomor ?? 0) + 1;
            $versi = PaguVersi::create([
                'tahun_anggaran_id' => $ta->id,
                'tahap' => $tahap,
                'nomor' => $nomor,
                'label' => $data['label'] ?? null ?: ($nomor === 1 ? 'Awal' : 'Rev '.($nomor - 1)),
                'alasan' => $data['alasan'] ?? null,
                'pagu_batas' => $data['pagu_batas'] ?? $terakhirTahapIni?->pagu_batas,
                'sumber_versi_id' => $sumber?->id,
                'dibuat_oleh' => $user->id,
            ]);

            PaguItem::withoutEvents(function () use ($versi, $sumber, $tahap, $ta) {
                if ($tahap === 'kebutuhan' && $versi->nomor === 1) {
                    $this->salinDariRab($versi, $ta);
                } else {
                    $this->salinDariVersi($versi, $sumber);
                    if ($tahap === 'kebutuhan') {
                        $this->segarkanDariRab($versi, $ta, $sumber);
                    }
                }
            });

            $statusTa = ['indikatif' => 'indikatif', 'anggaran' => 'anggaran', 'alokasi' => 'alokasi'][$tahap] ?? null;
            if ($statusTa && $ta->status !== $statusTa) {
                $ta->update(['status' => $statusTa]);
            }

            return $versi;
        });
    }

    /**
     * RAB yang statusnya Diterima tetapi belum masuk, atau diterima ulang setelah versi
     * sumber dibuat, disalin ulang dari rinciannya. RAB yang sudah tidak berstatus Diterima
     * (dibuka kembali/dikembalikan) dikeluarkan dari revisi.
     */
    public function rabBelumMasuk(TahunAnggaran $ta, ?PaguVersi $sumber): array
    {
        $diterima = Rab::where('tahun_anggaran_id', $ta->id)->where('status', 'diterima')->pluck('id');
        if (! $sumber) {
            return ['baru' => $diterima->all(), 'diperbarui' => [], 'dilepas' => []];
        }
        $diVersi = PaguItem::where('pagu_versi_id', $sumber->id)->whereNotNull('rab_id')->distinct()->pluck('rab_id');
        $terimaUlang = \App\Models\RabLog::whereIn('rab_id', $diterima->intersect($diVersi))->where('aksi', 'terima')
            ->where('created_at', '>', $sumber->created_at)->distinct()->pluck('rab_id');

        return [
            'baru' => $diterima->diff($diVersi)->values()->all(),
            'diperbarui' => $terimaUlang->values()->all(),
            'dilepas' => $diVersi->diff($diterima)->values()->all(),
        ];
    }

    private function segarkanDariRab(PaguVersi $versi, TahunAnggaran $ta, PaguVersi $sumber): void
    {
        $r = $this->rabBelumMasuk($ta, $sumber);
        $hapus = array_merge($r['diperbarui'], $r['dilepas']);
        if ($hapus) {
            PaguItem::where('pagu_versi_id', $versi->id)->whereIn('rab_id', $hapus)->delete();
        }
        $salin = array_merge($r['baru'], $r['diperbarui']);
        if ($salin) {
            $this->salinDariRab($versi, $ta, $salin);
        }
        $this->ringkasanSegar = array_map('count', $r);
    }

    private function salinDariRab(PaguVersi $versi, TahunAnggaran $ta, ?array $hanyaRab = null): void
    {
        $rabs = $hanyaRab !== null
            ? collect($hanyaRab)
            : Rab::where('tahun_anggaran_id', $ta->id)->where('status', 'diterima')->pluck('id');
        if ($rabs->isEmpty()) {
            throw ValidationException::withMessages(['versi' => 'Belum ada RAB yang diterima Umper.']);
        }

        $semua = RabRincian::whereIn('rab_id', $rabs)->with('rab:id,sub_komponen_id,unit_id')->orderBy('rab_id')->orderBy('urutan')->orderBy('id')->get();
        $byId = $semua->keyBy('id');
        $urutan = (int) PaguItem::where('pagu_versi_id', $versi->id)->max('urutan');
        $rows = [];

        foreach ($semua->where('jenis', 'item') as $r) {
            // Naik ke atas pohon: cari akun dan nama kelompok.
            $kelompok = [];
            $akunId = null;
            $p = $byId[$r->parent_id] ?? null;
            while ($p) {
                if ($p->jenis === 'kelompok') {
                    array_unshift($kelompok, $p->uraian);
                }
                if ($p->jenis === 'akun') {
                    $akunId = $p->akun_id;
                }
                $p = $byId[$p->parent_id] ?? null;
            }
            if (! $akunId) {
                continue;
            }
            $rows[] = [
                'pagu_versi_id' => $versi->id,
                'asal_rincian_id' => $r->id,
                'rab_id' => $r->rab_id,
                'sub_komponen_id' => $r->rab->sub_komponen_id,
                'unit_id' => $r->rab->unit_id,
                'akun_id' => $akunId,
                'kelompok' => $kelompok ? implode(' / ', $kelompok) : null,
                'uraian' => $r->uraian,
                'f1_vol' => $r->f1_vol, 'f1_sat' => $r->f1_sat, 'f2_vol' => $r->f2_vol, 'f2_sat' => $r->f2_sat,
                'f3_vol' => $r->f3_vol, 'f3_sat' => $r->f3_sat, 'f4_vol' => $r->f4_vol, 'f4_sat' => $r->f4_sat,
                'volume' => $r->volume,
                'satuan' => $r->satuan,
                'harga_satuan' => $r->harga_satuan,
                'jumlah' => $r->jumlah,
                'sumber_dana_id' => $r->sumber_dana_id,
                'kppn_id' => $r->kppn_id,
                'peran' => $r->peran,
                'catatan' => $r->catatan,
                'urutan' => ++$urutan,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            PaguItem::insert($chunk);
        }
    }

    private function salinDariVersi(PaguVersi $versi, PaguVersi $sumber): void
    {
        $sumber->items()->orderBy('urutan')->chunk(300, function ($items) use ($versi) {
            PaguItem::insert($items->map(fn ($i) => array_merge($i->getAttributes(), [
                'id' => null,
                'pagu_versi_id' => $versi->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]))->map(fn ($a) => array_diff_key($a, ['id' => 1]))->all());
        });
    }

    public function tetapkan(PaguVersi $versi): void
    {
        abort_unless($versi->status === 'terbuka', 422);
        $versi->update(['status' => 'final', 'ditetapkan_at' => now()]);
    }

    public function bisaUbahItem(User $user, PaguVersi $versi, ?int $unitId = null): bool
    {
        if ($versi->status !== 'terbuka') {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return $versi->tahap !== 'kebutuhan' && $user->role === User::ROLE_PIC && ($unitId === null || $unitId === $user->unit_id);
    }

    public function ubahItem(PaguItem $item, array $data): void
    {
        $item->fill($data);
        $item->volume = RabCalculator::volume([$item->f1_vol, $item->f2_vol, $item->f3_vol, $item->f4_vol]);
        $item->jumlah = RabCalculator::jumlah($item->volume, (int) $item->harga_satuan);
        $item->save();
    }
}
