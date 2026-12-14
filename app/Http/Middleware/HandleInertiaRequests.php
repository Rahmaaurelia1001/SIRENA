<?php

namespace App\Http\Middleware;

use App\Models\TahunAnggaran;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()
                    ? $request->user()->only(['id', 'name', 'email', 'nip', 'role', 'role_label', 'unit_id'])
                        + ['unit' => $request->user()->unit?->kode ?? $request->user()->unit?->nama]
                    : null,
            ],
            'tahunAnggaran' => fn () => $request->user() ? [
                'current' => TahunAnggaran::current(),
                'list' => TahunAnggaran::orderByDesc('tahun')->get(['id', 'tahun', 'status']),
            ] : null,
            'tahunDefault' => fn () => $request->user() ? null : TahunAnggaran::where('is_default', true)->value('tahun'),
            'notifikasi' => fn () => $request->user() ? app(\App\Services\Notifikasi::class)->untuk($request->user()) : null,
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
            ],
        ];
    }
}
