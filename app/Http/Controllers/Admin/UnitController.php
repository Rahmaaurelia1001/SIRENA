<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public const JENIS = [
        'bidang' => 'Bidang',
        'bagian' => 'Bagian',
        'kelompok' => 'Kelompok',
        'unit' => 'Unit kerja (pengusul RAB)',
    ];

    public function index(): Response
    {
        $userCols = fn ($q) => $q->where('is_active', true)->select('id', 'name', 'role', 'unit_id');

        $induk = Unit::whereNull('parent_id')
            ->with([
                'users' => $userCols,
                'children' => fn ($q) => $q->orderBy('kode')->with(['approverUnit:id,nama', 'users' => $userCols]),
            ])
            ->orderBy('id')
            ->get();

        return Inertia::render('Admin/Referensi/Units', [
            'induk' => $induk,
            'jenis' => self::JENIS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Unit::create($this->validated($request));

        return back()->with('success', 'Unit ditambahkan.');
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $unit->update($this->validated($request, $unit));

        return back()->with('success', 'Unit disimpan.');
    }

    public function toggleActive(Unit $unit): RedirectResponse
    {
        $unit->update(['is_active' => ! $unit->is_active]);

        return back()->with('success', $unit->is_active ? 'Unit diaktifkan.' : 'Unit dinonaktifkan.');
    }

    private function validated(Request $request, ?Unit $unit = null): array
    {
        $isUnit = $request->input('jenis') === 'unit';
        $indukRule = Rule::exists('units', 'id')->whereNot('jenis', 'unit');

        $data = $request->validate([
            'kode' => [$isUnit ? 'required' : 'nullable', 'string', 'max:20', Rule::unique('units', 'kode')->ignore($unit)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(array_keys(self::JENIS))],
            'parent_id' => [$isUnit ? 'required' : 'prohibited', 'nullable', $indukRule],
            'approver_unit_id' => ['nullable', $indukRule],
        ], [
            'parent_id.required' => 'Pilih bidang/bagian induk unit ini.',
            'parent_id.prohibited' => 'Bidang/bagian/kelompok tidak punya induk.',
        ]);

        if (! $isUnit) {
            $data['parent_id'] = null;
            $data['approver_unit_id'] = null;
        }

        return $data;
    }
}
