<?php

namespace Tests\Feature;

use App\Models\KodeAnggaran;
use App\Models\Rab;
use App\Models\Satuan;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubKomponenUnitTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $ta;
    private KodeAnggaran $komponen;
    private KodeAnggaran $subLain;
    private User $pic;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $this->unit = Unit::create(['kode' => 'U1', 'nama' => 'Unit 1', 'jenis' => 'unit']);
        $lain = Unit::create(['kode' => 'U2', 'nama' => 'Unit 2', 'jenis' => 'unit']);
        Satuan::create(['kode' => 'DOKUMEN', 'nama' => 'Dokumen']);

        $k = fn ($level, $kode, $parent = null, $unit = null) => KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id, 'parent_id' => $parent?->id, 'level' => $level,
            'kode' => $kode, 'uraian' => "Uraian {$kode}", 'unit_id' => $unit?->id,
        ]);
        $p = $k('program', '022.12.WA');
        $g = $k('kegiatan', '4627', $p);
        $kro = $k('kro', 'EBD', $g);
        $ro = $k('ro', '953', $kro);
        $this->komponen = $k('komponen', '051', $ro);
        $this->subLain = $k('sub_komponen', 'A', $this->komponen, $lain);

        $this->pic = User::factory()->create(['role' => User::ROLE_PIC, 'unit_id' => $this->unit->id]);
    }

    public function test_pic_menambah_mengubah_dan_menghapus_sub_komponen_unitnya(): void
    {
        $this->actingAs($this->pic)->get(route('rab.index'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('komponens.0.terpakai', ['A']));

        $this->post(route('subkomponen.store'), [
            'komponen_id' => $this->komponen->id, 'kode' => 'b', 'uraian' => 'Penyusunan Laporan', 'satuan' => 'DOKUMEN',
        ])->assertSessionHasNoErrors();

        $sub = KodeAnggaran::where('kode', 'B')->firstOrFail();
        $this->assertSame($this->unit->id, $sub->unit_id);
        $this->assertSame('sub_komponen', $sub->level);
        $this->assertSame($this->pic->id, $sub->dibuat_oleh);

        // Kode yang sudah dipakai di komponen yang sama ditolak.
        $this->post(route('subkomponen.store'), ['komponen_id' => $this->komponen->id, 'kode' => 'A', 'uraian' => 'x'])
            ->assertSessionHasErrors('kode');

        $this->put(route('subkomponen.update', $sub), ['kode' => 'B', 'uraian' => 'Penyusunan Laporan Tahunan'])->assertSessionHasNoErrors();
        $this->assertSame('Penyusunan Laporan Tahunan', $sub->fresh()->uraian);

        // RAB kosong boleh ikut terhapus.
        $this->post(route('rab.buka', $sub));
        $this->delete(route('subkomponen.destroy', $sub))->assertSessionHasNoErrors();
        $this->assertNull(KodeAnggaran::find($sub->id));
        $this->assertSame(0, Rab::count());
    }

    public function test_pic_tidak_bisa_mengubah_milik_unit_lain_atau_yang_dari_admin(): void
    {
        $this->actingAs($this->pic);
        $this->put(route('subkomponen.update', $this->subLain), ['kode' => 'A', 'uraian' => 'Diubah'])->assertForbidden();
        $this->delete(route('subkomponen.destroy', $this->subLain))->assertForbidden();

        $dariAdmin = KodeAnggaran::create([
            'tahun_anggaran_id' => $this->ta->id, 'parent_id' => $this->komponen->id, 'level' => 'sub_komponen',
            'kode' => 'C', 'uraian' => 'Dari longlist', 'unit_id' => $this->unit->id,
        ]);
        $this->delete(route('subkomponen.destroy', $dariAdmin))->assertSessionHasErrors('sub');
        $this->assertNotNull($dariAdmin->fresh());

        // Kabid dan admin tidak memakai jalur ini.
        $kabid = User::factory()->create(['role' => User::ROLE_KABID]);
        $this->actingAs($kabid)->post(route('subkomponen.store'), ['komponen_id' => $this->komponen->id, 'kode' => 'D', 'uraian' => 'x'])->assertForbidden();
    }
}
