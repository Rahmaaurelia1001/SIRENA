<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengaturanController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Pengaturan', ['isian' => Pengaturan::ISIAN, 'nilai' => Pengaturan::semua()]);
    }

    public function update(Request $request): RedirectResponse
    {
        Pengaturan::simpan($request->validate(array_fill_keys(array_keys(Pengaturan::ISIAN), ['nullable', 'string', 'max:255'])));

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
