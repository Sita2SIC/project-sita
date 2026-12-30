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
                @include('pelanggan.reservasi._kalender', [
                    'routeKalender' => 'pelanggan.reservasi.jadwal',
                    'paramKalender' => [$layanan],
                ])

                <hr>

                {{-- Pilihan jam: baru tampil setelah tanggal dipilih --}}
                @if ($tanggal)
                    <p class="fw-semibold small mb-1">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>

                    <form method="GET" action="{{ route('pelanggan.reservasi.konfirmasi', $layanan) }}">
                        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                        @include('pelanggan.reservasi._slot', ['jamTerpilih' => null])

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
