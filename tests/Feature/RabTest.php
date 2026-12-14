<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\JenisBelanja;
use App\Models\KodeAnggaran;
use App\Models\Kppn;
use App\Models\Rab;
use App\Models\SumberDana;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\LonglistImporter;
use App\Services\RabCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RabTest extends TestCase
{
    use RefreshDatabase;

    private TahunAnggaran $ta;
    private Unit $unit;
    private KodeAnggaran $sub;
    private User $pic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $bidang = Unit::create(['nama' => 'Bidang Perencanaan', 'jenis' => 'bidang']);
        $this->unit = Unit::create(['kode' => 'REN 1', 'nama' => 'Program', 'jenis' => 'unit', 'parent_id' => $bidang->id]);

        $parent = null;
        foreach (['program' => '051', 'kegiatan' => '4627', 'kro' => 'EBD', 'ro' => '953', 'komponen' => '051', 'sub_komponen' => 'A'] as $level => $kode) {
            $parent = KodeAnggaran::create(['tahun_anggaran_id' => $this->ta->id, 'parent_id' => $parent?->id, 'level' => $level, 'kode' => $kode, 'uraian' => "Uraian $level", 'unit_id' => $level === 'sub_komponen' ? $this->unit->id : null]);
        }
        $this->sub = $parent;

        $jb = JenisBelanja::firstOrCreate(['awalan' => '52'], ['nama' => 'Barang', 'urutan' => 2]);
        Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan', 'jenis_belanja_id' => $jb->id]);
        SumberDana::create(['kode' => 'RM', 'nama' => 'Rupiah Murni']);
        Kppn::create(['kode' => '023', 'nama' => 'KPPN Bogor', 'is_default' => true]);

        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $this->unit->id]);
    }

    public function test_rumus_volume_dan_jumlah_tanpa_pembulatan(): void
    {
        $this->assertSame(18.0, RabCalculator::volume([9, 2, null, '']));
        $this->assertSame(9540000, RabCalculator::jumlah(18, 530000));
        $this->assertSame(999999, RabCalculator::jumlah(3, 333333));
        $this->assertSame(3500, RabCalculator::jumlah(7, 500));
        $this->assertSame(0.0, RabCalculator::volume([null, null]));
    }

    public function test_pic_mengisi_rab_dan_total_terhitung(): void
    {
        $this->actingAs($this->pic)->get('/rab')->assertOk();
        $this->post(route('rab.buka', $this->sub))->assertRedirect();
        $rab = Rab::firstOrFail();

        $this->post(route('rab.baris.store', $rab), ['jenis' => 'akun', 'akun_id' => Akun::first()->id])->assertSessionHasNoErrors();
        $akun = $rab->rincians()->first();
        $this->post(route('rab.baris.store', $rab), ['jenis' => 'kelompok', 'parent_id' => $akun->id, 'uraian' => 'Konsumsi rapat'])->assertSessionHasNoErrors();
        $kel = $rab->rincians()->where('jenis', 'kelompok')->first();

        $item = ['jenis' => 'item', 'uraian' => 'Snack', 'f1_vol' => 9, 'f1_sat' => 'ORG', 'f2_vol' => 2, 'f2_sat' => 'HR', 'harga_satuan' => 530000, 'sumber_dana_id' => SumberDana::first()->id];
        $this->post(route('rab.baris.store', $rab), $item + ['parent_id' => $kel->id])->assertSessionHasNoErrors();
        $this->post(route('rab.baris.store', $rab), ['parent_id' => $akun->id, 'f2_vol' => null, 'f2_sat' => null, 'harga_satuan' => 333333, 'f1_vol' => 3] + $item)->assertSessionHasNoErrors();

        $rab->refresh();
        $this->assertSame(9540000 + 999999, $rab->total);
        $this->assertSame('OH', $rab->rincians()->where('harga_satuan', 530000)->first()->satuan);
        $this->assertSame(9540000, $kel->fresh()->jumlah);

        // Hapus kelompok ikut menghapus isinya dan total turun.
        $this->delete(route('rab.baris.destroy', [$rab, $kel]))->assertSessionHasNoErrors();
        $this->assertSame(999999, $rab->fresh()->total);

        // Akun yang sama tidak boleh dua kali.
        $this->post(route('rab.baris.store', $rab), ['jenis' => 'akun', 'akun_id' => Akun::first()->id])->assertSessionHasErrors('akun_id');
    }

    public function test_pic_unit_lain_dan_rab_terkirim_tidak_bisa_diubah(): void
    {
        $rab = Rab::create(['tahun_anggaran_id' => $this->ta->id, 'sub_komponen_id' => $this->sub->id, 'unit_id' => $this->unit->id]);
        $lain = User::factory()->create(['role' => 'pic', 'unit_id' => Unit::create(['kode' => 'REN 2', 'nama' => 'Evaluasi', 'jenis' => 'unit'])->id]);

        $this->actingAs($lain)->post(route('rab.buka', $this->sub))->assertForbidden();
        $this->actingAs($lain)->post(route('rab.baris.store', $rab), ['jenis' => 'akun', 'akun_id' => Akun::first()->id])->assertForbidden();

        $rab->update(['status' => 'diajukan']);
        $this->actingAs($this->pic)->post(route('rab.baris.store', $rab), ['jenis' => 'akun', 'akun_id' => Akun::first()->id])->assertForbidden();
        $this->actingAs($this->pic)->get(route('rab.show', $rab))->assertOk();
    }

    public function test_impor_longlist_membentuk_pohon_dan_unit_pemilik(): void
    {
        $ss = new Spreadsheet;
        $ws = $ss->getActiveSheet()->setTitle('PAGU');
        $baris = [
            ['051', 'Program Dukungan', 'Prog', null],
            ['4627', 'Pengembangan SDM', 'KEG', null],
            ['EBD', 'Layanan Manajemen', 'KRO', 'LAYANAN'],
            ['953', 'Layanan Pemantauan', 'RO', 'LAYANAN'],
            ['052', 'Rapat Evaluasi', 'Komp', 'LAYANAN'],
            ['B', 'Monitoring Program', 'sKmp', 'DOKUMEN'],
            ['', 'Honor', 'REN1', null],
            ['', 'Konsumsi', 'REN 1', null],
        ];
        foreach ($baris as $i => [$kode, $uraian, $penanda, $sat]) {
            $ws->setCellValue('A'.($i + 1), $kode)->setCellValue('D'.($i + 1), $uraian)->setCellValue('R'.($i + 1), $penanda)->setCellValue('T'.($i + 1), $sat);
        }
        $ws->setCellValue('Z7', 1000)->setCellValue('Z8', 2000);
        $path = tempnam(sys_get_temp_dir(), 'll').'.xlsx';
        (new Xlsx($ss))->save($path);

        $hasil = app(LonglistImporter::class)->impor($path, 'PAGU', $this->ta);
        $this->assertSame(1, $hasil['sub_komponen'] - 1); // + sub komponen dari setUp
        $sub = KodeAnggaran::where('level', 'sub_komponen')->where('kode', 'B')->firstOrFail();
        $this->assertSame($this->unit->id, $sub->unit_id);
        $this->assertSame('DOKUMEN', $sub->satuan);
        $this->assertSame('non_operasional', $sub->parent->sifat);

        // Impor ulang tidak menggandakan.
        app(LonglistImporter::class)->impor($path, 'PAGU', $this->ta);
        $this->assertSame(1, KodeAnggaran::where('kode', 'B')->count());
        @unlink($path);
    }
}
