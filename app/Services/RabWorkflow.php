<?php

namespace App\Services;

use App\Models\Aktivitas;
use App\Models\Rab;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan perpindahan status RAB (BR-06/BR-07):
 *   draft/dikembalikan --ajukan--> diajukan          (PIC unit)
 *   diajukan --tarik--> draft                        (PIC unit, sebelum diputus)
 *   diajukan --setujui--> disetujui                  (Kabid/Kabag penyetuju unit)
 *   diajukan --kembalikan (catatan wajib)--> dikembalikan
 *   disetujui --terima--> diterima                   (Admin Umper)
 *   disetujui --kembalikan (catatan wajib)--> dikembalikan   (Admin Umper)
 */
class RabWorkflow
{
    public const AKSI = [
        'ajukan' => ['dari' => ['draft', 'dikembalikan'], 'ke' => 'diajukan', 'label' => 'Mengajukan'],
        'tarik' => ['dari' => ['diajukan'], 'ke' => 'draft', 'label' => 'Menarik kembali'],
        'setujui' => ['dari' => ['diajukan'], 'ke' => 'disetujui', 'label' => 'Menyetujui'],
        'kembalikan' => ['dari' => ['diajukan', 'disetujui'], 'ke' => 'dikembalikan', 'label' => 'Mengembalikan'],
        'terima' => ['dari' => ['disetujui'], 'ke' => 'diterima', 'label' => 'Menerima'],
    ];

    public function bisa(User $user, Rab $rab, string $aksi): bool
    {
        if (! in_array($rab->status, self::AKSI[$aksi]['dari'], true)) {
            return false;
        }

        return match ($aksi) {
            'ajukan', 'tarik' => $user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id,
            'setujui' => $this->penyetuju($user, $rab),
            'kembalikan' => $rab->status === 'diajukan' ? $this->penyetuju($user, $rab) : $user->isAdmin(),
            'terima' => $user->isAdmin(),
        };
    }

    public function penyetuju(User $user, Rab $rab): bool
    {
        return $user->role === User::ROLE_KABID && $user->unit_id && $rab->unit->approvingUnit()?->id === $user->unit_id;
    }

    public function jalankan(User $user, Rab $rab, string $aksi, ?string $catatan = null): void
    {
        abort_unless(isset(self::AKSI[$aksi]) && $this->bisa($user, $rab, $aksi), 403, 'Aksi ini tidak diizinkan untuk RAB ini.');

        if ($aksi === 'ajukan') {
            if ($rab->total <= 0) {
                throw ValidationException::withMessages(['alur' => 'RAB masih kosong. Isi rincian dulu sebelum diajukan.']);
            }
            $ta = TahunAnggaran::find($rab->tahun_anggaran_id);
            if ($ta?->batas_input && now()->startOfDay()->gt($ta->batas_input)) {
                throw ValidationException::withMessages(['alur' => 'Batas input RAB TA '.$ta->tahun.' sudah lewat. Hubungi Admin Umper.']);
            }
        }
        if ($aksi === 'kembalikan' && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Tulis alasan pengembalian agar PIC tahu apa yang harus diperbaiki.']);
        }

        DB::transaction(function () use ($user, $rab, $aksi, $catatan) {
            $dari = $rab->status;
            $rab->update(['status' => self::AKSI[$aksi]['ke'], 'updated_by' => $user->id]);
            $rab->logs()->create([
                'user_id' => $user->id,
                'aksi' => $aksi,
                'dari' => $dari,
                'ke' => $rab->status,
                'catatan' => $catatan,
                'total' => $rab->total,
            ]);
            $rab->loadMissing('subKomponen', 'unit');
            Aktivitas::catat($aksi, self::AKSI[$aksi]['label'].' RAB '.$rab->unit->kode.' '.$rab->subKomponen->kode.' '.$rab->subKomponen->uraian, $rab, ['status' => [$dari, $rab->status]], $rab->id);
        });
    }
}
