<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Akun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AkunController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Akun/Index', [
            'akuns' => Akun::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'digits:6', 'unique:akuns,kode'],
            'uraian' => ['required', 'string', 'max:255'],
        ], ['kode.digits' => 'Kode akun harus 6 digit angka.']);

        Akun::create($data + ['jenis_belanja' => Akun::jenisDariKode($data['kode'])]);

        return back()->with('success', 'Akun ditambahkan.');
    }
}
