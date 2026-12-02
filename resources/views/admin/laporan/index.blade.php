@extends('layouts.admin.app')

@section('title', 'Laporan | Noona Salon')

@section('content')
@php
    $daftarBulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp

<div class="py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h1 class="judul-halaman">Laporan Salon</h1>
            <p class="mb-0 text-muted">Ringkasan reservasi dan pendapatan untuk keputusan yang lebih baik.</p>
        </div>
        <a href="{{ route('admin.laporan.pdf', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-outline-secondary">Export PDF</a>
    </div>

    {{-- Filter bulan dan tahun (method GET) --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="row g-2 mb-4 align-items-end">
        <div class="col-md-5">
            <label for="bulan" class="form-label small fw-semibold">Pilih bulan</label>
            <select id="bulan" name="bulan" class="form-select">
                @foreach ($daftarBulan as $nomor => $nama)
                    <option value="{{ $nomor }}" {{ $bulan == $nomor ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label for="tahun" class="form-label small fw-semibold">Pilih tahun</label>
            <select id="tahun" name="tahun" class="form-select">
                @foreach ($daftarTahun as $th)
                    <option value="{{ $th }}" {{ $tahun == $th ? 'selected' : '' }}>{{ $th }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-primary">Terapkan</button>
        </div>
    </form>

    <div class="row g-3 mb-3">

        {{-- Tren pendapatan per hari dalam minggu --}}
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="judul-kartu">Tren pendapatan mingguan</h2>
                    <p class="text-muted small mb-2">Pendapatan (rupiah) per hari &middot; Skala 0&ndash;Rp{{ number_format($skala, 0, ',', '.') }}</p>

                    <div class="grafik">
                        @foreach ($grafik as $g)
                            <div class="grafik-kolom">
                                <div class="grafik-batang {{ $g['tertinggi'] ? 'aktif' : '' }}"
                                     style="height: {{ $g['tinggi'] }}px"
                                     title="Rp{{ number_format($g['nilai'], 0, ',', '.') }}"></div>
                                <span class="grafik-label">{{ $g['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Total reservasi --}}
        <div class="col-lg-3 col-6">
            <div class="kartu-stat">
                <span class="kartu-label">Total Reservasi</span>
                <div class="angka">{{ $totalReservasi }}</div>
                <div class="ket">{{ $totalSelesai }} selesai &middot; {{ $totalBatal }} dibatalkan</div>
            </div>
        </div>

        {{-- DP dibanding lunas --}}
        <div class="col-lg-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h2 class="judul-kartu">DP vs Lunas</h2>

                    <div class="small mb-1">DP &middot; {{ $persenDp }}%</div>
                    <div class="progress progres-laporan mb-3"><div class="progress-bar" style="width: {{ $persenDp }}%"></div></div>

                    <div class="small mb-1">Lunas &middot; {{ $persenLunas }}%</div>
                    <div class="progress progres-laporan mb-3"><div class="progress-bar" style="width: {{ $persenLunas }}%"></div></div>

                    <p class="small text-muted mb-0">Perbandingan pendapatan dari DP dan pelunasan bulan ini.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Rincian pendapatan per tanggal --}}
    <div class="card border-0 shadow-sm">
        <div class="card-body pb-0">
            <h2 class="judul-kartu">Rincian pendapatan {{ $namaBulan }}</h2>
        </div>
        <div class="table-responsive">
            <table class="table tabel-noona mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Tanggal</th>
                        <th>Reservasi</th>
                        <th>Selesai</th>
                        <th>DP diterima</th>
                        <th>Lunas diterima</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rincian as $baris)
                        <tr>
                            <td class="ps-3">{{ $baris['tanggal']->translatedFormat('d M Y') }}</td>
                            <td>{{ $baris['reservasi'] }}</td>
                            <td>{{ $baris['selesai'] }}</td>
                            <td>Rp{{ number_format($baris['dp'], 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($baris['lunas'], 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($baris['total'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data pada bulan ini.</td></tr>
                    @endforelse
                </tbody>
                @if (count($rincian) > 0)
                    <tfoot>
                        <tr class="tabel-total">
                            <td class="ps-3" colspan="3">Total pendapatan</td>
                            <td>Rp{{ number_format($totalDp, 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($totalLunas, 0, ',', '.') }}</td>
                            <td>Rp{{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
