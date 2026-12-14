<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\JenisBelanja;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferensiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_reference_pages_open_for_admin_only(): void
    {
        $admin = $this->admin();
        foreach (['unit', 'akun', 'jenis-belanja', 'satuan'] as $page) {
            $this->actingAs($admin)->get("/admin/referensi/{$page}")->assertOk();
        }
        $this->actingAs(User::factory()->create())->get('/admin/referensi/akun')->assertForbidden();
    }

    public function test_new_akun_follows_jenis_belanja_prefix_from_table(): void
    {
        $admin = $this->admin();
        // Admin mengubah awalan; akun baru mengikuti data, bukan kode program.
        $jenis = JenisBelanja::create(['nama' => 'Bantuan Sosial', 'awalan' => '57']);

        $this->actingAs($admin)->post('/admin/referensi/akun', ['kode' => '571111', 'uraian' => 'Belanja Bansos'])
            ->assertSessionHasNoErrors();
        $this->assertSame($jenis->id, Akun::where('kode', '571111')->value('jenis_belanja_id'));

        $barang = JenisBelanja::where('awalan', '52')->first();
        $this->actingAs($admin)->post('/admin/referensi/akun', ['kode' => '529999', 'uraian' => 'Uji']);
        $this->assertSame($barang->id, Akun::where('kode', '529999')->value('jenis_belanja_id'));
    }

    public function test_admin_can_edit_and_deactivate_akun(): void
    {
        $admin = $this->admin();
        $akun = Akun::create(['kode' => '522121', 'uraian' => 'Salah', 'jenis_belanja_id' => JenisBelanja::first()->id]);

        $this->actingAs($admin)->put("/admin/referensi/akun/{$akun->id}", ['kode' => '522121', 'uraian' => 'Belanja Jasa Konsultan'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch("/admin/referensi/akun/{$akun->id}/status");

        $akun->refresh();
        $this->assertSame('Belanja Jasa Konsultan', $akun->uraian);
        $this->assertFalse($akun->is_active);
    }

    public function test_jenis_belanja_in_use_cannot_be_deleted(): void
    {
        $jenis = JenisBelanja::where('awalan', '52')->first();
        Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan', 'jenis_belanja_id' => $jenis->id]);

        $this->actingAs($this->admin())->delete("/admin/referensi/jenis-belanja/{$jenis->id}")->assertSessionHasErrors('hapus');
        $this->assertDatabaseHas('jenis_belanjas', ['id' => $jenis->id]);
    }

    public function test_admin_can_add_unit_and_change_approver(): void
    {
        $this->seed(UnitSeeder::class);
        $admin = $this->admin();
        $bidang = Unit::where('nama', 'Bidang Perencanaan')->first();
        $umum = Unit::where('nama', 'Bagian Umum')->first();

        $this->actingAs($admin)->post('/admin/referensi/unit', [
            'kode' => 'REN 3', 'nama' => 'Data', 'jenis' => 'unit', 'parent_id' => $bidang->id, 'approver_unit_id' => $umum->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Bagian Umum', Unit::where('kode', 'REN 3')->first()->approvingUnit()->nama);
    }

    public function test_admin_can_add_satuan(): void
    {
        $this->actingAs($this->admin())->post('/admin/referensi/satuan', ['kode' => 'ojp', 'nama' => 'Orang Jam Pelajaran'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('satuans', ['kode' => 'OJP']);
    }
}
