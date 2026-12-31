@extends('layouts.admin.app')

@section('title', 'Edit Reservasi | Noona Salon')

@section('content')
@php
    $tanggalAsli = $reservasi->tanggal_reservasi->toDateString();
    $jamAsli = substr($reservasi->jam_reservasi, 0, 5);
    $tanggalDipilih = old('tanggal_reservasi', $tanggalAsli);
    $jamDipilih = old('jam_reservasi', $jamAsli);
@endphp

<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Edit reservasi.</h1>
        <p class="mb-0 text-muted">{{ $reservasi->kode_reservasi }} &middot; {{ $reservasi->user->nama_lengkap }} &middot; {{ $reservasi->layanan->nama_layanan }}</p>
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
            <form action="{{ route('admin.reservasi.update', $reservasi) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="tanggal_reservasi" class="form-label">Tanggal</label>
                        <input type="date" id="tanggal_reservasi" name="tanggal_reservasi"
                               value="{{ $tanggalDipilih }}" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="jam_reservasi" class="form-label">Jam</label>
                        <select id="jam_reservasi" name="jam_reservasi" class="form-select" required>
                            @foreach ($slotList as $s)
                                @php
                                    $adalahJamAsli = ($tanggalDipilih === $tanggalAsli && $s['jam'] === $jamAsli);
                                    $nonaktif = ($s['status'] != 'tersedia' && ! $adalahJamAsli);
                                @endphp
                                <option value="{{ $s['jam'] }}"
                                        {{ $nonaktif ? 'disabled' : '' }}
                                        {{ (! $nonaktif && $jamDipilih == $s['jam']) ? 'selected' : '' }}>
                                    {{ $s['jam'] }}{{ $nonaktif ? ($s['status'] == 'terisi' ? ' (terisi)' : ' (lewat)') : '' }}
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
                                <option value="{{ $nilai }}" {{ old('status_reservasi', $reservasi->status_reservasi) == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="status_pembayaran" class="form-label">Status pembayaran</label>
                        <select id="status_pembayaran" name="status_pembayaran" class="form-select" required>
                            @foreach (['belum_bayar' => 'Belum Bayar', 'menunggu_konfirmasi' => 'Menunggu Konfirmasi', 'dp' => 'DP diterima', 'lunas' => 'Lunas'] as $nilai => $teks)
                                <option value="{{ $nilai }}" {{ old('status_pembayaran', $reservasi->pembayaran->status_pembayaran ?? 'belum_bayar') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="catatan" class="form-label">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="form-control">{{ old('catatan', $reservasi->catatan) }}</textarea>
                </div>

                <div class="d-flex gap-2">
                    <a href="{{ route('admin.reservasi.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        var inputTanggal = document.getElementById('tanggal_reservasi');
        var selectJam = document.getElementById('jam_reservasi');
        var infoSlot = document.getElementById('infoSlot');
        var urlSlot = @json(route('admin.reservasi.slot'));
        var idReservasi = @json($reservasi->id_reservasi);
        var tanggalAsli = @json($tanggalAsli);
        var jamAsli = @json($jamAsli);
        var jamAwal = @json($jamDipilih);

        function muatSlot(jamPilihan) {
            var tanggal = inputTanggal.value;
            if (!tanggal) return;

            infoSlot.textContent = 'Memuat slot jam...';

            fetch(urlSlot + '?tanggal=' + encodeURIComponent(tanggal) + '&kecuali=' + encodeURIComponent(idReservasi))
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    var slot = data.slot || [];
                    selectJam.innerHTML = '';

                    var adaTersedia = false;
                    slot.forEach(function (s) {
                        var opt = document.createElement('option');
                        opt.value = s.jam;

                        // Jam asli reservasi ini tetap aktif pada tanggal aslinya
                        var adalahJamAsli = (tanggal === tanggalAsli && s.jam === jamAsli);

                        if (s.status !== 'tersedia' && !adalahJamAsli) {
                            opt.textContent = s.jam + (s.status === 'terisi' ? ' (terisi)' : ' (lewat)');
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
            muatSlot(inputTanggal.value === tanggalAsli ? jamAsli : '');
        });

        muatSlot(jamAwal);
    })();
</script>
@endsection
