<?php

namespace App\Http\Controllers;

use App\Models\Rab;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Services\RabWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PersetujuanController extends Controller
{
    /** Daftar RAB dari unit binaan Kabid/Kabag. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $ta = TahunAnggaran::current();
        $unitIds = Unit::binaan($user->unit_id)->pluck('id');

        $rabs = Rab::where('tahun_anggaran_id', $ta?->id)
            ->whereIn('unit_id', $unitIds)
            ->where('status', '!=', 'draft')
            ->with(['subKomponen.parent:id,kode,uraian', 'unit:id,kode', 'logs' => fn ($q) => $q->limit(1)])
            ->get()
            ->sortBy(fn ($r) => [$r->status === 'diajukan' ? 0 : 1, $r->unit->kode, $r->subKomponen->urutan])
            ->values();

        return Inertia::render('Persetujuan/Index', [
            'ta' => $ta?->only('tahun'),
            'items' => $rabs->map(fn (Rab $r) => [
                'id' => $r->id,
                'unit' => $r->unit->kode,
                'kode' => $r->subKomponen->kode,
                'uraian' => $r->subKomponen->uraian,
                'komponen' => $r->subKomponen->parent?->only('kode', 'uraian'),
                'status' => $r->status,
                'status_label' => $r->status_label,
                'total' => $r->total,
                'diubah' => $r->logs->first()?->created_at ?? $r->updated_at,
            ]),
            'units' => Unit::whereIn('id', $unitIds)->orderBy('kode')->pluck('kode'),
            'drafts' => Rab::where('tahun_anggaran_id', $ta?->id)->whereIn('unit_id', $unitIds)->where('status', 'draft')->count(),
        ]);
    }

    public function aksi(Request $request, Rab $rab, string $aksi, RabWorkflow $alur): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:2000']]);
        $alur->jalankan($request->user(), $rab, $aksi, $data['catatan'] ?? null);

        return back()->with('success', match ($aksi) {
            'ajukan' => 'RAB diajukan ke atasan.',
            'tarik' => 'Pengajuan ditarik. RAB bisa diubah lagi.',
            'setujui' => 'RAB disetujui.',
            'kembalikan' => 'RAB dikembalikan ke PIC.',
            'terima' => 'RAB diterima Umper.',
        });
    }
}
