@extends('layouts.pelanggan.app')

@section('title', 'Pilih Jadwal | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Temukan waktu terbaik.</h1>
    <p class="bagian-sub mb-0">Pilih tanggal dan jam kunjungan yang tersedia.</p>

    <x-stepper :aktif="2" />

    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="kartu-putih">
                <h3>Pilih Tanggal &amp; Jam</h3>

                {{-- Kalender bulan: setiap tanggal adalah link yang memuat ulang halaman dengan ?tanggal= --}}
                <div class="d-flex justify-content-between align-items-center my-3">
                    <a href="{{ route('pelanggan.reservasi.jadwal', [$layanan, 'bulan' => $bulanLalu]) }}" class="btn btn-outline-noona btn-sm">&lsaquo;</a>
                    <strong>{{ $namaBulan }}</strong>
                    <a href="{{ route('pelanggan.reservasi.jadwal', [$layanan, 'bulan' => $bulanDepan]) }}" class="btn btn-outline-noona btn-sm">&rsaquo;</a>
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
                                            <a href="{{ route('pelanggan.reservasi.jadwal', [$layanan, 'tanggal' => $hari['tanggal'], 'bulan' => $bulan]) }}"
                                               class="{{ $hari['terpilih'] ? 'terpilih' : '' }}">{{ $hari['angka'] }}</a>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <hr>

                {{-- Pilihan jam: baru tampil setelah tanggal dipilih --}}
                @if ($tanggal)
                    <p class="fw-semibold small mb-1">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>

                    <form method="GET" action="{{ route('pelanggan.reservasi.konfirmasi', $layanan) }}">
                        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                        <div class="slot-grid">
                            @foreach ($slot as $s)
                                <label class="slot {{ $s['status'] != 'tersedia' ? 'nonaktif' : '' }}"
                                       title="{{ $s['status'] == 'terisi' ? 'Jadwal sudah terisi' : ($s['status'] == 'lewat' ? 'Jam sudah lewat' : '') }}">
                                    <input type="radio" name="jam" value="{{ $s['jam'] }}" {{ $s['status'] != 'tersedia' ? 'disabled' : '' }} required>
                                    <span>{{ $s['jam'] }}</span>
                                </label>
                            @endforeach
                        </div>

                        <p class="small text-muted">Jam yang dicoret sudah terisi atau sudah lewat. Reservasi terakhir 60 menit sebelum salon tutup.</p>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('pelanggan.layanan') }}" class="btn btn-outline-noona">Kembali</a>
                            <button type="submit" class="btn btn-noona">Konfirmasi Reservasi</button>
                        </div>
                    </form>
                @else
                    <p class="text-muted small mb-0">Pilih tanggal pada kalender untuk melihat jam yang tersedia.</p>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            @include('pelanggan.reservasi._ringkasan', ['jam' => null])
        </div>
    </div>
</div>
@endsection
