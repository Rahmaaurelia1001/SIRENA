<?php

namespace Tests\Feature;

use App\Models\KodeAnggaran;
use App\Models\Rab;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurRabTest extends TestCase
{
    use RefreshDatabase;

    private Rab $rab;
    private User $pic;
    private User $kabid;
    private TahunAnggaran $ta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true, 'batas_input' => now()->addDays(10)->toDateString()]);
        $bidang = Unit::create(['nama' => 'Bidang Perencanaan', 'jenis' => 'bidang']);
        $unit = Unit::create(['kode' => 'REN 1', 'nama' => 'Program', 'jenis' => 'unit', 'parent_id' => $bidang->id]);
        $sub = KodeAnggaran::create(['tahun_anggaran_id' => $this->ta->id, 'level' => 'sub_komponen', 'kode' => 'A', 'uraian' => 'Laporan', 'unit_id' => $unit->id]);
        $this->rab = Rab::create(['tahun_anggaran_id' => $this->ta->id, 'sub_komponen_id' => $sub->id, 'unit_id' => $unit->id, 'total' => 3500]);
        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $unit->id]);
        $this->kabid = User::factory()->create(['role' => 'kabid', 'unit_id' => $bidang->id]);
    }

    public function test_alur_ajukan_kembalikan_ajukan_setujui(): void
    {
        $this->actingAs($this->pic)->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertSessionHasNoErrors();
        $this->assertSame('diajukan', $this->rab->fresh()->status);

        // Kabid melihat tombol putusan di halaman RAB dan boleh memberi catatan.
        $this->actingAs($this->kabid)->get(route('rab.show', $this->rab))->assertOk()
            ->assertInertia(fn ($p) => $p->where('aksi', ['setujui', 'kembalikan'])->where('bolehMencatat', true));

        // Kabid melihatnya di daftar persetujuan dan wajib memberi catatan saat mengembalikan.
        $this->actingAs($this->kabid)->get(route('persetujuan.index'))->assertOk()->assertSee('Laporan');
        $this->post(route('rab.aksi', [$this->rab, 'kembalikan']))->assertSessionHasErrors('catatan');
        $this->post(route('rab.aksi', [$this->rab, 'kembalikan']), ['catatan' => 'Harga snack di atas SBM'])->assertSessionHasNoErrors();
        $this->assertSame('dikembalikan', $this->rab->fresh()->status);
        $this->assertTrue($this->rab->fresh()->bisaDiedit());

        $this->actingAs($this->pic)->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertSessionHasNoErrors();
        $this->actingAs($this->kabid)->post(route('rab.aksi', [$this->rab, 'setujui']))->assertSessionHasNoErrors();
        $this->assertSame('disetujui', $this->rab->fresh()->status);

        $this->assertSame(['ajukan', 'kembalikan', 'ajukan', 'setujui'], $this->rab->logs()->reorder('id')->pluck('aksi')->all());
        $this->assertSame('Harga snack di atas SBM', $this->rab->logs()->where('aksi', 'kembalikan')->value('catatan'));
    }

    public function test_yang_tidak_berhak_ditolak(): void
    {
        // PIC tidak bisa menyetujui RAB-nya sendiri; Kabid tidak bisa mengajukan.
        $this->actingAs($this->pic)->post(route('rab.aksi', [$this->rab, 'setujui']))->assertForbidden();
        $this->actingAs($this->kabid)->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertForbidden();

        // Kabid bidang lain tidak bisa memutus.
        $this->rab->update(['status' => 'diajukan']);
        $lain = User::factory()->create(['role' => 'kabid', 'unit_id' => Unit::create(['nama' => 'Bidang Lain', 'jenis' => 'bidang'])->id]);
        $this->actingAs($lain)->post(route('rab.aksi', [$this->rab, 'setujui']))->assertForbidden();
        $this->actingAs($lain)->get(route('rab.show', $this->rab))->assertForbidden();

        // Status yang tidak sesuai ditolak (setujui dua kali).
        $this->actingAs($this->kabid)->post(route('rab.aksi', [$this->rab, 'setujui']));
        $this->post(route('rab.aksi', [$this->rab, 'setujui']))->assertForbidden();
    }

    public function test_tidak_bisa_ajukan_rab_kosong_atau_lewat_tenggat(): void
    {
        $this->rab->update(['total' => 0]);
        $this->actingAs($this->pic)->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertSessionHasErrors('alur');

        $this->rab->update(['total' => 1000]);
        $this->ta->update(['batas_input' => now()->subDay()->toDateString()]);
        $this->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertSessionHasErrors('alur');
        $this->assertSame('draft', $this->rab->fresh()->status);
    }

    public function test_pic_bisa_menarik_pengajuan(): void
    {
        $this->rab->update(['status' => 'diajukan']);
        $this->actingAs($this->pic)->post(route('rab.aksi', [$this->rab, 'tarik']))->assertSessionHasNoErrors();
        $this->assertSame('draft', $this->rab->fresh()->status);
    }

    public function test_umper_memeriksa_mengoreksi_dan_menerima(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->rab->update(['status' => 'diajukan']);

        // Admin belum bisa menerima sebelum disetujui atasan.
        $this->actingAs($admin)->post(route('rab.aksi', [$this->rab, 'terima']))->assertForbidden();

        $this->actingAs($this->kabid)->post(route('rab.aksi', [$this->rab, 'setujui']));
        $this->actingAs($admin)->get(route('pemeriksaan.index'))->assertOk()->assertSee('Laporan');

        // Koreksi oleh Umper saat pemeriksaan tercatat di log aktivitas.
        $akun = \App\Models\Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan']);
        $this->post(route('rab.baris.store', $this->rab), ['jenis' => 'akun', 'akun_id' => $akun->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('aktivitas', ['user_id' => $admin->id, 'aksi' => 'tambah', 'rab_id' => $this->rab->id]);

        $this->post(route('rab.aksi', [$this->rab, 'terima']))->assertSessionHasNoErrors();
        $this->assertSame('diterima', $this->rab->fresh()->status);
        $this->assertDatabaseHas('aktivitas', ['aksi' => 'terima', 'rab_id' => $this->rab->id]);

        // Setelah diterima, terkunci untuk semua.
        $this->post(route('rab.baris.store', $this->rab), ['jenis' => 'akun', 'akun_id' => $akun->id])->assertForbidden();
        $this->get(route('admin.aktivitas'))->assertOk();
    }

    public function test_umper_bisa_mengembalikan_rab_yang_disetujui(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->rab->update(['status' => 'disetujui']);
        $this->actingAs($admin)->post(route('rab.aksi', [$this->rab, 'kembalikan']), ['catatan' => 'Akun salah'])->assertSessionHasNoErrors();
        $this->assertSame('dikembalikan', $this->rab->fresh()->status);
        // Kabid tidak bisa mengembalikan RAB yang sudah ia setujui.
        $this->rab->update(['status' => 'disetujui']);
        $this->actingAs($this->kabid)->post(route('rab.aksi', [$this->rab, 'kembalikan']), ['catatan' => 'x'])->assertForbidden();
    }

    public function test_rekap_untuk_admin_dan_pimpinan(): void
    {
        $this->rab->update(['status' => 'diterima']);
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $this->actingAs($pimpinan)->get(route('rekap.index'))->assertOk()
            ->assertInertia(fn ($p) => $p->component('Pemeriksaan/Rekap')->where('perUnit.0.total', 3500));
        $this->actingAs($pimpinan)->get(route('rab.show', $this->rab))->assertOk();
        $this->actingAs($this->pic)->get(route('rekap.index'))->assertForbidden();
    }

    public function test_admin_membuka_kembali_atau_mengembalikan_rab_diterima_sebelum_kebutuhan_ditetapkan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->rab->update(['status' => 'diterima']);

        $this->actingAs($admin)->get(route('rab.show', $this->rab))->assertInertia(fn ($p) => $p->where('aksi', ['kembalikan', 'buka']));
        $this->post(route('rab.aksi', [$this->rab, 'buka']))->assertSessionHasNoErrors();
        $this->assertSame('disetujui', $this->rab->fresh()->status);

        $this->post(route('rab.aksi', [$this->rab, 'terima']));
        $this->post(route('rab.aksi', [$this->rab, 'kembalikan']), ['catatan' => 'Akun perjalanan salah'])->assertSessionHasNoErrors();
        $this->assertSame('dikembalikan', $this->rab->fresh()->status);

        // Setelah Pagu Kebutuhan ditetapkan, RAB yang diterima terkunci.
        $this->rab->update(['status' => 'diterima']);
        \App\Models\PaguVersi::create(['tahun_anggaran_id' => $this->ta->id, 'tahap' => 'kebutuhan', 'nomor' => 1, 'label' => 'Awal', 'status' => 'final', 'dibuat_oleh' => $admin->id]);
        $this->post(route('rab.aksi', [$this->rab, 'buka']))->assertForbidden();
        $this->post(route('rab.aksi', [$this->rab, 'kembalikan']), ['catatan' => 'x'])->assertForbidden();
    }

    public function test_admin_memutuskan_bila_unit_tanpa_kabid_aktif(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->rab->update(['status' => 'diajukan']);

        // Selama Kabid aktif ada, Admin tidak ikut memutuskan.
        $this->actingAs($admin)->post(route('rab.aksi', [$this->rab, 'setujui']))->assertForbidden();

        $this->kabid->update(['is_active' => false]);
        $this->post(route('rab.aksi', [$this->rab, 'setujui']))->assertSessionHasNoErrors();
        $this->assertSame('disetujui', $this->rab->fresh()->status);
    }
}
