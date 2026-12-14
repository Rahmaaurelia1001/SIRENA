<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function index(): Response
    {
        $induk = Unit::whereNull('parent_id')
            ->with([
                'users' => fn ($q) => $q->where('is_active', true)->select('id', 'name', 'role', 'unit_id'),
                'children' => fn ($q) => $q->orderBy('kode')->with([
                    'approverUnit:id,nama',
                    'users' => fn ($q) => $q->where('is_active', true)->select('id', 'name', 'role', 'unit_id'),
                ]),
            ])
            ->orderBy('id')
            ->get();

        return Inertia::render('Admin/Units/Index', ['induk' => $induk]);
    }
}
