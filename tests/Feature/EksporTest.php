<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\KodeAnggaran;
use App\Models\PaguVersi;
use App\Models\Rab;
use App\Models\TahunAnggaran;
use App\Models\Unit;
use App\Models\User;
use App\Services\RabCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EksporTest extends TestCase
{
    use RefreshDatabase;

    private Rab $rab;
    private User $admin;
    private User $pic;

    protected function setUp(): void
    {
        parent::setUp();
        $ta = TahunAnggaran::create(['tahun' => 2028, 'status' => 'input_rab', 'is_default' => true]);
        $unit = Unit::create(['kode' => 'REN 1', 'nama' => 'Program', 'jenis' => 'unit']);
        $parent = null;
        foreach (['program' => '022.12.WA', 'kegiatan' => '4627', 'kro' => 'EBD', 'ro' => '953', 'komponen' => '051', 'sub_komponen' => 'A'] as $level => $kode) {
            $parent = KodeAnggaran::create(['tahun_anggaran_id' => $ta->id, 'parent_id' => $parent?->id, 'level' => $level, 'kode' => $kode, 'uraian' => "Uraian $level", 'unit_id' => $level === 'sub_komponen' ? $unit->id : null, 'urutan' => 1]);
        }
        $this->rab = Rab::create(['tahun_anggaran_id' => $ta->id, 'sub_komponen_id' => $parent->id, 'unit_id' => $unit->id, 'status' => 'diterima']);
        $a = $this->rab->rincians()->create(['jenis' => 'akun', 'akun_id' => Akun::create(['kode' => '521211', 'uraian' => 'Belanja Bahan'])->id]);
        $this->rab->rincians()->create(['jenis' => 'item', 'parent_id' => $a->id, 'uraian' => 'Snack rapat', 'f1_vol' => 9, 'f1_sat' => 'ORG', 'f2_vol' => 2, 'f2_sat' => 'HR', 'satuan' => 'OH', 'harga_satuan' => 530000]);
        app(RabCalculator::class)->hitungUlang($this->rab);

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->pic = User::factory()->create(['role' => 'pic', 'unit_id' => $unit->id]);
    }

    private function bacaXlsx($response): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($path, $response->streamedContent());

        return IOFactory::load($path);
    }

    public function test_unduh_rab_excel_dan_pdf(): void
    {
        $res = $this->actingAs($this->pic)->get(route('unduh.rab.excel', $this->rab))->assertOk();
        $ws = $this->bacaXlsx($res)->getActiveSheet();
        $isi = collect($ws->toArray(null, true, false))->flatten()->filter()->map(fn ($v) => is_string($v) ? trim($v) : $v)->values();
        $this->assertTrue($isi->contains('- Snack rapat'));
        $this->assertTrue($isi->contains(9540000));

        $pdf = $this->get(route('unduh.rab.pdf', $this->rab))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Unit lain tidak boleh.
        $lain = User::factory()->create(['role' => 'pic', 'unit_id' => Unit::create(['kode' => 'X', 'nama' => 'X', 'jenis' => 'unit'])->id]);
        $this->actingAs($lain)->get(route('unduh.rab.pdf', $this->rab))->assertForbidden();
    }

    public function test_unduh_pagu_dan_rekap(): void
    {
        $this->actingAs($this->admin)->post(route('pagu.versi.store'), ['tahap' => 'kebutuhan'])->assertSessionHasNoErrors();
        $res = $this->get(route('unduh.pagu.excel', PaguVersi::first()))->assertOk();
        $baris = collect($this->bacaXlsx($res)->getActiveSheet()->toArray(null, true, false));
        $this->assertTrue($baris->contains(fn ($r) => $r[0] === '022.12.WA' && (int) $r[5] === 9540000));
        $this->assertTrue($baris->contains(fn ($r) => $r[1] === 'JUMLAH' && (int) $r[5] === 9540000));

        $rekap = $this->bacaXlsx($this->get(route('unduh.rekap.excel', ['status' => 'diterima']))->assertOk());
        $this->assertSame(4, $rekap->getSheetCount());
        $this->actingAs($this->pic)->get(route('unduh.rekap.excel'))->assertForbidden();
        $this->actingAs($this->pic)->get(route('laporan.index'))->assertOk();
    }
}
