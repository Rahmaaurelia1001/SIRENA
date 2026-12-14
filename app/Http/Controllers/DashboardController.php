<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user()->load('unit.parent');

        $stats = null;
        if ($user->isAdmin()) {
            $stats = [
                'pengguna' => User::where('is_active', true)->count(),
                'unit' => Unit::where('jenis', 'unit')->count(),
                'akun' => Akun::where('is_active', true)->count(),
            ];
        }

        // Untuk Kabid/Kabag: unit-unit yang RAB-nya ia setujui.
        $unitBinaan = [];
        if ($user->hasRole(User::ROLE_KABID) && $user->unit_id) {
            $unitBinaan = Unit::where('jenis', 'unit')
                ->where(fn ($q) => $q->where('approver_unit_id', $user->unit_id)
                    ->orWhere(fn ($q) => $q->whereNull('approver_unit_id')->where('parent_id', $user->unit_id)))
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama']);
        }

        return Inertia::render('Dashboard', [
            'unit' => $user->unit ? [
                'label' => $user->unit->label(),
                'induk' => $user->unit->parent?->nama,
            ] : null,
            'stats' => $stats,
            'unitBinaan' => $unitBinaan,
        ]);
    }
}
