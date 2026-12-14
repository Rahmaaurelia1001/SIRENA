<?php

namespace App\Http\Controllers;

use App\Models\Aktivitas;
use App\Models\Rab;
use App\Models\RabRincian;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PemeriksaanController extends Controller
{
    /** Admin Umper: semua RAB yang sudah lewat Kabid/Kabag (dan pantauan yang belum). */
    public function index(): Response
    {
        $ta = TahunAnggaran::current();
        $rabs = Rab::where('tahun_anggaran_id', $ta?->id)
            ->with(['subKomponen.parent:id,kode,uraian', 'unit:id,kode'])
            ->get();

        return Inertia::render('Pemeriksaan/Index', [
            'ta' => $ta?->only('tahun'),
            'items' => $rabs->sortBy(fn ($r) => [array_search($r->status, ['disetujui', 'diajukan', 'dikembalikan', 'diterima', 'draft']), $r->unit->kode, $r->subKomponen->urutan])->values()->map(fn (Rab $r) => [
                'id' => $r->id,
                'unit' => $r->unit->kode,
                'kode' => $r->subKomponen->kode,
                'uraian' => $r->subKomponen->uraian,
                'komponen' => $r->subKomponen->parent?->only('kode', 'uraian'),
                'status' => $r->status,
                'status_label' => $r->status_label,
                'total' => $r->total,
                'diubah' => $r->updated_at,
            ]),
            'units' => Unit::where('jenis', 'unit')->orderBy('kode')->pluck('kode'),
            'statuses' => Rab::STATUS,
        ]);
    }

    /** Rekap seluruh unit untuk Admin Umper dan Pimpinan. */
    /** Data rekap; dipakai halaman dan unduhan Excel. */
    public static function dataRekap(?TahunAnggaran $ta, string $status): array
    {
        $filter = fn ($q) => $q->where('rabs.tahun_anggaran_id', $ta?->id)
            ->when($status === 'diterima', fn ($q) => $q->where('rabs.status', 'diterima'))
            ->when($status === 'disetujui', fn ($q) => $q->whereIn('rabs.status', ['disetujui', 'diterima']))
            ->when($status === 'semua', fn ($q) => $q->where('rabs.status', '!=', 'draft'))
            ->when($status === 'termasuk_draft', fn ($q) => $q);

        $perUnit = Rab::query()->tap($filter)
            ->join('units', 'units.id', '=', 'rabs.unit_id')
            ->groupBy('units.id', 'units.kode', 'units.nama')
            ->orderBy('units.kode')
            ->get(['units.kode', 'units.nama', DB::raw('COUNT(*) as jumlah_rab'), DB::raw('SUM(rabs.total) as total')]);

        $statusUnit = Rab::where('tahun_anggaran_id', $ta?->id)
            ->join('units', 'units.id', '=', 'rabs.unit_id')
            ->groupBy('units.kode', 'rabs.status')
            ->get(['units.kode', 'rabs.status', DB::raw('COUNT(*) as n')])
            ->groupBy('kode')->map(fn ($g) => $g->pluck('n', 'status'));

        $perKomponen = Rab::query()->tap($filter)
            ->join('kode_anggarans as s', 's.id', '=', 'rabs.sub_komponen_id')
            ->join('kode_anggarans as k', 'k.id', '=', 's.parent_id')
            ->leftJoin('kode_anggarans as ro', 'ro.id', '=', 'k.parent_id')
            ->groupBy('k.id', 'k.kode', 'k.uraian', 'k.sifat', 'ro.kode', 'k.urutan')
            ->orderBy('k.urutan')
            ->get(['ro.kode as ro', 'k.kode', 'k.uraian', 'k.sifat', DB::raw('SUM(rabs.total) as total')]);

        $perAkun = RabRincian::query()
            ->join('rabs', 'rabs.id', '=', 'rab_rincians.rab_id')->tap($filter)
            ->join('akuns', 'akuns.id', '=', 'rab_rincians.akun_id')
            ->leftJoin('jenis_belanjas as jb', 'jb.id', '=', 'akuns.jenis_belanja_id')
            ->where('rab_rincians.jenis', 'akun')
            ->groupBy('akuns.kode', 'akuns.uraian', 'jb.nama', 'jb.urutan')
            ->orderBy('akuns.kode')
            ->get(['akuns.kode', 'akuns.uraian', 'jb.nama as jenis', 'jb.urutan', DB::raw('SUM(rab_rincians.jumlah) as total')]);

        return [
            'perUnit' => $perUnit->map(fn ($u) => ['kode' => $u->kode, 'nama' => $u->nama, 'jumlah_rab' => (int) $u->jumlah_rab, 'total' => (int) $u->total, 'status' => $statusUnit[$u->kode] ?? []])->values(),
            'perKomponen' => $perKomponen->map(fn ($k) => ['ro' => $k->ro, 'kode' => $k->kode, 'uraian' => $k->uraian, 'sifat' => $k->sifat, 'total' => (int) $k->total])->values(),
            'perAkun' => $perAkun->map(fn ($x) => ['kode' => $x->kode, 'uraian' => $x->uraian, 'jenis' => $x->jenis, 'urutan' => $x->urutan, 'total' => (int) $x->total])->values(),
            'perJenis' => $perAkun->groupBy('jenis')->map(fn ($g, $nama) => ['nama' => $nama ?: 'Lainnya', 'urutan' => $g->first()->urutan, 'total' => (int) $g->sum('total')])->sortBy('urutan')->values(),
        ];
    }

    public const STATUS_REKAP = [
        'semua' => 'Semua yang sudah diajukan',
        'disetujui' => 'Sudah disetujui atasan',
        'diterima' => 'Hanya yang diterima Umper',
        'termasuk_draft' => 'Termasuk draft',
    ];

    public function rekap(Request $request): Response
    {
        $ta = TahunAnggaran::current();
        $status = array_key_exists($request->input('status'), self::STATUS_REKAP) ? $request->input('status') : 'semua';

        return Inertia::render('Pemeriksaan/Rekap', ['ta' => $ta?->only('tahun'), 'status' => $status] + self::dataRekap($ta, $status));
    }

    public function aktivitas(Request $request): Response
    {
        $q = Aktivitas::with('user:id,name,role')
            ->when($request->q, fn ($x, $v) => $x->where('keterangan', 'like', "%{$v}%"))
            ->when($request->user, fn ($x, $v) => $x->where('user_id', $v))
            ->when($request->aksi, fn ($x, $v) => $x->where('aksi', $v))
            ->latest('id');

        return Inertia::render('Admin/Aktivitas', [
            'items' => $q->paginate(50)->withQueryString(),
            'filters' => $request->only('q', 'user', 'aksi'),
            'users' => \App\Models\User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
