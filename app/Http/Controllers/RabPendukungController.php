<?php

namespace App\Http\Controllers;

use App\Models\Aktivitas;
use App\Models\Rab;
use App\Models\RabCatatan;
use App\Models\RabLampiran;
use App\Models\User;
use App\Services\Notifikasi;
use App\Services\RabWorkflow;
use App\Services\SalinRab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Catatan per item, lampiran, salin tahun lalu, dan notifikasi. */
class RabPendukungController extends Controller
{
    public function __construct(private RabWorkflow $alur) {}

    // ---------- Catatan pemeriksa (F-12) ----------

    /** Kabid/Kabag penyetuju dan Admin Umper boleh memberi catatan. */
    public static function bolehMencatat(User $user, Rab $rab, RabWorkflow $alur): bool
    {
        return $user->isAdmin() || $alur->penyetuju($user, $rab);
    }

    public function catatanStore(Request $request, Rab $rab): RedirectResponse
    {
        abort_unless(self::bolehMencatat($request->user(), $rab, $this->alur), 403);
        $data = $request->validate([
            'rab_rincian_id' => ['nullable', Rule::exists('rab_rincians', 'id')->where('rab_id', $rab->id)],
            'isi' => ['required', 'string', 'max:2000'],
        ]);
        $c = $rab->catatans()->create($data + ['user_id' => $request->user()->id]);
        $rab->loadMissing('unit', 'subKomponen');
        Aktivitas::catat('catatan', 'Memberi catatan pada RAB '.$rab->unit->kode.' '.$rab->subKomponen->kode.($c->rincian ? ' baris "'.$c->rincian->uraian.'"' : '').': '.$c->isi, $rab, [], $rab->id);

        return back()->with('success', 'Catatan disimpan.');
    }

    /** PIC menandai catatan sudah ditindaklanjuti (atau membukanya lagi). */
    public function catatanSelesai(Request $request, Rab $rab, RabCatatan $catatan): RedirectResponse
    {
        abort_unless($catatan->rab_id === $rab->id, 404);
        $user = $request->user();
        abort_unless(($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id) || self::bolehMencatat($user, $rab, $this->alur), 403);
        $catatan->update($catatan->selesai_at ? ['selesai_at' => null, 'selesai_oleh' => null] : ['selesai_at' => now(), 'selesai_oleh' => $user->id]);

        return back();
    }

    public function catatanHapus(Request $request, Rab $rab, RabCatatan $catatan): RedirectResponse
    {
        abort_unless($catatan->rab_id === $rab->id && ($catatan->user_id === $request->user()->id || $request->user()->isAdmin()), 403);
        $catatan->delete();

        return back()->with('success', 'Catatan dihapus.');
    }

    // ---------- Lampiran (F-11) ----------

    public function lampiranStore(Request $request, Rab $rab): RedirectResponse
    {
        $user = $request->user();
        abort_unless(($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id && $rab->bisaDiedit()) || $user->isAdmin(), 403, 'Lampiran hanya bisa ditambah saat RAB bisa diedit.');
        $request->validate([
            'berkas' => ['required', 'array', 'max:10'],
            'berkas.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,zip'],
        ], ['berkas.*.max' => 'Ukuran tiap berkas maksimal 10 MB.', 'berkas.*.mimes' => 'Jenis berkas yang diterima: PDF, Word, Excel, PowerPoint, gambar, atau ZIP.']);

        $rab->loadMissing('unit', 'subKomponen');
        foreach ($request->file('berkas') as $f) {
            $l = $rab->lampirans()->create([
                'user_id' => $user->id,
                'nama' => mb_substr($f->getClientOriginalName(), 0, 250),
                'path' => $f->store('lampiran/'.$rab->id, 'local'),
                'ukuran' => $f->getSize(),
                'mime' => $f->getClientMimeType(),
            ]);
            Aktivitas::catat('lampiran', 'Melampirkan "'.$l->nama.'" pada RAB '.$rab->unit->kode.' '.$rab->subKomponen->kode, $rab, [], $rab->id);
        }

        return back()->with('success', 'Lampiran diunggah.');
    }

    public function lampiranUnduh(Request $request, Rab $rab, RabLampiran $lampiran)
    {
        abort_unless($lampiran->rab_id === $rab->id, 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $user->role === User::ROLE_PIMPINAN || $rab->unit_id === $user->unit_id || $this->alur->penyetuju($user, $rab), 403);

        return \Illuminate\Support\Facades\Storage::disk('local')->download($lampiran->path, $lampiran->nama);
    }

    public function lampiranHapus(Request $request, Rab $rab, RabLampiran $lampiran): RedirectResponse
    {
        abort_unless($lampiran->rab_id === $rab->id, 404);
        $user = $request->user();
        abort_unless(($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id && $rab->bisaDiedit()) || $user->isAdmin(), 403);
        $lampiran->delete();
        $rab->loadMissing('unit', 'subKomponen');
        Aktivitas::catat('hapus', 'Menghapus lampiran "'.$lampiran->nama.'" dari RAB '.$rab->unit->kode.' '.$rab->subKomponen->kode, $rab, [], $rab->id);

        return back()->with('success', 'Lampiran dihapus.');
    }

    // ---------- Salin tahun lalu (F-10) ----------

    public function salin(Request $request, Rab $rab, SalinRab $salin): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->role === User::ROLE_PIC && $user->unit_id === $rab->unit_id && $rab->bisaDiedit(), 403);
        $src = $salin->salin($rab, $user->id);

        return back()->with('success', "{$src['item']} item disalin dari {$src['label']}. Periksa dan sesuaikan harganya.");
    }

    // ---------- Notifikasi (F-13) ----------

    public function notifikasiBaca(Request $request, Notifikasi $n)
    {
        $n->tandaiDibaca($request->user());

        return back();
    }
}
