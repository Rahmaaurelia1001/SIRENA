<?php

namespace Tests\Feature;

use App\Models\Unit;
use App\Models\User;
use Database\Seeders\UnitSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_is_gone(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_can_login_with_nip(): void
    {
        $user = User::factory()->create(['nip' => '199001012020121001']);

        $this->post('/login', ['email' => '199001012020121001', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_pic_cannot_open_admin_pages(): void
    {
        $pic = User::factory()->create(['role' => User::ROLE_PIC]);

        $this->actingAs($pic)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($pic)->get('/dashboard')->assertOk();
    }

    public function test_admin_can_create_pic_with_unit(): void
    {
        $this->seed(UnitSeeder::class);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $unit = Unit::where('kode', 'SF 1')->first();

        $this->actingAs($admin)->get('/admin/pengguna')->assertOk();
        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'PIC Baru', 'email' => 'pic.baru@example.com', 'role' => 'pic',
            'unit_id' => $unit->id, 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'pic.baru@example.com', 'role' => 'pic', 'unit_id' => $unit->id]);
    }

    public function test_pic_must_be_assigned_to_work_unit_not_bidang(): void
    {
        $this->seed(UnitSeeder::class);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $bidang = Unit::where('nama', 'Bidang Manajerial')->first();

        $this->actingAs($admin)->post('/admin/pengguna', [
            'name' => 'Salah', 'email' => 'salah@example.com', 'role' => 'pic',
            'unit_id' => $bidang->id, 'password' => 'rahasia123',
        ])->assertSessionHasErrors('unit_id');
    }

    public function test_widyaiswara_is_approved_by_bagian_umum(): void
    {
        $this->seed(UnitSeeder::class);

        $wi = Unit::where('kode', 'WI')->first();
        $this->assertSame('Bagian Umum', $wi->approvingUnit()->nama);
        $this->assertSame('Bidang Manajerial', Unit::where('kode', 'MJR 1')->first()->approvingUnit()->nama);
    }

    public function test_deactivated_user_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
}
