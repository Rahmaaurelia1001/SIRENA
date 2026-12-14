<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aktivitas;
use App\Models\KodeAnggaran;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Services\LonglistImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KodeAnggaranController extends Controller
{
    public function index(): Response
    {
        $ta = TahunAnggaran::current();

        return Inertia::render('Admin/Referensi/KodeAnggaran', [
            'ta' => $ta?->only('id', 'tahun'),
            'items' => $ta ? KodeAnggaran::where('tahun_anggaran_id', $ta->id)
                ->with('unit:id,kode')
                ->orderBy('urutan')->orderBy('id')
                ->get(['id', 'parent_id', 'level', 'kode', 'uraian', 'satuan', 'unit_id', 'sifat', 'is_active']) : [],
            'levels' => KodeAnggaran::LEVELS,
            'units' => Unit::where('jenis', 'unit')->where('is_active', true)->orderBy('kode')->get(['id', 'kode', 'nama']),
            'satuans' => Satuan::where('is_active', true)->orderBy('kode')->pluck('kode'),
            'impor' => session('impor'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $ta = TahunAnggaran::current();
        $data = $this->validated($request);
        $parent = $data['parent_id'] ? KodeAnggaran::findOrFail($data['parent_id']) : null;
        $data['level'] = KodeAnggaran::levelSesudah($parent?->level);
        abort_if($data['level'] === null, 422, 'Sub Komponen tidak bisa punya anak.');

        KodeAnggaran::create($data + [
            'tahun_anggaran_id' => $ta->id,
            'urutan' => (int) KodeAnggaran::where('tahun_anggaran_id', $ta->id)->max('urutan') + 1,
        ]);

        return back()->with('success', 'Kode ditambahkan.');
    }

    public function update(Request $request, KodeAnggaran $kode): RedirectResponse
    {
        $data = $this->validated($request);
        unset($data['parent_id']);
        $kode->update($data);

        return back()->with('success', 'Kode disimpan.');
    }

    public function toggleActive(KodeAnggaran $kode): RedirectResponse
    {
        $kode->update(['is_active' => ! $kode->is_active]);

        return back()->with('success', $kode->is_active ? 'Kode diaktifkan.' : 'Kode dinonaktifkan.');
    }

    /** Langkah 1 impor: unggah file, baca daftar sheet. */
    public function cekImpor(Request $request, LonglistImporter $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480']], ['file.mimes' => 'File harus Excel (.xlsx/.xls).']);

        $token = Str::random(16);
        $path = $request->file('file')->storeAs('impor', $token.'.'.$request->file('file')->getClientOriginalExtension(), 'local');

        return back()->with('impor', [
            'token' => $token,
            'path' => $path,
            'nama' => $request->file('file')->getClientOriginalName(),
            'sheets' => $importer->daftarSheet(Storage::disk('local')->path($path)),
        ]);
    }

    /** Langkah 2 impor: jalankan untuk sheet terpilih ke TA yang sedang dibuka. */
    public function impor(Request $request, LonglistImporter $importer): RedirectResponse
    {
        $data = $request->validate([
            'path' => ['required', 'string', 'regex:/^impor\/[A-Za-z0-9]{16}\.xlsx?$/'],
            'sheet' => ['required', 'string'],
        ]);
        $full = Storage::disk('local')->path($data['path']);
        abort_unless(is_file($full), 404);

        @ini_set('memory_limit', '1024M');
        $ta = TahunAnggaran::current();
        $hasil = KodeAnggaran::withoutEvents(fn () => $importer->impor($full, $data['sheet'], $ta));
        Aktivitas::catat('impor', "Mengimpor kode anggaran TA {$ta->tahun} dari {$request->input('nama', 'Excel')} ({$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui)");
        Storage::disk('local')->delete($data['path']);

        return back()->with('success', "Impor selesai: {$hasil['baru']} kode baru, {$hasil['diperbarui']} diperbarui, {$hasil['sub_komponen']} sub komponen.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'parent_id' => ['nullable', 'exists:kode_anggarans,id'],
            'kode' => ['required', 'string', 'max:30'],
            'uraian' => ['required', 'string', 'max:255'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'unit_id' => ['nullable', Rule::exists('units', 'id')->where('jenis', 'unit')],
            'sifat' => ['nullable', Rule::in(['operasional', 'non_operasional'])],
        ]);
    }
}
