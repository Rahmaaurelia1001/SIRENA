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
use App\Services\RabCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $pic;
    private Unit $bidangA;
    private Akun $bahan;
    private Akun $honor;

    protected function setUp(): void
    {
        parent::setUp();
        $ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $this->bidangA = Unit::create(['nama' => 'Bidang A', 'jenis' => 'bidang']);
        $bidangB = Unit::create(['nama' => 'Bidang B', 'jenis' => 'bidang']);
        $a1 = Unit::create(['kode' => 'A 1', 'nama' => 'Unit A1', 'jenis' => 'unit', 'parent_id' => $this->bidangA->id]);
        $b1 = Unit::create(['kode' => 'B 1', 'nama' => 'Unit B1', 'jenis' => 'unit', 'parent_id' => $bidangB->id]);

        $parent = null;
        foreach (['program' => '022.12.WA', 'kegiatan' => '4627', 'kro' => '4627.EBD', 'ro' => '4627.EBD.953', 'komponen' => '051'] as $level => $kode) {
            $parent = KodeAnggaran::create(['tahun_anggaran_id' => $ta->id, 'parent_id' => $parent?->id, 'level' => $level, 'kode' => $kode, 'uraian' => "Uraian $level", 'sifat' => $level === 'komponen' ? 'non_operasional' : null]);
        }
        $barang = JenisBelanja::firstOrCreate(['awalan' => '52'], ['nama' => 'Barang', 'urutan' => 2]);
        $this->bahan = Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan', 'jenis_belanja_id' => $barang->id]);
        $this->honor = Akun::create(['kode' => '521213', 'uraian' => 'Honor Output', 'jenis_belanja_id' => $barang->id]);
        $rm = SumberDana::create(['kode' => 'RM', 'nama' => 'Rupiah Murni']);

        foreach ([[$a1, 'A', 1000], [$b1, 'B', 5000]] as $u => [$unit, $kode, $harga]) {
            $sub = KodeAnggaran::create(['tahun_anggaran_id' => $ta->id, 'parent_id' => $parent->id, 'level' => 'sub_komponen', 'kode' => $kode, 'uraian' => "Sub $kode", 'unit_id' => $unit->id, 'urutan' => $u]);
            $rab = Rab::create(['tahun_anggaran_id' => $ta->id, 'sub_komponen_id' => $sub->id, 'unit_id' => $unit->id, 'status' => 'diterima']);
            foreach ([$this->bahan, $this->honor] as $akun) {
                $ar = $rab->rincians()->create(['jenis' => 'akun', 'akun_id' => $akun->id]);
                $rab->rincians()->create(['jenis' => 'item', 'parent_id' => $ar->id, 'uraian' => "Item {$akun->kode}", 'f1_vol' => 10, 'f1_sat' => 'ORG', 'harga_satuan' => $harga, 'sumber_dana_id' => $rm->id]);
            }
            app(RabCalculator::class)->hitungUlang($rab);
        }

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $a1->id]);
    }

    private function pratinjau(array $q, ?User $u = null)
    {
        return $this->actingAs($u ?? $this->admin)->getJson(route('laporan.pratinjau', $q))->assertOk()->json();
    }

    public function test_filter_digabung(): void
    {
        $semua = ['jenis' => 'longlist', 'sumber' => 'rab_diterima'];
        $this->assertSame(120000, $this->pratinjau($semua)['total']); // 2x10x1000 + 2x10x5000
        $this->assertSame(20000, $this->pratinjau($semua + ['bidang' => $this->bidangA->id])['total']);
        $this->assertSame(60000, $this->pratinjau($semua + ['akun' => [$this->bahan->id]])['total']);
        $this->assertSame(10000, $this->pratinjau($semua + ['bidang' => $this->bidangA->id, 'akun' => [$this->honor->id]])['total']);
        $sub = KodeAnggaran::where('kode', 'B')->first();
        $this->assertSame(100000, $this->pratinjau($semua + ['kode' => $sub->id])['total']);

        // PIC hanya melihat unitnya walau tidak memfilter.
        $this->assertSame(20000, $this->pratinjau($semua, $this->pic)['total']);
    }

    public function test_semua_jenis_laporan_bisa_diunduh_excel_dan_pdf(): void
    {
        $this->actingAs($this->admin)->post(route('pagu.versi.store'), ['tahap' => 'kebutuhan']);
        $keb = PaguVersi::first();
        $this->post(route('pagu.versi.tetapkan', $keb));
        $this->post(route('pagu.versi.store'), ['tahap' => 'indikatif']);
        PaguItem::where('pagu_versi_id', PaguVersi::where('tahap', 'indikatif')->value('id'))->update(['jumlah' => 1]);

        $this->get(route('laporan.index'))->assertOk();
        foreach (array_keys(\App\Services\Laporan\LaporanBuilder::JENIS) as $jenis) {
            $q = ['jenis' => $jenis, 'sumber' => 'versi:'.$keb->id, 'bidang' => $this->bidangA->id];
            $x = $this->get(route('laporan.unduh', $q + ['format' => 'excel']))->assertOk();
            $path = tempnam(sys_get_temp_dir(), 'l').'.xlsx';
            file_put_contents($path, $x->streamedContent());
            $ss = IOFactory::load($path);
            $isi = collect($ss->getSheet(0)->toArray(null, false, false))->flatten()->filter()->values();
            $this->assertTrue($isi->contains('JUMLAH') || $isi->contains('Belum ada tahap pagu.') || $jenis === 'rab_unit', "Excel $jenis tanpa total");
            // Filter bidang A: unit B 1 tidak boleh muncul (kecuali judul).
            $this->assertFalse($isi->contains('B 1'), "Excel $jenis memuat unit di luar filter");

            $pdf = $this->get(route('laporan.unduh', $q + ['format' => 'pdf']))->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent(), "PDF $jenis");
        }

        // Perbandingan: kolom Kebutuhan dan Indikatif ada, selisih negatif.
        $x = $this->get(route('laporan.unduh', ['jenis' => 'perbandingan', 'sumber' => 'rab_diterima', 'format' => 'excel']));
        $path = tempnam(sys_get_temp_dir(), 'l').'.xlsx';
        file_put_contents($path, $x->streamedContent());
        $baris = collect(IOFactory::load($path)->getSheet(0)->toArray(null, false, false));
        $total = $baris->first(fn ($r) => $r[1] === 'JUMLAH');
        $this->assertSame([120000, 4, -119996], [(int) $total[2], (int) $total[3], (int) $total[4]]);

        $this->assertDatabaseHas('aktivitas', ['aksi' => 'unduh']);
    }

    public function test_level_membatasi_kedalaman_longlist(): void
    {
        $baca = function (array $q) {
            $x = $this->actingAs($this->admin)->get(route('laporan.unduh', $q + ['jenis' => 'longlist', 'sumber' => 'rab_diterima', 'format' => 'excel']))->assertOk();
            $path = tempnam(sys_get_temp_dir(), 'l').'.xlsx';
            file_put_contents($path, $x->streamedContent());

            return collect(IOFactory::load($path)->getSheet(0)->toArray(null, false, false))->pluck(0)->filter()->values();
        };
        $penuh = $baca([]);
        $this->assertTrue($penuh->contains('521211'));
        $komponen = $baca(['level' => 'komponen']);
        $this->assertTrue($komponen->contains('051'));
        $this->assertFalse($komponen->contains('A') || $komponen->contains('521211'));
        $akun = $baca(['level' => 'akun']);
        $this->assertTrue($akun->contains('521211'));
    }
}
