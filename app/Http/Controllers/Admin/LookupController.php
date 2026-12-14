<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kppn;
use App\Models\SumberDana;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Referensi sederhana kode + nama (sumber dana, KPPN). */
class LookupController extends Controller
{
    private const JENIS = [
        'sumber-dana' => ['model' => SumberDana::class, 'judul' => 'Sumber Dana', 'contoh' => 'RM', 'default' => true],
        'kppn' => ['model' => Kppn::class, 'judul' => 'KPPN', 'contoh' => '023', 'default' => true],
    ];

    public function index(string $jenis): Response
    {
        $cfg = $this->cfg($jenis);

        return Inertia::render('Admin/Referensi/Lookup', [
            'jenis' => $jenis,
            'judul' => $cfg['judul'],
            'contoh' => $cfg['contoh'],
            'punyaDefault' => $cfg['default'] ?? false,
            'items' => $cfg['model']::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request, string $jenis): RedirectResponse
    {
        $cfg = $this->cfg($jenis);
        $this->simpan($request, $cfg, new $cfg['model']);

        return back()->with('success', $cfg['judul'].' ditambahkan.');
    }

    public function update(Request $request, string $jenis, int $id): RedirectResponse
    {
        $cfg = $this->cfg($jenis);
        $this->simpan($request, $cfg, $cfg['model']::findOrFail($id));

        return back()->with('success', $cfg['judul'].' disimpan.');
    }

    public function toggleActive(string $jenis, int $id): RedirectResponse
    {
        $item = $this->cfg($jenis)['model']::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        return back()->with('success', $item->is_active ? 'Diaktifkan.' : 'Dinonaktifkan.');
    }

    private function simpan(Request $request, array $cfg, $item): void
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique($item->getTable(), 'kode')->ignore($item->id)],
            'nama' => ['required', 'string', 'max:100'],
            'is_default' => ['boolean'],
        ]);

        if (empty($cfg['default'])) {
            unset($data['is_default']);
        } elseif (! empty($data['is_default'])) {
            $cfg['model']::where('id', '!=', $item->id ?? 0)->update(['is_default' => false]);
        }

        $item->fill($data)->save();
    }

    private function cfg(string $jenis): array
    {
        abort_unless(isset(self::JENIS[$jenis]), 404);

        return self::JENIS[$jenis];
    }
}
