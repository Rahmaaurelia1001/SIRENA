<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\KodeAnggaran;
use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\RabCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaguTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $ta;
    private User $admin;
    private User $pic;
    private Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $this->unit = Unit::create(['kode' => 'REN 1', 'nama' => 'Program', 'jenis' => 'unit']);
        $lain = Unit::create(['kode' => 'REN 2', 'nama' => 'Evaluasi', 'jenis' => 'unit']);
        $komp = KodeAnggaran::create(['tahun_anggaran_id' => $this->ta->id, 'level' => 'komponen', 'kode' => '051', 'uraian' => 'Komp']);
        $akun = Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan']);

        foreach ([[$this->unit, 'A', 'diterima'], [$lain, 'B', 'diterima'], [$lain, 'C', 'draft']] as [$u, $kode, $status]) {
            $sub = KodeAnggaran::create(['tahun_anggaran_id' => $this->ta->id, 'parent_id' => $komp->id, 'level' => 'sub_komponen', 'kode' => $kode, 'uraian' => "Sub $kode", 'unit_id' => $u->id]);
            $rab = Rab::create(['tahun_anggaran_id' => $this->ta->id, 'sub_komponen_id' => $sub->id, 'unit_id' => $u->id, 'status' => $status]);
            $a = $rab->rincians()->create(['jenis' => 'akun', 'akun_id' => $akun->id]);
            $k = $rab->rincians()->create(['jenis' => 'kelompok', 'parent_id' => $a->id, 'uraian' => 'Konsumsi']);
            $rab->rincians()->create(['jenis' => 'item', 'parent_id' => $k->id, 'uraian' => "Snack $kode", 'f1_vol' => 10, 'f1_sat' => 'ORG', 'f2_vol' => 2, 'f2_sat' => 'HR', 'harga_satuan' => 1000]);
            app(RabCalculator::class)->hitungUlang($rab);
        }

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $this->unit->id]);
    }

    private function buat(string $tahap, array $extra = [])
    {
        return $this->actingAs($this->admin)->post(route('pagu.versi.store'), ['tahap' => $tahap] + $extra);
    }

    public function test_alur_empat_tahap_dengan_revisi(): void
    {
        // Kebutuhan hanya dari RAB yang diterima (A dan B), kelompok ikut tercatat.
        $this->buat('kebutuhan')->assertSessionHasNoErrors();
        $keb = PaguVersi::firstOrFail();
        $this->assertSame(2, $keb->items()->count());
        $this->assertSame(40000, (int) $keb->items()->sum('jumlah'));
        $this->assertSame('Konsumsi', $keb->items()->first()->kelompok);

        // Tidak bisa mulai tahap baru selama versi masih terbuka.
        $this->buat('indikatif')->assertSessionHasErrors('versi');
        $this->post(route('pagu.versi.tetapkan', $keb))->assertSessionHasNoErrors();

        $this->buat('indikatif', ['pagu_batas' => 30000])->assertSessionHasNoErrors();
        $ind = PaguVersi::where('tahap', 'indikatif')->firstOrFail();
        $this->assertSame('indikatif', $this->ta->fresh()->status);
        $itemA = $ind->items()->where('unit_id', $this->unit->id)->firstOrFail();
        $this->assertSame($keb->items()->where('unit_id', $this->unit->id)->value('asal_rincian_id'), $itemA->asal_rincian_id);

        // PIC menurunkan itemnya sendiri; tidak bisa item unit lain.
        $this->actingAs($this->pic)->put(route('pagu.item.update', $itemA), ['f1_vol' => 5, 'f2_vol' => 2, 'harga_satuan' => 1000])->assertSessionHasNoErrors();
        $this->assertSame(10000, $itemA->fresh()->jumlah);
        $itemB = $ind->items()->where('unit_id', '!=', $this->unit->id)->firstOrFail();
        $this->actingAs($this->pic)->put(route('pagu.item.update', $itemB), ['f1_vol' => 1, 'harga_satuan' => 1])->assertForbidden();
        $this->assertDatabaseHas('aktivitas', ['user_id' => $this->pic->id, 'subjek_tipe' => 'PaguItem', 'aksi' => 'ubah']);

        // Halaman bisa dibuka keduanya.
        $this->actingAs($this->pic)->get(route('pagu.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('pagu.index', ['unit' => $this->unit->id]))->assertOk();

        // Revisi wajib alasan; nilai disalin dari versi terakhir tahap yang sama.
        $this->post(route('pagu.versi.tetapkan', $ind));
        $this->buat('indikatif', ['label' => 'Rev 1'])->assertSessionHasErrors('alasan');
        $this->buat('indikatif', ['label' => 'Rev 1', 'alasan' => 'Surat DJA'])->assertSessionHasNoErrors();
        $rev = PaguVersi::where('tahap', 'indikatif')->where('nomor', 2)->firstOrFail();
        $this->assertSame(30000, (int) $rev->items()->sum('jumlah'));
        $this->assertSame(30000, $rev->pagu_batas);
        $this->post(route('pagu.versi.tetapkan', $rev));

        $this->buat('anggaran')->assertSessionHasNoErrors();
        $this->post(route('pagu.versi.tetapkan', PaguVersi::where('tahap', 'anggaran')->first()));
        // Setelah Anggaran dimulai, Indikatif tidak bisa direvisi lagi.
        $this->buat('indikatif', ['alasan' => 'x'])->assertSessionHasErrors('versi');

        $this->buat('alokasi')->assertSessionHasNoErrors();
        $alo = PaguVersi::where('tahap', 'alokasi')->first();
        $this->post(route('pagu.versi.tetapkan', $alo));
        // Alokasi tetap bisa direvisi lewat versi baru (mis. blokir).
        $this->buat('alokasi', ['alasan' => 'Anggaran diblokir'])->assertSessionHasNoErrors();
        $this->assertSame(2, PaguVersi::where('tahap', 'alokasi')->count());
        $this->assertSame(2, PaguItem::where('pagu_versi_id', PaguVersi::where('tahap', 'alokasi')->max('id'))->count());
    }

    public function test_kebutuhan_tidak_diubah_pic_dan_versi_final_terkunci(): void
    {
        $this->buat('kebutuhan');
        $item = PaguItem::where('unit_id', $this->unit->id)->firstOrFail();
        $this->actingAs($this->pic)->put(route('pagu.item.update', $item), ['f1_vol' => 1, 'harga_satuan' => 1])->assertForbidden();

        $this->actingAs($this->admin)->post(route('pagu.versi.tetapkan', $item->versi));
        $this->put(route('pagu.item.update', $item), ['f1_vol' => 1, 'harga_satuan' => 1])->assertForbidden();

        // PIC tidak bisa membuat versi.
        $this->actingAs($this->pic)->post(route('pagu.versi.store'), ['tahap' => 'indikatif'])->assertForbidden();
    }

    public function test_kebutuhan_butuh_rab_diterima(): void
    {
        Rab::query()->update(['status' => 'draft']);
        $this->buat('kebutuhan')->assertSessionHasErrors('versi');
        $this->assertSame(0, PaguVersi::count());
    }

    public function test_revisi_kebutuhan_menarik_rab_baru_dan_rab_diterima_ulang(): void
    {
        $this->buat('kebutuhan')->assertSessionHasNoErrors();
        $awal = PaguVersi::firstOrFail();
        app(\App\Services\PaguService::class)->tetapkan($awal);

        // RAB C baru diterima setelah versi Awal dibuat.
        $this->travel(5)->minutes();
        $c = Rab::where('status', 'draft')->firstOrFail();
        $c->update(['status' => 'disetujui']);
        $this->actingAs($this->admin)->post(route('rab.aksi', [$c, 'terima']))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->get(route('pagu.index'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('rabBelumMasuk', ['baru' => 1, 'diperbarui' => 0, 'dilepas' => 0]));

        $this->buat('kebutuhan', ['alasan' => 'RAB REN 2 C terlambat'])->assertSessionHasNoErrors();
        $rev = PaguVersi::latest('id')->firstOrFail();
        $this->assertSame(3, $rev->items()->count());
        $this->assertSame(60000, (int) $rev->items()->sum('jumlah'));
        $this->assertSame(2, $awal->items()->count());
    }

    public function test_peringatan_rab_belum_diterima_saat_mulai_kebutuhan(): void
    {
        $this->actingAs($this->admin)->get(route('pagu.index'))->assertOk()
            ->assertInertia(fn ($p) => $p->where('rabProses', ['Draft' => 1]));
    }
}
