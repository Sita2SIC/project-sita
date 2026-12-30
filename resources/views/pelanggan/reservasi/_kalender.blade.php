{{--
    PARTIAL VIEW: kalender bulan untuk memilih tanggal (jadwal baru & ubah jadwal)
    Variabel: $routeKalender, $paramKalender, $bulan, $namaBulan, $bulanLalu, $bulanDepan, $kalender
--}}
<div class="d-flex justify-content-between align-items-center my-3">
    <a href="{{ route($routeKalender, array_merge($paramKalender, ['bulan' => $bulanLalu])) }}" class="btn btn-outline-noona btn-sm">&lsaquo;</a>
    <strong>{{ $namaBulan }}</strong>
    <a href="{{ route($routeKalender, array_merge($paramKalender, ['bulan' => $bulanDepan])) }}" class="btn btn-outline-noona btn-sm">&rsaquo;</a>
</div>

<table class="kalender">
    <thead>
        <tr><th>Sen</th><th>Sel</th><th>Rab</th><th>Kam</th><th>Jum</th><th>Sab</th><th>Min</th></tr>
    </thead>
    <tbody>
        @foreach ($kalender as $minggu)
            <tr>
                @foreach ($minggu as $hari)
                    <td>
                        @if (! $hari['bulanIni'])
                            <span class="hari luar">{{ $hari['angka'] }}</span>
                        @elseif ($hari['lewat'])
                            <span class="hari nonaktif">{{ $hari['angka'] }}</span>
                        @else
                            <a href="{{ route($routeKalender, array_merge($paramKalender, ['tanggal' => $hari['tanggal'], 'bulan' => $bulan])) }}"
                               class="{{ $hari['terpilih'] ? 'terpilih' : '' }}">{{ $hari['angka'] }}</a>
                        @endif
                    </td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
