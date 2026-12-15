<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\KodeAnggaran;
use App\Models\Kppn;
use App\Models\Rab;
use App\Models\RabRincian;
use App\Models\Satuan;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\RabCalculator;
use App\Services\RabWorkflow;
use App\Services\SalinRab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RabController extends Controller
{
    public function __construct(private RabCalculator $calc, private RabWorkflow $alur) {}

    /** Daftar sub komponen milik unit PIC beserta status RAB-nya. */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $ta = TahunAnggaran::current();

        $subs = KodeAnggaran::where('tahun_anggaran_id', $ta?->id)
            ->where('level', 'sub_komponen')
            ->where('is_active', true)
            ->when(! $user->isAdmin(), fn ($q) => $q->where('unit_id', $user->unit_id))
            ->when($user->isAdmin() && $request->unit, fn ($q) => $q->where('unit_id', $request->unit))
            ->with(['parent.parent', 'unit:id,kode'])
            ->orderBy('urutan')
            ->get();

        $rabs = Rab::where('tahun_anggaran_id', $ta?->id)->whereIn('sub_komponen_id', $subs->pluck('id'))->get()->keyBy('sub_komponen_id');

        return Inertia::render('Rab/Index', [
            'ta' => $ta?->only('id', 'tahun', 'status', 'status_label', 'batas_input'),
            'items' => $subs->map(fn ($s) => [
                'id' => $s->id,
                'kode' => $s->kode,
                'uraian' => $s->uraian,
                'satuan' => $s->satuan,
                'unit' => $s->unit?->kode,
                'komponen' => $s->parent ? ['kode' => $s->parent->kode, 'uraian' => $s->parent->uraian] : null,
                'ro' => $s->parent?->parent ? ['kode' => $s->parent->parent->kode, 'uraian' => $s->parent->parent->uraian] : null,
                'rab' => ($r = $rabs[$s->id] ?? null) ? ['id' => $r->id, 'status' => $r->status, 'status_label' => $r->status_label, 'total' => $r->total, 'updated_at' => $r->updated_at] : null,
                'buatan_pic' => (bool) $s->dibuat_oleh,
            ]),
            'statuses' => Rab::STATUS,
            // PIC boleh menambah sub komponen unitnya sendiri di bawah komponen mana pun.
            'komponens' => $user->role === User::ROLE_PIC && $ta ? $this->daftarKomponen($ta->id) : [],
            'satuans' => $user->role === User::ROLE_PIC ? Satuan::where('is_active', true)->orderBy('kode')->get(['kode', 'nama']) : [],
        ]);
    }

    private function daftarKomponen(int $taId): array
    {
        $komponens = KodeAnggaran::where('tahun_anggaran_id', $taId)->where('level', 'komponen')->where('is_active', true)
            ->with('parent:id,kode')->orderBy('urutan')->orderBy('id')->get(['id', 'parent_id', 'kode', 'uraian']);
        $kodeAnak = KodeAnggaran::whereIn('parent_id', $komponens->pluck('id'))->get(['parent_id', 'kode'])->groupBy('parent_id');

        return $komponens->map(fn ($k) => [
            'id' => $k->id,
            'ro' => $k->parent?->kode,
            'kode' => $k->kode,
            'uraian' => $k->uraian,
            'terpakai' => ($kodeAnak[$k->id] ?? collect())->pluck('kode')->values(),
        ])->all();
    }

    /** Buka (atau buat draft) RAB untuk sebuah sub komponen. */
    public function buka(Request $request, KodeAnggaran $sub): RedirectResponse
    {
        abort_unless($sub->level === 'sub_komponen', 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $sub->unit_id === $user->unit_id, 403);

        $rab = Rab::where('tahun_anggaran_id', $sub->tahun_anggaran_id)->where('sub_komponen_id', $sub->id)->first();
        if (! $rab) {
            abort_unless($user->role === User::ROLE_PIC, 403, 'Hanya PIC unit yang dapat membuat RAB.');
            $rab = Rab::create([
                'tahun_anggaran_id' => $sub->tahun_anggaran_id,
                'sub_komponen_id' => $sub->id,
                'unit_id' => $sub->unit_id,
                'satuan' => $sub->satuan,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);
        }

        return redirect()->route('rab.show', $rab);
    }

    public function show(Request $request, Rab $rab, SalinRab $salin): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $rab->unit_id === $user->unit_id || $this->alur->penyetuju($user, $rab) || $user->role === User::ROLE_PIMPINAN, 403);

        $rab->load(['subKomponen.parent.parent.parent.parent.parent', 'unit:id,kode,nama,parent_id,approver_unit_id', 'tahunAnggaran:id,tahun']);

        return Inertia::render('Rab/Show', [
            'rab' => $rab,
            'jalur' => collect($rab->subKomponen->jalur())->map(fn ($k) => ['level' => KodeAnggaran::LEVELS[$k->level], 'kode' => $k->kode, 'uraian' => $k->uraian]),
            'rows' => $rab->rincians()->with('akun:id,kode,uraian,jenis_belanja_id')->get(),
            'bisaEdit' => $this->bisaEdit($user, $rab),
            'aksi' => collect(array_keys(RabWorkflow::AKSI))->filter(fn ($a) => $this->alur->bisa($user, $rab, $a))->values(),
            'riwayat' => $rab->logs()->with('user:id,name,role')->get()->map(fn ($l) => [
                'id' => $l->id,
                'aksi' => RabWorkflow::AKSI[$l->aksi]['label'] ?? $l->aksi,
                'kode_aksi' => $l->aksi,
                'oleh' => $l->user?->name,
                'peran' => $l->user?->role_label,
                'catatan' => $l->catatan,
                'total' => $l->total,
                'waktu' => $l->created_at,
            ]),
            'catatans' => $rab->catatans()->with('user:id,name,role', 'penyelesai:id,name')->get()->map(fn ($c) => [
                'id' => $c->id, 'rab_rincian_id' => $c->rab_rincian_id, 'isi' => $c->isi, 'oleh' => $c->user?->name, 'peran' => $c->user?->role_label,
                'user_id' => $c->user_id, 'waktu' => $c->created_at, 'selesai' => (bool) $c->selesai_at, 'selesai_oleh' => $c->penyelesai?->name,
            ]),
            'bolehMencatat' => RabPendukungController::bolehMencatat($user, $rab, $this->alur),
            'lampirans' => $rab->lampirans()->with('user:id,name')->get()->map(fn ($l) => ['id' => $l->id, 'nama' => $l->nama, 'ukuran' => $l->ukuran, 'oleh' => $l->user?->name, 'waktu' => $l->created_at]),
            'bolehLampir' => ($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id && $rab->bisaDiedit()) || $user->isAdmin(),
            'salinTersedia' => $this->bisaEdit($user, $rab) && $user->role === User::ROLE_PIC && ! $rab->rincians()->exists()
                ? (fn ($s) => $s ? collect($s)->except('baris') : null)($salin->sumber($rab)) : null,
            'akuns' => Akun::where('is_active', true)->with('jenisBelanja:id,nama')->orderBy('kode')->get(['id', 'kode', 'uraian', 'jenis_belanja_id']),
            'satuans' => Satuan::where('is_active', true)->orderBy('kode')->pluck('kode'),
            'sumberDanas' => SumberDana::where('is_active', true)->orderByDesc('is_default')->orderBy('kode')->get(['id', 'kode', 'is_default']),
            'kppns' => Kppn::where('is_active', true)->orderByDesc('is_default')->get(['id', 'kode', 'nama', 'is_default']),
        ]);
    }

    public function update(Request $request, Rab $rab): RedirectResponse
    {
        $this->pastikanBisaEdit($request->user(), $rab);
        $rab->update($request->validate([
            'volume' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:30'],
        ]) + ['updated_by' => $request->user()->id]);

        return back()->with('success', 'Volume keluaran disimpan.');
    }

    public function tambahBaris(Request $request, Rab $rab): RedirectResponse
    {
        $this->pastikanBisaEdit($request->user(), $rab);
        $data = $this->validasiBaris($request, $rab);
        $data['urutan'] = (int) $rab->rincians()->max('urutan') + 1;
        $rab->rincians()->create($data);
        $this->selesai($request, $rab);

        return back()->with('success', 'Baris ditambahkan.');
    }

    public function ubahBaris(Request $request, Rab $rab, RabRincian $baris): RedirectResponse
    {
        abort_unless($baris->rab_id === $rab->id, 404);
        $this->pastikanBisaEdit($request->user(), $rab);
        $baris->update($this->validasiBaris($request, $rab, $baris));
        $this->selesai($request, $rab);

        return back()->with('success', 'Baris disimpan.');
    }

    public function hapusBaris(Request $request, Rab $rab, RabRincian $baris): RedirectResponse
    {
        abort_unless($baris->rab_id === $rab->id, 404);
        $this->pastikanBisaEdit($request->user(), $rab);
        $baris->delete();
        $this->selesai($request, $rab);

        return back()->with('success', 'Baris dihapus.');
    }

    private function validasiBaris(Request $request, Rab $rab, ?RabRincian $baris = null): array
    {
        $jenis = $baris?->jenis ?? $request->input('jenis');
        $induk = Rule::exists('rab_rincians', 'id')->where('rab_id', $rab->id);

        $rules = match ($jenis) {
            'akun' => [
                'akun_id' => ['required', Rule::exists('akuns', 'id')->where('is_active', true),
                    Rule::unique('rab_rincians', 'akun_id')->where('rab_id', $rab->id)->where('jenis', 'akun')->ignore($baris?->id)],
            ],
            'kelompok' => [
                'parent_id' => [$baris ? 'prohibited' : 'required', $induk->whereIn('jenis', ['akun', 'kelompok'])],
                'uraian' => ['required', 'string', 'max:255'],
            ],
            'item' => [
                'parent_id' => [$baris ? 'prohibited' : 'required', $induk->whereIn('jenis', ['akun', 'kelompok'])],
                'uraian' => ['required', 'string', 'max:255'],
                'f1_vol' => ['required', 'numeric', 'gt:0'],
                'f1_sat' => ['required', 'string', 'max:20'],
                'f2_vol' => ['nullable', 'numeric', 'gt:0', 'required_with:f2_sat'],
                'f2_sat' => ['nullable', 'string', 'max:20', 'required_with:f2_vol'],
                'f3_vol' => ['nullable', 'numeric', 'gt:0', 'required_with:f3_sat'],
                'f3_sat' => ['nullable', 'string', 'max:20', 'required_with:f3_vol'],
                'f4_vol' => ['nullable', 'numeric', 'gt:0', 'required_with:f4_sat'],
                'f4_sat' => ['nullable', 'string', 'max:20', 'required_with:f4_vol'],
                'satuan' => ['nullable', 'string', 'max:20'],
                'harga_satuan' => ['required', 'integer', 'min:0'],
                'sumber_dana_id' => ['required', Rule::exists('sumber_danas', 'id')],
                'kppn_id' => ['nullable', Rule::exists('kppns', 'id')],
                'peran' => ['nullable', 'in:utama,pendukung'],
                'catatan' => ['nullable', 'string', 'max:255'],
            ],
            default => abort(422, 'Jenis baris tidak dikenal.'),
        };

        $nama = ['uraian' => 'uraian', 'harga_satuan' => 'harga satuan', 'sumber_dana_id' => 'sumber dana', 'kppn_id' => 'KPPN', 'akun_id' => 'akun', 'peran' => 'utama/pendukung'];
        for ($i = 1; $i <= 4; $i++) {
            $nama["f{$i}_vol"] = "angka faktor {$i}";
            $nama["f{$i}_sat"] = "satuan faktor {$i}";
        }
        $data = $request->validate($rules + ($baris ? [] : ['jenis' => ['required']]), [], $nama);

        if ($jenis === 'item') {
            $data['satuan'] = ($data['satuan'] ?? null) ?: $this->satuanGabungan($data);
        }

        return $data;
    }

    /** Satuan hasil, mis. 9 ORG x 2 HR = OH (dibuat dari huruf awal tiap satuan). */
    private function satuanGabungan(array $d): string
    {
        $sat = array_values(array_filter([$d['f1_sat'] ?? null, $d['f2_sat'] ?? null, $d['f3_sat'] ?? null, $d['f4_sat'] ?? null]));

        return count($sat) === 1 ? $sat[0] : implode('', array_map(fn ($s) => strtoupper(mb_substr($s, 0, 1)), $sat));
    }

    private function selesai(Request $request, Rab $rab): void
    {
        $rab->updated_by = $request->user()->id;
        $this->calc->hitungUlang($rab);
    }

    private function bisaEdit(User $user, Rab $rab): bool
    {
        // PIC: RAB unitnya yang masih draft/dikembalikan. Admin Umper: koreksi saat pemeriksaan (sudah disetujui atasan).
        return ($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id && $rab->bisaDiedit())
            || ($user->isAdmin() && $rab->status === 'disetujui');
    }

    private function pastikanBisaEdit(User $user, Rab $rab): void
    {
        abort_unless($this->bisaEdit($user, $rab), 403, 'RAB ini tidak bisa diubah.');
    }
}
