<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use App\Models\JenisBelanja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AkunController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Referensi/Akun', [
            'akuns' => Akun::with('jenisBelanja:id,nama')->orderBy('kode')->get(),
            'jenisBelanja' => JenisBelanja::orderBy('urutan')->get(['id', 'nama', 'awalan']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Akun::create($this->validated($request));

        return back()->with('success', 'Akun ditambahkan.');
    }

    public function update(Request $request, Akun $akun): RedirectResponse
    {
        $akun->update($this->validated($request, $akun));

        return back()->with('success', 'Akun disimpan.');
    }

    public function toggleActive(Akun $akun): RedirectResponse
    {
        $akun->update(['is_active' => ! $akun->is_active]);

        return back()->with('success', $akun->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    private function validated(Request $request, ?Akun $akun = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'digits:6', Rule::unique('akuns', 'kode')->ignore($akun)],
            'uraian' => ['required', 'string', 'max:255'],
            'jenis_belanja_id' => ['nullable', 'exists:jenis_belanjas,id'],
        ], ['kode.digits' => 'Kode akun harus 6 digit angka.']);

        // Jika jenis belanja tidak dipilih, ikuti awalan kode akun.
        $data['jenis_belanja_id'] ??= JenisBelanja::untukKode($data['kode'])?->id;

        return $data;
    }
}
