<?php

namespace App\Models;

use App\Models\Concerns\TercatatAktivitas;
use Illuminate\Database\Eloquent\Model;

class TahunAnggaran extends Model
{
    use TercatatAktivitas;

    public const NAMA_AKTIVITAS = 'tahun anggaran';

    public function labelAktivitas(): string
    {
        return 'TA '.$this->tahun;
    }

    /** Tahapan siklus pagu (alur kerja aplikasi, bukan data referensi). */
    public const STATUS = [
        'persiapan' => 'Persiapan',
        'input_rab' => 'Input RAB',
        'indikatif' => 'Pagu Indikatif',
        'anggaran' => 'Pagu Anggaran',
        'alokasi' => 'Pagu Alokasi',
        'selesai' => 'Selesai',
    ];

    protected $fillable = ['tahun', 'status', 'batas_input', 'is_default'];

    protected $appends = ['status_label'];

    protected function casts(): array
    {
        return [
            'batas_input' => 'date:Y-m-d',
            'is_default' => 'boolean',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }

    /** TA yang sedang dipilih pengguna (session), atau TA bawaan. */
    public static function current(): ?self
    {
        $id = session('tahun_anggaran_id');

        return ($id ? static::find($id) : null)
            ?? static::where('is_default', true)->first()
            ?? static::orderByDesc('tahun')->first();
    }
}
