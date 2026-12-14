<?php

namespace App\Http\Controllers;

use App\Models\TahunAnggaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TahunAnggaranController extends Controller
{
    /** Semua pengguna: ganti TA yang sedang dilihat. */
    public function pilih(Request $request): RedirectResponse
    {
        $data = $request->validate(['tahun_anggaran_id' => ['required', 'exists:tahun_anggarans,id']]);
        $request->session()->put('tahun_anggaran_id', (int) $data['tahun_anggaran_id']);

        return back();
    }

    public function index(): Response
    {
        return Inertia::render('Admin/TahunAnggaran', [
            'items' => TahunAnggaran::orderByDesc('tahun')->get(),
            'statuses' => TahunAnggaran::STATUS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->simpan($request, new TahunAnggaran);

        return back()->with('success', 'Tahun anggaran ditambahkan.');
    }

    public function update(Request $request, TahunAnggaran $tahunAnggaran): RedirectResponse
    {
        $this->simpan($request, $tahunAnggaran);

        return back()->with('success', 'Tahun anggaran disimpan.');
    }

    private function simpan(Request $request, TahunAnggaran $ta): void
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100', Rule::unique('tahun_anggarans', 'tahun')->ignore($ta)],
            'status' => ['required', Rule::in(array_keys(TahunAnggaran::STATUS))],
            'batas_input' => ['nullable', 'date'],
            'is_default' => ['boolean'],
        ]);

        DB::transaction(function () use ($ta, $data) {
            if (! empty($data['is_default'])) {
                TahunAnggaran::where('id', '!=', $ta->id ?? 0)->update(['is_default' => false]);
            }
            $ta->fill($data)->save();
        });
    }
}
