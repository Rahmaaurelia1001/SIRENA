<?php

namespace Database\Seeders;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([UnitSeeder::class, AkunSeeder::class, SatuanSeeder::class, TahunAnggaranSeeder::class, SumberDanaKppnSeeder::class, PengaturanSeeder::class]);

        // Akun Admin Umper awal; email dan kata sandi diatur di .env.
        $password = env('SEED_PASSWORD', 'password');
        $umper = Unit::where('kode', 'UMUM 3')->first();

        User::firstOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@sirena.test')],
            ['name' => 'Admin Umper', 'role' => User::ROLE_ADMIN, 'unit_id' => $umper?->id, 'is_active' => true, 'password' => $password],
        );

        // Akun contoh untuk uji coba di laptop: satu PIC per unit, satu Kabid/Kabag per bidang/bagian.
        if (app()->environment('local')) {
            foreach (Unit::where('jenis', 'unit')->get() as $unit) {
                $slug = strtolower(str_replace(' ', '', $unit->kode));
                User::firstOrCreate(
                    ['email' => "pic.{$slug}@sirena.test"],
                    ['name' => "PIC {$unit->kode}", 'role' => User::ROLE_PIC, 'unit_id' => $unit->id, 'is_active' => true, 'password' => $password],
                );
            }

            $kabid = [
                'Bidang Struktural & Fungsional' => 'kabid.sf',
                'Bidang Manajerial' => 'kabid.mjr',
                'Bidang Perencanaan' => 'kabid.ren',
                'Bagian Umum' => 'kabag.umum',
            ];
            foreach ($kabid as $nama => $prefix) {
                $unit = Unit::where('nama', $nama)->whereNull('parent_id')->first();
                User::firstOrCreate(
                    ['email' => "{$prefix}@sirena.test"],
                    ['name' => ($unit->jenis === 'bagian' ? 'Kabag ' : 'Kabid ').str_replace(['Bidang ', 'Bagian '], '', $nama), 'role' => User::ROLE_KABID, 'unit_id' => $unit->id, 'is_active' => true, 'password' => $password],
                );
            }

            User::firstOrCreate(
                ['email' => 'kapus@sirena.test'],
                ['name' => 'Kapus (Pimpinan)', 'role' => User::ROLE_PIMPINAN, 'is_active' => true, 'password' => $password],
            );
        }
    }
}
