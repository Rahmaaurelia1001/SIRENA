<?php

namespace App\Http\Controllers;

use App\Models\KodeAnggaran;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\Ekspor;
use App\Services\Laporan\LaporanBuilder;
use App\Services\Laporan\LaporanData;
use App\Services\Laporan\Penulis;
use App\Services\RabWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EksporController extends Controller
{
    public function __construct(private Ekspor $ekspor, private RabWorkflow $alur) {}

    /** Halaman Laporan & Unduh: pilih laporan, sumber, filter, dan format. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $ta = TahunAnggaran::current();
        $d = new LaporanData($ta);
        $terlihat = $this->unitTerlihat($user);

        $units = Unit::where('jenis', 'unit')->when($terlihat !== null, fn ($q) => $q->whereIn('id', $terlihat))->orderBy('kode')->get(['id', 'kode', 'nama', 'parent_id']);
        $bidang = Unit::whereIn('id', $units->pluck('parent_id')->filter())->orderBy('nama')->get(['id', 'nama']);

        $rabs = Rab::where('tahun_anggaran_id', $ta?->id)
            ->whereIn('unit_id', $terlihat ?? Unit::pluck('id'))
            ->with(['subKomponen:id,kode,uraian,urutan', 'unit:id,kode'])
            ->get()->sortBy(fn ($r) => [$r->unit->kode, $r->subKomponen->urutan])->values()
            ->map(fn ($r) => ['id' => $r->id, 'unit' => $r->unit->kode, 'kode' => $r->subKomponen->kode, 'uraian' => $r->subKomponen->uraian, 'status_label' => $r->status_label, 'status' => $r->status, 'total' => $r->total]);

        return Inertia::render('Laporan/Index', [
            'ta' => $ta?->only('tahun'),
            'jenisLaporan' => LaporanBuilder::JENIS,
            'levelList' => LaporanBuilder::LEVEL,
            'sumberList' => $d->sumberList(),
            'units' => $units,
            'bidang' => $bidang,
            'kode' => $d->kode->whereIn('level', ['program', 'kegiatan', 'kro', 'ro', 'komponen', 'sub_komponen'])
                ->when($terlihat !== null, fn ($c) => $c->filter(fn ($k) => $k->level !== 'sub_komponen' || in_array($k->unit_id, $terlihat)))
                ->sortBy('urutan')->map(fn ($k) => ['id' => $k->id, 'parent_id' => $k->parent_id, 'level' => $k->level, 'kode' => $k->kode, 'uraian' => $k->uraian])->values(),
            'akuns' => $d->akun->where('is_active', true)->sortBy('kode')->map(fn ($a) => ['id' => $a->id, 'kode' => $a->kode, 'uraian' => $a->uraian])->values(),
            'jenisBelanja' => $d->jenis->map(fn ($j) => ['id' => $j->id, 'nama' => $j->nama])->values(),
            'sumberDana' => $d->sd->map(fn ($k, $id) => ['id' => $id, 'kode' => $k])->values(),
            'rabs' => $rabs,
            'semuaUnit' => $terlihat === null,
        ]);
    }

    private function laporanDari(Request $request): array
    {
        $v = $request->validate([
            'jenis' => ['required', 'in:'.implode(',', array_keys(LaporanBuilder::JENIS))],
            'sumber' => ['required', 'string', 'max:30'],
            'unit' => ['array'], 'unit.*' => ['integer'],
            'bidang' => ['nullable', 'integer'],
            'kode' => ['nullable', 'integer'],
            'akun' => ['array'], 'akun.*' => ['integer'],
            'jenis_belanja' => ['array'], 'jenis_belanja.*' => ['integer'],
            'sd' => ['array'], 'sd.*' => ['integer'],
            'level' => ['nullable', 'in:'.implode(',', array_keys(LaporanBuilder::LEVEL))],
        ]);
        $ta = TahunAnggaran::current();
        $d = new LaporanData($ta);
        $f = ['unit' => $v['unit'] ?? [], 'bidang' => $v['bidang'] ?? null, 'kode' => $v['kode'] ?? null, 'akun' => $v['akun'] ?? [], 'jenis' => $v['jenis_belanja'] ?? [], 'sd' => $v['sd'] ?? [], 'level' => $v['level'] ?? 'item'];
        $terlihat = $this->unitTerlihat($request->user());

        return [$d, $v['jenis'], $v['sumber'], $f, $terlihat, $ta];
    }

    /** Ringkasan cepat hasil filter sebelum diunduh. */
    public function pratinjau(Request $request)
    {
        [$d, $jenis, $sumber, $f, $terlihat] = $this->laporanDari($request);
        $items = in_array($jenis, ['perbandingan', 'semua_tahap'], true) ? collect() : $d->items($sumber, $f, $terlihat);

        return response()->json([
            'item' => $items->count(),
            'total' => $items->sum('jumlah'),
            'unit' => $items->pluck('unit_id')->unique()->count(),
            'subKomponen' => $items->pluck('sub_komponen_id')->unique()->count(),
            'perJenis' => $items->groupBy('jenis_belanja_id')->map(fn ($g, $id) => ['nama' => $d->jenis[$id]->nama ?? 'Lainnya', 'total' => $g->sum('jumlah')])->values(),
            'keterangan' => $d->keterangan($sumber, $f),
        ]);
    }

    public function unduh(Request $request)
    {
        [$d, $jenis, $sumber, $f, $terlihat, $ta] = $this->laporanDari($request);
        $format = $request->input('format') === 'pdf' ? 'pdf' : 'excel';
        $tabel = (new LaporanBuilder($d))->susun($jenis, $sumber, $f, $terlihat);
        $nama = LaporanBuilder::JENIS[$jenis].' TA '.$ta->tahun;

        \App\Models\Aktivitas::catat('unduh', "Mengunduh {$nama} ({$format}) · ".implode(' · ', $d->keterangan($sumber, $f)));

        return $format === 'pdf' ? app(Penulis::class)->pdf($tabel, $nama) : app(Penulis::class)->excel($tabel, $nama);
    }

    public function rabExcel(Request $request, Rab $rab)
    {
        $this->bolehLihat($request->user(), $rab);

        return $this->ekspor->unduh($this->ekspor->rab($rab), $this->namaRab($rab));
    }

    public function rabPdf(Request $request, Rab $rab)
    {
        $this->bolehLihat($request->user(), $rab);
        $rab->load(['subKomponen', 'unit', 'tahunAnggaran']);

        $rows = $rab->rincians()->with('akun')->get();
        $anak = $rows->groupBy(fn ($x) => $x->parent_id ?? 0);
        $baris = [];
        $no = 0;
        $walk = function ($pid, $depth) use (&$walk, $anak, &$baris, &$no) {
            foreach ($anak[$pid] ?? [] as $x) {
                $faktor = collect([1, 2, 3, 4])->filter(fn ($i) => $x->{"f{$i}_vol"})
                    ->map(fn ($i) => rtrim(rtrim(number_format($x->{"f{$i}_vol"}, 2, ',', '.'), '0'), ',').' '.$x->{"f{$i}_sat"})->implode(' x ');
                $f = collect([1, 2, 3, 4])->filter(fn ($i) => $x->{"f{$i}_vol"})
                    ->map(fn ($i) => [rtrim(rtrim(number_format($x->{"f{$i}_vol"}, 2, ',', '.'), '0'), ','), $x->{"f{$i}_sat"}])->values()->all();
                $baris[] = ['row' => $x, 'depth' => $depth, 'faktor' => $faktor, 'f' => $f, 'no' => $x->jenis === 'item' ? ++$no : null];
                $walk($x->id, $depth + 1);
            }
        };
        $walk(0, 0);

        $logSetuju = $rab->logs()->where('aksi', 'setujui')->with('user')->first();
        $logAju = $rab->logs()->where('aksi', 'ajukan')->with('user')->first();

        $pdf = Pdf::loadView('pdf.rab', [
            'rab' => $rab,
            'jalur' => $rab->subKomponen->jalur(),
            'levels' => KodeAnggaran::LEVELS,
            'baris' => $baris,
            'nf' => max(1, collect($baris)->max(fn ($b) => count($b['f']))),
            'sd' => SumberDana::pluck('kode', 'id'),
            'pic' => $logAju?->user ?? User::find($rab->created_by),
            'penyetuju' => $logSetuju?->user,
            'penyetujuWaktu' => $logSetuju?->created_at?->translatedFormat('d F Y'),
        ])->setPaper('a4', 'landscape')->setOption('isFontSubsettingEnabled', true);

        return $pdf->download($this->namaRab($rab).'.pdf');
    }

    public function paguExcel(Request $request, PaguVersi $versi)
    {
        $unitIds = $this->unitTerlihat($request->user());
        $nama = "Pagu {$versi->tahap_label} {$versi->label} TA ".$versi->tahunAnggaran->tahun;

        return $this->ekspor->unduh($this->ekspor->pagu($versi, $unitIds), $nama);
    }

    public function rekapExcel(Request $request)
    {
        abort_unless($request->user()->isAdmin() || $request->user()->role === User::ROLE_PIMPINAN, 403);
        $ta = TahunAnggaran::current();
        $status = array_key_exists($request->input('status'), PemeriksaanController::STATUS_REKAP) ? $request->input('status') : 'semua';

        return $this->ekspor->unduh(
            $this->ekspor->rekap(PemeriksaanController::dataRekap($ta, $status), $ta->tahun, PemeriksaanController::STATUS_REKAP[$status]),
            "Rekap Usulan TA {$ta->tahun}"
        );
    }

    /** null = semua unit. */
    private function unitTerlihat(User $user): ?array
    {
        return match (true) {
            $user->isAdmin(), $user->role === User::ROLE_PIMPINAN => null,
            $user->role === User::ROLE_KABID => Unit::binaan($user->unit_id)->pluck('id')->all(),
            default => [$user->unit_id],
        };
    }

    private function bolehLihat(User $user, Rab $rab): void
    {
        abort_unless($user->isAdmin() || $user->role === User::ROLE_PIMPINAN || $rab->unit_id === $user->unit_id || $this->alur->penyetuju($user, $rab), 403);
    }

    private function namaRab(Rab $rab): string
    {
        $rab->loadMissing(['subKomponen', 'unit', 'tahunAnggaran']);

        return "RAB {$rab->unit->kode} {$rab->subKomponen->kode} ".mb_substr($rab->subKomponen->uraian, 0, 50)." TA {$rab->tahunAnggaran->tahun}";
    }
}
