<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>RAB {{ $rab->subKomponen->kode }} {{ $rab->subKomponen->uraian }}</title>
<style>
    @page { margin: 22mm 14mm 18mm 14mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8.5pt; color: #0f172a; }
    h1 { font-size: 13pt; color: #0f3f36; margin: 0 0 2px; }
    .muted { color: #64748b; font-size: 7.5pt; }
    table { width: 100%; border-collapse: collapse; }
    .jalur td { padding: 1px 4px 1px 0; vertical-align: top; }
    .jalur td.l { width: 95px; white-space: nowrap; font-weight: bold; color: #13604f; }
    .jalur td.k { width: 90px; font-family: DejaVu Sans Mono, monospace; }
    .rab { margin-top: 10px; }
    .rab th { background: #0f3f36; color: #fff; font-size: 7.5pt; padding: 5px 4px; text-transform: uppercase; }
    .rab td { border-bottom: 0.5px solid #cbd5e1; padding: 3.5px 4px; vertical-align: top; }
    .rab tr.akun td { background: #e6f4ee; font-weight: bold; }
    .rab tr.kel td { font-weight: bold; }
    .rab tr.total td { background: #0f3f36; color: #fff; font-weight: bold; }
    .r { text-align: right; white-space: nowrap; }
    .c { text-align: center; }
    .ttd { margin-top: 26px; page-break-inside: avoid; }
    .ttd td { width: 50%; text-align: center; vertical-align: top; padding-top: 4px; }
    .ttd .nama { margin-top: 52px; font-weight: bold; text-decoration: underline; }
    .badge { display: inline-block; padding: 1px 6px; border-radius: 8px; background: #d8f3e6; color: #13604f; font-weight: bold; font-size: 7.5pt; }
</style>
</head>
<body>
    <h1>RINCIAN ANGGARAN BIAYA</h1>
    <div class="muted">TA {{ $rab->tahunAnggaran->tahun }} · {{ $rab->unit->label() }} · <span class="badge">{{ $rab->status_label }}</span></div>

    <table class="jalur" style="margin-top:8px">
        @foreach ($jalur as $k)
            <tr><td class="l">{{ $levels[$k->level] }}</td><td class="k">{{ $k->kode }}</td><td>{{ $k->uraian }}</td></tr>
        @endforeach
        <tr><td class="l">Volume</td><td class="k">{{ rtrim(rtrim(number_format($rab->volume, 2, ',', '.'), '0'), ',') }}</td><td>{{ $rab->satuan }}</td></tr>
    </table>

    <table class="rab">
        <thead>
            @php $span = 3 * $nf - 1; @endphp
            <tr><th style="width:18px">No</th><th>Uraian</th><th colspan="{{ $span }}">Rincian</th><th style="width:34px" class="r">Vol</th><th style="width:34px">Sat</th><th style="width:70px" class="r">Harga</th><th style="width:80px" class="r">Jumlah</th><th style="width:26px">SD</th></tr>
        </thead>
        <tbody>
            @foreach ($baris as $b)
                @php $x = $b['row']; $pad = 4 + $b['depth'] * 10; @endphp
                @if ($x->jenis === 'akun')
                    <tr class="akun"><td></td><td colspan="{{ $span + 4 }}">{{ $x->akun?->kode }} {{ $x->akun?->uraian }}</td><td class="r">{{ number_format($x->jumlah, 0, ',', '.') }}</td><td></td></tr>
                @elseif ($x->jenis === 'kelompok')
                    <tr class="kel"><td></td><td colspan="{{ $span + 4 }}" style="padding-left: {{ $pad }}px">{{ $x->uraian }}</td><td class="r">{{ number_format($x->jumlah, 0, ',', '.') }}</td><td></td></tr>
                @else
                    <tr>
                        <td>{{ $b['no'] }}</td>
                        <td style="padding-left: {{ $pad }}px">- {{ $x->uraian }}@if ($x->catatan)<br><span class="muted">{{ $x->catatan }}</span>@endif</td>
                        @for ($k = 0; $k < $nf; $k++)
                            @if ($k > 0)<td class="c muted" style="width:8px">{{ isset($b['f'][$k]) ? 'x' : '' }}</td>@endif
                            <td class="r" style="width:26px">{{ $b['f'][$k][0] ?? '' }}</td>
                            <td style="width:30px">{{ $b['f'][$k][1] ?? '' }}</td>
                        @endfor
                        <td class="r">{{ rtrim(rtrim(number_format($x->volume, 2, ',', '.'), '0'), ',') }}</td>
                        <td>{{ $x->satuan }}</td>
                        <td class="r">{{ number_format($x->harga_satuan, 0, ',', '.') }}</td>
                        <td class="r">{{ number_format($x->jumlah, 0, ',', '.') }}</td>
                        <td>{{ $sd[$x->sumber_dana_id] ?? '' }}</td>
                    </tr>
                @endif
            @endforeach
            <tr class="total"><td></td><td colspan="{{ $span + 4 }}">JUMLAH</td><td class="r">{{ number_format($rab->total, 0, ',', '.') }}</td><td></td></tr>
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>Disusun oleh,<br>{{ $pic?->role_label ?? 'PIC Unit' }} {{ $rab->unit->kode }}<div class="nama">{{ $pic?->name ?? '..............................' }}</div>@if ($pic?->nip)NIP {{ $pic->nip }}@endif</td>
            <td>{{ $penyetuju ? 'Disetujui '.$penyetujuWaktu.',' : 'Disetujui oleh,' }}<br>{{ $penyetuju?->role_label ?? 'Kabid/Kabag' }} {{ $rab->unit->approvingUnit()?->nama }}<div class="nama">{{ $penyetuju?->name ?? '..............................' }}</div>@if ($penyetuju?->nip)NIP {{ $penyetuju->nip }}@endif</td>
        </tr>
    </table>

    <p class="muted" style="margin-top:18px">Dicetak dari SIRENA pada {{ now()->translatedFormat('d F Y H:i') }}.</p>
</body>
</html>
