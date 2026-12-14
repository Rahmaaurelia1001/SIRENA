<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisBelanja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JenisBelanjaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Referensi/JenisBelanja', [
            'items' => JenisBelanja::withCount('akuns')->orderBy('urutan')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        JenisBelanja::create($this->validated($request));

        return back()->with('success', 'Jenis belanja ditambahkan.');
    }

    public function update(Request $request, JenisBelanja $jenisBelanja): RedirectResponse
    {
        $jenisBelanja->update($this->validated($request, $jenisBelanja));

        return back()->with('success', 'Jenis belanja disimpan.');
    }

    public function destroy(JenisBelanja $jenisBelanja): RedirectResponse
    {
        if ($jenisBelanja->akuns()->exists()) {
            return back()->withErrors(['hapus' => 'Jenis belanja ini masih dipakai akun, pindahkan akunnya dulu.']);
        }

        $jenisBelanja->delete();

        return back()->with('success', 'Jenis belanja dihapus.');
    }

    private function validated(Request $request, ?JenisBelanja $item = null): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('jenis_belanjas', 'nama')->ignore($item)],
            'awalan' => ['required', 'regex:/^\d{1,6}$/', Rule::unique('jenis_belanjas', 'awalan')->ignore($item)],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ], ['awalan.regex' => 'Awalan berupa 1 sampai 6 digit angka, misalnya 52.']) + ['urutan' => 0];
    }
}
