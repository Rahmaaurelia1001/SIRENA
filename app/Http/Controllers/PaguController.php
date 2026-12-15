<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\PaguService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaguController extends Controller
{
    public function __construct(private PaguService $pagu) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $ta = TahunAnggaran::current();
        $versis = PaguVersi::where('tahun_anggaran_id', $ta?->id)->with('pembuat:id,name')->orderBy('id')->get();

        $versi = $request->versi ? $versis->firstWhere('id', (int) $request->versi) : ($versis->firstWhere('status', 'terbuka') ?? $versis->last());

        // Unit yang boleh dilihat.
        $unitIds = match (true) {
            $user->isAdmin(), $user->role === User::ROLE_PIMPINAN => null,
            $user->role === User::ROLE_KABID => Unit::binaan($user->unit_id)->pluck('id')->all(),
            default => [$user->unit_id],
        };
        $units = Unit::where('jenis', 'unit')->when($unitIds !== null, fn ($q) => $q->whereIn('id', $unitIds))->orderBy('kode')->get(['id', 'kode', 'nama']);
        $unitDipilih = $request->unit ? (int) $request->unit : ($unitIds !== null && count($unitIds) === 1 ? $unitIds[0] : null);
        if ($unitDipilih && $unitIds !== null && ! in_array($unitDipilih, $unitIds, true)) {
            abort(403);
        }

        $items = collect();
        $pembanding = null;
        $ringkas = [];
        if ($versi) {
            // Pembanding: versi terakhir tahap sebelumnya, atau versi sebelumnya dalam tahap yang sama.
            $pembanding = $versi->sumber;
            $scope = fn ($q) => $q->when($unitIds !== null, fn ($q) => $q->whereIn('pagu_items.unit_id', $unitIds));

            $ringkas = PaguItem::where('pagu_versi_id', $versi->id)->tap($scope)
                ->join('units', 'units.id', '=', 'pagu_items.unit_id')
                ->groupBy('units.id', 'units.kode')->orderBy('units.kode')
                ->get(['units.id', 'units.kode', DB::raw('SUM(jumlah) as total'), DB::raw('COUNT(*) as n')]);
            $lama = $pembanding ? PaguItem::where('pagu_versi_id', $pembanding->id)->tap($scope)->groupBy('unit_id')->selectRaw('unit_id, SUM(jumlah) as t')->pluck('t', 'unit_id') : collect();
            $ringkas = $ringkas->map(fn ($r) => ['id' => $r->id, 'kode' => $r->kode, 'n' => (int) $r->n, 'total' => (int) $r->total, 'lama' => isset($lama[$r->id]) ? (int) $lama[$r->id] : null]);

            if ($unitDipilih) {
                $lamaItem = $pembanding ? PaguItem::where('pagu_versi_id', $pembanding->id)->where('unit_id', $unitDipilih)->get(['asal_rincian_id', 'jumlah', 'volume', 'harga_satuan'])->keyBy('asal_rincian_id') : collect();
                $items = PaguItem::where('pagu_items.pagu_versi_id', $versi->id)->where('pagu_items.unit_id', $unitDipilih)
                    ->with(['akun:id,kode,uraian'])
                    ->join('kode_anggarans as s', 's.id', '=', 'pagu_items.sub_komponen_id')
                    ->leftJoin('kode_anggarans as k', 'k.id', '=', 's.parent_id')
                    ->orderBy('s.urutan')->orderBy('pagu_items.urutan')
                    ->get(['pagu_items.*', 's.kode as sub_kode', 's.uraian as sub_uraian', 'k.kode as komp_kode', 'k.uraian as komp_uraian'])
                    ->map(fn ($i) => $i->toArray() + ['lama' => $lamaItem[$i->asal_rincian_id] ?? null]);
            }
        }

        $total = $versi ? PaguItem::where('pagu_versi_id', $versi->id)->sum('jumlah') : 0;
        $totalLama = $pembanding ? PaguItem::where('pagu_versi_id', $pembanding->id)->sum('jumlah') : null;

        return Inertia::render('Pagu/Index', [
            'ta' => $ta?->only('id', 'tahun', 'status', 'status_label'),
            'tahapList' => PaguVersi::TAHAP,
            'versis' => $versis,
            'versi' => $versi,
            'pembanding' => $pembanding?->only('id', 'tahap', 'label', 'tahap_label'),
            'total' => (int) $total,
            'totalLama' => $totalLama !== null ? (int) $totalLama : null,
            'ringkas' => $ringkas,
            'units' => $units,
            'unitDipilih' => $unitDipilih,
            'items' => $items,
            'bisaUbah' => $versi ? $this->pagu->bisaUbahItem($user, $versi, $unitDipilih) : false,
            'satuans' => Satuan::where('is_active', true)->orderBy('kode')->pluck('kode'),
            'isAdmin' => $user->isAdmin(),
            // Bahan peringatan sebelum memulai/merevisi Pagu Kebutuhan.
            'rabProses' => $user->isAdmin() && $ta ? $this->rabProses($ta) : null,
            'rabBelumMasuk' => $user->isAdmin() && $ta && ($k = PaguVersi::terakhir($ta->id, 'kebutuhan'))
                ? array_map('count', $this->pagu->rabBelumMasuk($ta, $k)) : null,
        ]);
    }

    /** Jumlah RAB per status yang belum diterima Umper. */
    private function rabProses(TahunAnggaran $ta): array
    {
        return \App\Models\Rab::where('tahun_anggaran_id', $ta->id)->where('status', '!=', 'diterima')
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')
            ->mapWithKeys(fn ($n, $st) => [\App\Models\Rab::STATUS[$st] ?? $st => (int) $n])->all();
    }

    public function buat(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahap' => ['required', 'in:'.implode(',', array_keys(PaguVersi::TAHAP))],
            'label' => ['nullable', 'string', 'max:50'],
            'alasan' => ['nullable', 'string', 'max:2000'],
            'pagu_batas' => ['nullable', 'integer', 'min:0'],
        ]);
        $versi = $this->pagu->buatVersi(TahunAnggaran::current(), $data['tahap'], $request->user(), $data);

        $pesan = "{$versi->tahap_label} {$versi->label} dibuat.";
        if ($r = $this->pagu->ringkasanSegar) {
            $pesan .= " Dari RAB: {$r['baru']} RAB baru masuk, {$r['diperbarui']} diperbarui, {$r['dilepas']} dikeluarkan.";
        }

        return redirect()->route('pagu.index', ['versi' => $versi->id])->with('success', $pesan);
    }

    public function ubahVersi(Request $request, PaguVersi $versi): RedirectResponse
    {
        $versi->update($request->validate([
            'label' => ['required', 'string', 'max:50'],
            'alasan' => ['nullable', 'string', 'max:2000'],
            'pagu_batas' => ['nullable', 'integer', 'min:0'],
        ]));

        return back()->with('success', 'Versi disimpan.');
    }

    public function tetapkan(PaguVersi $versi): RedirectResponse
    {
        $this->pagu->tetapkan($versi);

        return back()->with('success', "{$versi->tahap_label} {$versi->label} ditetapkan.");
    }

    public function hapus(PaguVersi $versi): RedirectResponse
    {
        abort_unless($versi->status === 'terbuka', 422, 'Versi yang sudah ditetapkan tidak bisa dihapus.');
        $versi->delete();

        return redirect()->route('pagu.index')->with('success', 'Versi terbuka dihapus.');
    }

    public function ubahItem(Request $request, PaguItem $item): RedirectResponse
    {
        abort_unless($this->pagu->bisaUbahItem($request->user(), $item->versi, $item->unit_id), 403, 'Item ini tidak bisa diubah.');

        $data = $request->validate([
            'f1_vol' => ['required', 'numeric', 'min:0'],
            'f2_vol' => ['nullable', 'numeric', 'min:0'],
            'f3_vol' => ['nullable', 'numeric', 'min:0'],
            'f4_vol' => ['nullable', 'numeric', 'min:0'],
            'harga_satuan' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);
        // Satuan faktor tetap seperti Kebutuhan; hanya angka yang boleh berubah.
        foreach ([2, 3, 4] as $i) {
            if (! $item->{"f{$i}_sat"}) {
                $data["f{$i}_vol"] = null;
            }
        }
        $this->pagu->ubahItem($item, $data);

        return back()->with('success', 'Item disimpan.');
    }
}
