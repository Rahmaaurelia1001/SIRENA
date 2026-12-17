<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 16mm 12mm 16mm 12mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 7.5pt; color: #0f172a; }
    .kop { text-align: center; border-bottom: 2px solid #0f3f36; padding-bottom: 6px; margin-bottom: 10px; }
    .kop .b1 { font-size: 9pt; font-weight: bold; }
    .kop .b2 { font-size: 11pt; font-weight: bold; color: #0f3f36; }
    .kop .al { font-size: 7pt; color: #475569; }
    h1 { font-size: 11pt; color: #0f3f36; margin: 0 0 3px; }
    .ket { color: #475569; font-size: 7pt; margin: 0; }
    table.d { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.d th { background: #0f3f36; color: #fff; font-size: 6.8pt; padding: 4px 3px; border: 0.5px solid #0f3f36; }
    table.d td { border: 0.5px solid #cbd5e1; padding: 2.5px 3px; vertical-align: top; }
    .r { text-align: right; white-space: nowrap; }
    .putus { page-break-before: always; }
    .ttd { width: 100%; margin-top: 22px; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; vertical-align: top; }
    .ttd .nama { margin-top: 46px; font-weight: bold; text-decoration: underline; }
    .kaki { color: #94a3b8; font-size: 6.5pt; margin-top: 10px; }
</style>
</head>
<body>
@foreach ($tabel as $t)
    <div class="{{ $loop->first ? '' : 'putus' }}">
        <div class="kop">
            @if ($kop['kop_baris_1'])<div class="b1">{{ $kop['kop_baris_1'] }}</div>@endif
            @if ($kop['kop_baris_2'])<div class="b1">{{ $kop['kop_baris_2'] }}</div>@endif
            @if ($kop['nama_satker'])<div class="b2">{{ $kop['nama_satker'] }}</div>@endif
            @if ($kop['alamat'])<div class="al">{{ $kop['alamat'] }}</div>@endif
        </div>
        <h1>{{ $t->judul }}</h1>
        @foreach ($t->keterangan as $k)<p class="ket">{{ $k }}</p>@endforeach

        <table class="d">
            @php
                $kepala = [];
                foreach ($t->kolom as $k) {
                    if ($k['label'] === '' && $kepala) { $kepala[count($kepala) - 1]['span']++; } else { $kepala[] = ['label' => $k['label'], 'span' => 1]; }
                }
            @endphp
            <thead><tr>@foreach ($kepala as $h)<th @if ($h['span'] > 1) colspan="{{ $h['span'] }}" @endif>{{ $h['label'] }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($t->baris as $b)
                    @php [$warna, $tebal] = $gaya[$b['gaya']] ?? [null, false]; $total = $b['gaya'] === 'total'; @endphp
                    <tr style="{{ $warna ? 'background:#'.$warna.';' : '' }}{{ $tebal ? 'font-weight:bold;' : '' }}{{ $total ? 'color:#fff;' : '' }}">
                        @foreach ($t->kolom as $i => $k)
                            @php $v = $b['sel'][$i] ?? null; @endphp
                            @if ($k['tipe'] === 'angka')
                                <td class="r">{{ is_numeric($v) ? number_format($v, 0, ',', '.') : $v }}</td>
                            @elseif ($k['tipe'] === 'desimal')
                                <td class="r">{{ is_numeric($v) ? \App\Services\Laporan\LaporanData::angka($v) : $v }}</td>
                            @else
                                <td>{{ $v }}</td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($t->ttd)
            <table class="ttd">
                <tr><td></td><td>{{ $kop['kota'] ? $kop['kota'].', ' : '' }}{{ now()->translatedFormat('d F Y') }}</td></tr>
                <tr>
                    @foreach ($t->ttd as $p)
                        <td>{{ $p['kata'] }}<br>{{ $p['jabatan'] }}<div class="nama">{{ $p['nama'] ?: '..............................' }}</div>@if ($p['nip'])NIP {{ $p['nip'] }}@endif</td>
                    @endforeach
                </tr>
            </table>
        @endif
        <p class="kaki">Dicetak dari SIRENA pada {{ now()->translatedFormat('d F Y H:i') }}</p>
    </div>
@endforeach
</body>
</html>
