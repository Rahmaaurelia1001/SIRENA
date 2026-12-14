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
use App\Services\RabWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EksporController extends Controller
{
    public function __construct(private Ekspor $ekspor, private RabWorkflow $alur) {}

    /** Halaman Laporan & Unduh. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $ta = TahunAnggaran::current();

        $rabs = Rab::where('tahun_anggaran_id', $ta?->id)
            ->whereIn('unit_id', $this->unitTerlihat($user) ?? Unit::pluck('id'))
            ->with(['subKomponen:id,kode,uraian,urutan', 'unit:id,kode'])
            ->get()->sortBy(fn ($r) => [$r->unit->kode, $r->subKomponen->urutan])->values()
            ->map(fn ($r) => ['id' => $r->id, 'unit' => $r->unit->kode, 'kode' => $r->subKomponen->kode, 'uraian' => $r->subKomponen->uraian, 'status_label' => $r->status_label, 'status' => $r->status, 'total' => $r->total]);

        return Inertia::render('Laporan/Index', [
            'ta' => $ta?->only('tahun'),
            'rabs' => $rabs,
            'versis' => PaguVersi::where('tahun_anggaran_id', $ta?->id)->orderBy('id')->get(['id', 'tahap', 'label', 'status']),
            'bisaRekap' => $user->isAdmin() || $user->role === User::ROLE_PIMPINAN,
            'statusRekap' => PemeriksaanController::STATUS_REKAP,
        ]);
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
                $baris[] = ['row' => $x, 'depth' => $depth, 'faktor' => $faktor, 'no' => $x->jenis === 'item' ? ++$no : null];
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
