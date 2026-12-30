@extends('layouts.admin.app')

@section('title', 'Tambah Reservasi | Noona Salon')

@section('content')
@php $modeLama = old('mode_pelanggan', 'terdaftar'); @endphp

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

                <div class="mb-3">
                    <label class="form-label d-block">Jenis pelanggan</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode_pelanggan" id="modeTerdaftar" value="terdaftar" {{ $modeLama == 'terdaftar' ? 'checked' : '' }}>
                        <label class="form-check-label" for="modeTerdaftar">Pelanggan terdaftar</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="mode_pelanggan" id="modeBaru" value="baru" {{ $modeLama == 'baru' ? 'checked' : '' }}>
                        <label class="form-check-label" for="modeBaru">Pelanggan baru (ketik manual)</label>
                    </div>
                </div>

                {{-- Mode pelanggan terdaftar --}}
                <div id="blokPelangganTerdaftar" class="mb-3">
                    <label for="id_user" class="form-label">Pelanggan</label>
                    <select id="id_user" name="id_user" class="form-select">
                        <option value="">Pilih pelanggan</option>
                        @foreach ($pelanggan as $p)
                            <option value="{{ $p->id_user }}" {{ old('id_user') == $p->id_user ? 'selected' : '' }}>{{ $p->nama_lengkap }} ({{ $p->no_hp }})</option>
                        @endforeach
                    </select>
                </div>

                {{-- Mode pelanggan baru (walk-in / telepon) --}}
                <div id="blokPelangganBaru" class="row" style="display: none;">
                    <div class="col-md-4 mb-3">
                        <label for="nama_lengkap" class="form-label">Nama lengkap</label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" class="form-control" maxlength="100" placeholder="Nama pelanggan">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="no_hp" class="form-label">No. HP</label>
                        <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" class="form-control" placeholder="081234567890">
                        <div class="form-text">Jika nomor HP sudah ada, sistem otomatis memakai pelanggan tersebut.</div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="email" class="form-label">Email (opsional)</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="Kosongkan jika tidak ada">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-3">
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
                            @foreach ($slotList as $s)
                                <option value="{{ $s['jam'] }}"
                                        {{ $s['status'] != 'tersedia' ? 'disabled' : '' }}
                                        {{ ($s['status'] == 'tersedia' && old('jam_reservasi') == $s['jam']) ? 'selected' : '' }}>
                                    {{ $s['jam'] }}{{ $s['status'] == 'terisi' ? ' (terisi)' : ($s['status'] == 'lewat' ? ' (lewat)' : '') }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text" id="infoSlot">Daftar jam diperbarui otomatis saat tanggal diubah.</div>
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

<script>
    (function () {
        // Toggle mode pelanggan terdaftar vs pelanggan baru
        var radioTerdaftar = document.getElementById('modeTerdaftar');
        var radioBaru = document.getElementById('modeBaru');
        var blokTerdaftar = document.getElementById('blokPelangganTerdaftar');
        var blokBaru = document.getElementById('blokPelangganBaru');
        var inputUser = document.getElementById('id_user');
        var inputNama = document.getElementById('nama_lengkap');
        var inputHp = document.getElementById('no_hp');

        function aturMode() {
            var baru = radioBaru.checked;
            blokTerdaftar.style.display = baru ? 'none' : '';
            blokBaru.style.display = baru ? '' : 'none';
            inputUser.required = !baru;
            inputNama.required = baru;
            inputHp.required = baru;
        }

        radioTerdaftar.addEventListener('change', aturMode);
        radioBaru.addEventListener('change', aturMode);
        aturMode();

        // Muat slot jam secara dinamis berdasarkan tanggal
        var inputTanggal = document.getElementById('tanggal_reservasi');
        var selectJam = document.getElementById('jam_reservasi');
        var infoSlot = document.getElementById('infoSlot');
        var urlSlot = @json(route('admin.reservasi.slot'));
        var jamAwal = @json(old('jam_reservasi'));

        function muatSlot(jamPilihan) {
            var tanggal = inputTanggal.value;
            if (!tanggal) return;

            infoSlot.textContent = 'Memuat slot jam...';

            fetch(urlSlot + '?tanggal=' + encodeURIComponent(tanggal))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    var slot = data.slot || [];
                    selectJam.innerHTML = '';

                    var adaTersedia = false;
                    slot.forEach(function (s) {
                        var opt = document.createElement('option');
                        opt.value = s.jam;

                        if (s.status === 'terisi') {
                            opt.textContent = s.jam + ' (terisi)';
                            opt.disabled = true;
                        } else if (s.status === 'lewat') {
                            opt.textContent = s.jam + ' (lewat)';
                            opt.disabled = true;
                        } else {
                            opt.textContent = s.jam;
                            adaTersedia = true;
                            if (jamPilihan && jamPilihan === s.jam) {
                                opt.selected = true;
                            }
                        }
                        selectJam.appendChild(opt);
                    });

                    if (!adaTersedia) {
                        infoSlot.textContent = 'Tidak ada slot jam yang tersedia pada tanggal ini.';
                    } else {
                        infoSlot.textContent = 'Jam yang terisi atau lewat tidak dapat dipilih. Server tetap memvalidasi ulang saat disimpan.';
                    }
                })
                .catch(function () {
                    infoSlot.textContent = 'Gagal memuat slot jam. Silakan coba lagi.';
                });
        }

        inputTanggal.addEventListener('change', function () {
            muatSlot('');
        });

        muatSlot(jamAwal);
    })();
</script>
@endsection
