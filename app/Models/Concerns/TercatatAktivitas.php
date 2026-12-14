<?php

namespace App\Models\Concerns;

use App\Models\Aktivitas;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat tambah/ubah/hapus model ke log aktivitas secara otomatis.
 * Model boleh mendefinisikan:
 *  - labelAktivitas(): string      nama yang tampil di log
 *  - $abaikanAktivitas = [...]     kolom yang tidak perlu dicatat
 *  - rabIdAktivitas(): ?int        untuk mengaitkan log ke RAB
 */
trait TercatatAktivitas
{
    public static function bootTercatatAktivitas(): void
    {
        static::created(fn (Model $m) => $m->catatAktivitas('tambah'));
        static::updated(fn (Model $m) => $m->catatAktivitas('ubah'));
        static::deleted(fn (Model $m) => $m->catatAktivitas('hapus'));
    }

    protected function catatAktivitas(string $aksi): void
    {
        if (! auth()->check()) {
            return; // seeder, perintah konsol
        }

        $abaikan = array_merge(['created_at', 'updated_at', 'updated_by', 'password', 'remember_token'], $this->abaikanAktivitas ?? []);
        $perubahan = [];
        if ($aksi === 'ubah') {
            foreach ($this->getChanges() as $kolom => $baru) {
                if (! in_array($kolom, $abaikan, true)) {
                    $perubahan[$kolom] = [$this->getOriginal($kolom), $baru];
                }
            }
            if (! $perubahan) {
                return;
            }
        }

        $nama = static::NAMA_AKTIVITAS ?? class_basename($this);
        $label = method_exists($this, 'labelAktivitas') ? $this->labelAktivitas() : '#'.$this->getKey();
        $kata = ['tambah' => 'Menambah', 'ubah' => 'Mengubah', 'hapus' => 'Menghapus'][$aksi];

        Aktivitas::catat($aksi, "{$kata} {$nama} {$label}", $this, $perubahan, method_exists($this, 'rabIdAktivitas') ? $this->rabIdAktivitas() : null);
    }
}
