<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::with('unit:id,kode,nama')
            ->when($request->string('q')->toString(), function ($q, $term) {
                $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('nip', 'like', "%{$term}%"));
            })
            ->when($request->string('role')->toString(), fn ($q, $role) => $q->where('role', $role))
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'pimpinan' THEN 2 WHEN 'kabid' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get(['id', 'name', 'nip', 'email', 'role', 'unit_id', 'is_active']);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'units' => $this->unitOptions(),
            'roles' => User::ROLES,
            'filters' => $request->only('q', 'role'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        User::create($data);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Admin tidak boleh menurunkan perannya sendiri, supaya selalu ada admin.
        if ($user->is($request->user()) && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'Anda tidak bisa mengubah peran akun Anda sendiri.']);
        }

        $user->update($data);

        return back()->with('success', 'Data pengguna disimpan.');
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['status' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $role = $request->input('role');

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'unit_id' => [
                // PIC wajib unit kerja; Kabid/Kabag wajib bidang/bagian yang dipimpin.
                Rule::requiredIf(in_array($role, [User::ROLE_PIC, User::ROLE_KABID], true)),
                'nullable',
                Rule::exists('units', 'id')->where(function ($q) use ($role) {
                    if ($role === User::ROLE_PIC) {
                        $q->where('jenis', 'unit');
                    } elseif ($role === User::ROLE_KABID) {
                        $q->where('jenis', '<>', 'unit');
                    }
                }),
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
        ], [
            'unit_id.required' => 'Pilih unit untuk peran ini.',
            'unit_id.exists' => 'Unit tidak sesuai dengan peran. PIC memilih unit kerja, Kabid/Kabag memilih bidang/bagian.',
        ]);
    }

    private function unitOptions()
    {
        return Unit::where('is_active', true)
            ->orderByRaw("CASE WHEN jenis = 'unit' THEN 1 ELSE 0 END")
            ->orderBy('id')
            ->get(['id', 'kode', 'nama', 'jenis']);
    }
}
