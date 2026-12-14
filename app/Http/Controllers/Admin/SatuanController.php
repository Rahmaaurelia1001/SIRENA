<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Satuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SatuanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Referensi/Satuan', [
            'items' => Satuan::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Satuan::create($this->validated($request));

        return back()->with('success', 'Satuan ditambahkan.');
    }

    public function update(Request $request, Satuan $satuan): RedirectResponse
    {
        $satuan->update($this->validated($request, $satuan));

        return back()->with('success', 'Satuan disimpan.');
    }

    public function toggleActive(Satuan $satuan): RedirectResponse
    {
        $satuan->update(['is_active' => ! $satuan->is_active]);

        return back()->with('success', $satuan->is_active ? 'Satuan diaktifkan.' : 'Satuan dinonaktifkan.');
    }

    private function validated(Request $request, ?Satuan $satuan = null): array
    {
        $request->merge(['kode' => strtoupper(trim((string) $request->input('kode')))]);

        return $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('satuans', 'kode')->ignore($satuan)],
            'nama' => ['required', 'string', 'max:100'],
        ]);
    }
}
