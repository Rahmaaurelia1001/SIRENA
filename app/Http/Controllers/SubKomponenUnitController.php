<?php

namespace App\Http\Controllers;

use App\Models\KodeAnggaran;
use App\Models\Rab;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * PIC menambah dan mengelola sub komponen milik unitnya sendiri.
 * Akun, satuan, dan kode di atas sub komponen tetap dikelola Admin.
 */
class SubKomponenUnitController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $ta = $this->taTerbuka();
        $data = $this->validasi($request, $ta);

        $komponen = KodeAnggaran::where('tahun_anggaran_id', $ta->id)->where('level', 'komponen')
            ->where('is_active', true)->findOrFail($data['komponen_id']);
        $this->kodeBelumDipakai($komponen->id, $data['kode']);

        KodeAnggaran::create([
            'tahun_anggaran_id' => $ta->id,
            'parent_id' => $komponen->id,
            'level' => 'sub_komponen',
            'kode' => $data['kode'],
            'uraian' => $data['uraian'],
            'satuan' => $data['satuan'] ?? null,
            'unit_id' => $user->unit_id,
            'dibuat_oleh' => $user->id,
            'urutan' => (int) KodeAnggaran::where('parent_id', $komponen->id)->max('urutan') ?: (int) $komponen->urutan,
        ]);

        return back()->with('success', "Sub komponen {$data['kode']} ditambahkan. Klik untuk mulai mengisi RAB-nya.");
    }

    public function update(Request $request, KodeAnggaran $sub): RedirectResponse
    {
        $this->milikUnit($request->user(), $sub);
        $ta = $this->taTerbuka();
        $rab = $this->rab($sub);
        if ($rab && ! $rab->bisaDiedit()) {
            throw ValidationException::withMessages(['sub' => 'RAB sub komponen ini sedang diproses, jadi belum bisa diubah.']);
        }

        $data = $this->validasi($request, $ta, false);
        $this->kodeBelumDipakai($sub->parent_id, $data['kode'], $sub->id);
        $sub->update(['kode' => $data['kode'], 'uraian' => $data['uraian'], 'satuan' => $data['satuan'] ?? null]);

        return back()->with('success', 'Sub komponen disimpan.');
    }

    public function destroy(Request $request, KodeAnggaran $sub): RedirectResponse
    {
        $this->milikUnit($request->user(), $sub);
        $this->taTerbuka();
        if (! $sub->dibuat_oleh) {
            throw ValidationException::withMessages(['sub' => 'Sub komponen dari Admin tidak bisa dihapus PIC.']);
        }
        $rab = $this->rab($sub);
        if ($rab && (! $rab->bisaDiedit() || $rab->rincians()->exists())) {
            throw ValidationException::withMessages(['sub' => 'Kosongkan dulu rincian RAB-nya sebelum menghapus sub komponen ini.']);
        }

        DB::transaction(function () use ($sub, $rab) {
            // RAB kosong ikut hilang; yang tercatat cukup penghapusan sub komponennya.
            $rab?->deleteQuietly();
            $sub->delete();
        });

        return back()->with('success', 'Sub komponen dihapus.');
    }

    private function validasi(Request $request, TahunAnggaran $ta, bool $baru = true): array
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);

        return $request->validate([
            'komponen_id' => $baru ? ['required', 'integer'] : ['nullable'],
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9.]+$/'],
            'uraian' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', Rule::in(Satuan::where('is_active', true)->pluck('kode'))],
        ], [
            'kode.regex' => 'Kode hanya boleh huruf, angka, atau titik, misalnya P.',
        ], [
            'komponen_id' => 'komponen',
            'uraian' => 'nama sub komponen',
        ]);
    }

    private function kodeBelumDipakai(int $komponenId, string $kode, ?int $kecuali = null): void
    {
        $ada = KodeAnggaran::where('parent_id', $komponenId)->where('kode', $kode)
            ->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))->exists();
        if ($ada) {
            throw ValidationException::withMessages(['kode' => "Kode {$kode} sudah dipakai di komponen ini. Pakai huruf lain."]);
        }
    }

    private function milikUnit(User $user, KodeAnggaran $sub): void
    {
        abort_unless($sub->level === 'sub_komponen' && $sub->unit_id === $user->unit_id, 403, 'Sub komponen ini bukan milik unit Anda.');
    }

    private function rab(KodeAnggaran $sub): ?Rab
    {
        return Rab::where('sub_komponen_id', $sub->id)->first();
    }

    private function taTerbuka(): TahunAnggaran
    {
        $ta = TahunAnggaran::current();
        abort_unless($ta, 404);
        if ($ta->batas_input && now()->startOfDay()->gt($ta->batas_input)) {
            throw ValidationException::withMessages(['sub' => 'Batas input RAB TA '.$ta->tahun.' sudah lewat. Hubungi Admin Umper.']);
        }

        return $ta;
    }
}
