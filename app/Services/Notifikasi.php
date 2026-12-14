<?php

namespace App\Services;

use App\Models\RabCatatan;
use App\Models\RabLog;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F-13: notifikasi di dalam aplikasi, disusun dari riwayat RAB dan catatan pemeriksa.
 *   PIC      : RAB unitnya disetujui, dikembalikan, diterima; catatan baru pada RAB unitnya.
 *   Kabid    : RAB unit binaannya diajukan.
 *   Admin    : RAB disetujui atasan (siap diperiksa).
 *   Pimpinan : RAB diterima Umper.
 */
class Notifikasi
{
    private const AKSI_PERAN = [
        User::ROLE_PIC => ['setujui', 'kembalikan', 'terima'],
        User::ROLE_KABID => ['ajukan'],
        User::ROLE_ADMIN => ['setujui'],
        User::ROLE_PIMPINAN => ['terima'],
    ];

    private const KALIMAT = [
        'ajukan' => 'mengajukan RAB',
        'setujui' => 'menyetujui RAB',
        'kembalikan' => 'mengembalikan RAB',
        'terima' => 'menerima RAB',
    ];

    /** @return array{belum:int, daftar:array} */
    public function untuk(User $user, int $batas = 15): array
    {
        $unitIds = $this->unitPantauan($user);
        $aksi = self::AKSI_PERAN[$user->role] ?? [];

        $logs = RabLog::query()
            ->whereIn('aksi', $aksi)
            ->where('user_id', '!=', $user->id)
            ->whereHas('rab', fn ($q) => $q->when($unitIds !== null, fn ($q) => $q->whereIn('unit_id', $unitIds)))
            ->with(['user:id,name', 'rab.subKomponen:id,kode,uraian', 'rab.unit:id,kode'])
            ->latest('id')->limit($batas)->get()
            ->map(fn ($l) => [
                'kunci' => 'log'.$l->id,
                'jenis' => $l->aksi,
                'teks' => ($l->user?->name ?? 'Sistem').' '.self::KALIMAT[$l->aksi].' '.$l->rab->unit->kode.' '.$l->rab->subKomponen->kode.' '.$l->rab->subKomponen->uraian,
                'kutipan' => $l->catatan,
                'rab_id' => $l->rab_id,
                'waktu' => $l->created_at,
            ]);

        $catatan = collect();
        if ($user->role === User::ROLE_PIC) {
            $catatan = RabCatatan::query()
                ->where('user_id', '!=', $user->id)
                ->whereHas('rab', fn ($q) => $q->where('unit_id', $user->unit_id))
                ->with(['user:id,name', 'rab.subKomponen:id,kode', 'rincian:id,uraian'])
                ->latest('id')->limit($batas)->get()
                ->map(fn ($c) => [
                    'kunci' => 'cat'.$c->id,
                    'jenis' => 'catatan',
                    'teks' => ($c->user?->name ?? 'Pemeriksa').' memberi catatan di RAB '.$c->rab->subKomponen->kode.($c->rincian ? ' pada "'.$c->rincian->uraian.'"' : ''),
                    'kutipan' => $c->isi,
                    'rab_id' => $c->rab_id,
                    'waktu' => $c->created_at,
                ]);
        }

        $daftar = $logs->concat($catatan)->sortByDesc('waktu')->take($batas)->values();
        $dibaca = $user->notif_dibaca_at;

        return [
            'belum' => $daftar->filter(fn ($n) => ! $dibaca || $n['waktu']->gt($dibaca))->count(),
            'daftar' => $daftar->map(fn ($n) => $n + ['baru' => ! $dibaca || $n['waktu']->gt($dibaca)])->all(),
        ];
    }

    public function tandaiDibaca(User $user): void
    {
        // Tanpa event model agar tidak memenuhi log aktivitas.
        DB::table('users')->where('id', $user->id)->update(['notif_dibaca_at' => now()]);
    }

    /** null = semua unit. */
    private function unitPantauan(User $user): ?array
    {
        return match ($user->role) {
            User::ROLE_PIC => [$user->unit_id],
            User::ROLE_KABID => Unit::binaan($user->unit_id)->pluck('id')->all(),
            default => null,
        };
    }
}
