@extends('layouts.admin.app')

@section('title', 'Tambah Reservasi | Noona Salon')

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Tambah reservasi baru.</h1>
        <p class="mb-0 text-muted">Catat pesanan pelanggan yang datang langsung atau memesan lewat telepon.</p>
    </div>

    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.reservasi.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="id_user" class="form-label">Pelanggan</label>
                        <select id="id_user" name="id_user" class="form-select" required>
                            <option value="">Pilih pelanggan</option>
                            @foreach ($pelanggan as $p)
                                <option value="{{ $p->id_user }}" {{ old('id_user') == $p->id_user ? 'selected' : '' }}>{{ $p->nama_lengkap }} ({{ $p->no_hp }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="id_layanan" class="form-label">Layanan</label>
                        <select id="id_layanan" name="id_layanan" class="form-select" required>
                            <option value="">Pilih layanan</option>
                            @foreach ($layanan as $l)
                                <option value="{{ $l->id_layanan }}" {{ old('id_layanan') == $l->id_layanan ? 'selected' : '' }}>{{ $l->nama_layanan }} - Rp{{ number_format($l->harga, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_reservasi" class="form-label">Tanggal</label>
                        <input type="date" id="tanggal_reservasi" name="tanggal_reservasi" value="{{ old('tanggal_reservasi', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="jam_reservasi" class="form-label">Jam</label>
                        <select id="jam_reservasi" name="jam_reservasi" class="form-select" required>
                            @foreach ($jamList as $jam)
                                <option value="{{ $jam }}" {{ old('jam_reservasi') == $jam ? 'selected' : '' }}>{{ $jam }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Jam yang sudah terisi akan ditolak saat disimpan.</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="status_reservasi" class="form-label">Status reservasi</label>
                        <select id="status_reservasi" name="status_reservasi" class="form-select" required>
                            @foreach (['menunggu' => 'Menunggu', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $nilai => $teks)
                                <option value="{{ $nilai }}" {{ old('status_reservasi', 'dikonfirmasi') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="status_pembayaran" class="form-label">Status pembayaran</label>
                        <select id="status_pembayaran" name="status_pembayaran" class="form-select" required>
                            @foreach (['belum_bayar' => 'Belum Bayar', 'dp' => 'DP diterima', 'lunas' => 'Lunas'] as $nilai => $teks)
                                <option value="{{ $nilai }}" {{ old('status_pembayaran', 'belum_bayar') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="catatan" class="form-label">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="form-control" placeholder="Catatan khusus dari pelanggan">{{ old('catatan') }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reservasi.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Reservasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
