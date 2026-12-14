<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\JenisBelanja;
use App\Models\KodeAnggaran;
use App\Models\PaguItem;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\Notifikasi;
use App\Services\RabCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RabPendukungTest extends TestCase
{
    use RefreshDatabase;

    private Rab $rab;
    private User $pic;
    private User $kabid;
    private User $admin;
    private Unit $unit;
    private TahunAnggaran $ta;
    private Akun $akun;
    private SumberDana $rm;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $bidang = Unit::create(['nama' => 'Bidang Perencanaan', 'jenis' => 'bidang']);
        $this->unit = Unit::create(['kode' => 'REN 1', 'nama' => 'Program', 'jenis' => 'unit', 'parent_id' => $bidang->id]);
        $sub = $this->pohon($this->ta);
        $this->rab = Rab::create(['tahun_anggaran_id' => $this->ta->id, 'sub_komponen_id' => $sub->id, 'unit_id' => $this->unit->id]);
        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $this->unit->id]);
        $this->kabid = User::factory()->create(['role' => 'kabid', 'unit_id' => $bidang->id]);
        $this->admin = User::factory()->create(['role' => 'admin']);
        $jb = JenisBelanja::firstOrCreate(['awalan' => '52'], ['nama' => 'Barang', 'urutan' => 2]);
        $this->akun = Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan', 'jenis_belanja_id' => $jb->id]);
        $this->rm = SumberDana::create(['kode' => 'RM', 'nama' => 'Rupiah Murni']);
    }

    private function pohon(TahunAnggaran $ta): KodeAnggaran
    {
        $p = null;
        foreach (['program' => '022.12.WA', 'kegiatan' => '4627', 'komponen' => '051', 'sub_komponen' => 'A'] as $lv => $kode) {
            $p = KodeAnggaran::create(['tahun_anggaran_id' => $ta->id, 'parent_id' => $p?->id, 'level' => $lv, 'kode' => $kode, 'uraian' => "Uraian $lv",
                'unit_id' => $lv === 'sub_komponen' ? $this->unit->id : null]);
        }

        return $p;
    }

    private function isi(Rab $rab, int $harga = 500): void
    {
        $a = $rab->rincians()->create(['jenis' => 'akun', 'akun_id' => $this->akun->id]);
        $k = $rab->rincians()->create(['jenis' => 'kelompok', 'parent_id' => $a->id, 'uraian' => 'ATK']);
        $rab->rincians()->create(['jenis' => 'item', 'parent_id' => $k->id, 'uraian' => 'Kertas', 'f1_vol' => 7, 'f1_sat' => 'RIM', 'harga_satuan' => $harga, 'sumber_dana_id' => $this->rm->id, 'peran' => 'pendukung']);
        app(RabCalculator::class)->hitungUlang($rab);
    }

    public function test_peran_utama_pendukung_disimpan(): void
    {
        $a = $this->rab->rincians()->create(['jenis' => 'akun', 'akun_id' => $this->akun->id]);
        $this->actingAs($this->pic)->post(route('rab.baris.store', $this->rab), [
            'jenis' => 'item', 'parent_id' => $a->id, 'uraian' => 'Kertas', 'f1_vol' => 2, 'f1_sat' => 'RIM', 'harga_satuan' => 1000, 'sumber_dana_id' => $this->rm->id, 'peran' => 'pendukung',
        ])->assertSessionHasNoErrors();
        $this->assertSame('pendukung', $this->rab->rincians()->where('jenis', 'item')->value('peran'));
        $this->post(route('rab.baris.store', $this->rab), ['jenis' => 'item', 'parent_id' => $a->id, 'uraian' => 'X', 'f1_vol' => 1, 'f1_sat' => 'RIM', 'harga_satuan' => 1, 'sumber_dana_id' => $this->rm->id, 'peran' => 'lain'])
            ->assertSessionHasErrors('peran');
    }

    public function test_catatan_per_item_dan_notifikasi(): void
    {
        $this->isi($this->rab);
        $item = $this->rab->rincians()->where('jenis', 'item')->first();

        // PIC tidak boleh memberi catatan pemeriksa.
        $this->actingAs($this->pic)->post(route('rab.catatan.store', $this->rab), ['isi' => 'x'])->assertForbidden();
        $this->post(route('rab.aksi', [$this->rab, 'ajukan']))->assertSessionHasNoErrors();

        // Kabid mendapat notifikasi pengajuan.
        $n = app(Notifikasi::class)->untuk($this->kabid->fresh());
        $this->assertSame(1, $n['belum']);
        $this->assertStringContainsString('mengajukan RAB', $n['daftar'][0]['teks']);
        $this->actingAs($this->kabid)->post(route('notifikasi.baca'));
        $this->assertSame(0, app(Notifikasi::class)->untuk($this->kabid->fresh())['belum']);

        // Kabid mencatat per item, PIC melihatnya sebagai notifikasi dan menandai selesai.
        $this->post(route('rab.catatan.store', $this->rab), ['rab_rincian_id' => $item->id, 'isi' => 'Harga kertas terlalu rendah'])->assertSessionHasNoErrors();
        $c = $this->rab->catatans()->first();
        $this->assertSame($item->id, $c->rab_rincian_id);
        $this->actingAs($this->pic)->get(route('rab.show', $this->rab))->assertOk()->assertSee('Harga kertas terlalu rendah');
        $n = app(Notifikasi::class)->untuk($this->pic->fresh());
        $this->assertSame('catatan', $n['daftar'][0]['jenis']);
        $this->patch(route('rab.catatan.selesai', [$this->rab, $c]))->assertRedirect();
        $this->assertNotNull($c->fresh()->selesai_at);

        // Kabid bidang lain tidak bisa mencatat.
        $lain = User::factory()->create(['role' => 'kabid', 'unit_id' => Unit::create(['nama' => 'Bidang Lain', 'jenis' => 'bidang'])->id]);
        $this->actingAs($lain)->post(route('rab.catatan.store', $this->rab), ['isi' => 'x'])->assertForbidden();
    }

    public function test_lampiran_unggah_unduh_hapus(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pic)->post(route('rab.lampiran.store', $this->rab), ['berkas' => [UploadedFile::fake()->create('TOR.pdf', 200, 'application/pdf')]])->assertSessionHasNoErrors();
        $l = $this->rab->lampirans()->first();
        $this->assertSame('TOR.pdf', $l->nama);
        Storage::disk('local')->assertExists($l->path);

        $this->post(route('rab.lampiran.store', $this->rab), ['berkas' => [UploadedFile::fake()->create('virus.exe', 10)]])->assertSessionHasErrors();
        $this->actingAs($this->kabid)->get(route('rab.lampiran.show', [$this->rab, $l]))->assertOk();

        // Setelah diajukan, PIC tidak bisa menambah/menghapus lampiran.
        $this->rab->update(['status' => 'diajukan']);
        $this->actingAs($this->pic)->delete(route('rab.lampiran.destroy', [$this->rab, $l]))->assertForbidden();
        $this->rab->update(['status' => 'draft']);
        $this->delete(route('rab.lampiran.destroy', [$this->rab, $l]));
        Storage::disk('local')->assertMissing($l->path);
    }

    public function test_salin_rab_tahun_lalu(): void
    {
        $lalu = TahunAnggaran::create(['tahun' => 2027, 'status' => 'selesai']);
        $subLalu = $this->pohon($lalu);
        $rabLalu = Rab::create(['tahun_anggaran_id' => $lalu->id, 'sub_komponen_id' => $subLalu->id, 'unit_id' => $this->unit->id, 'status' => 'diterima']);
        $this->isi($rabLalu, 2000);

        $this->actingAs($this->pic)->get(route('rab.show', $this->rab))->assertOk()
            ->assertInertia(fn ($p) => $p->where('salinTersedia.item', 1)->where('salinTersedia.total', 14000));
        $this->post(route('rab.salin', $this->rab))->assertRedirect()->assertSessionHasNoErrors();
        $rab = $this->rab->fresh();
        $this->assertSame(14000, $rab->total);
        $this->assertSame(['akun', 'kelompok', 'item'], $rab->rincians()->pluck('jenis')->all());
        $this->assertSame('pendukung', $rab->rincians()->where('jenis', 'item')->value('peran'));
        $this->post(route('rab.salin', $this->rab))->assertStatus(422); // sudah berisi

        // Bila TA lalu punya versi pagu, yang dipakai versi pagu terakhir (Alokasi lebih dulu).
        $rab->rincians()->delete();
        $v = PaguVersi::create(['tahun_anggaran_id' => $lalu->id, 'tahap' => 'alokasi', 'nomor' => 1, 'label' => 'Final', 'status' => 'final']);
        PaguItem::create(['pagu_versi_id' => $v->id, 'sub_komponen_id' => $subLalu->id, 'unit_id' => $this->unit->id, 'akun_id' => $this->akun->id, 'kelompok' => 'ATK / Kertas',
            'uraian' => 'Kertas A4', 'f1_vol' => 3, 'f1_sat' => 'RIM', 'volume' => 3, 'satuan' => 'RIM', 'harga_satuan' => 1500, 'jumlah' => 4500, 'sumber_dana_id' => $this->rm->id]);
        $this->post(route('rab.salin', $this->rab))->assertSessionHasNoErrors();
        $this->assertSame(4500, $this->rab->fresh()->total);
        $this->assertSame(['akun', 'kelompok', 'kelompok', 'item'], $this->rab->rincians()->pluck('jenis')->all());
    }
}
