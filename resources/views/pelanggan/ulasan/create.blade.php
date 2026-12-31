@extends('layouts.pelanggan.app')

@section('title', 'Beri Ulasan | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Bagaimana pengalaman Anda?</h1>
    <p class="bagian-sub mb-4">Cerita Anda membantu kami merawat lebih baik.</p>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            {{-- enctype multipart wajib karena ada unggah foto --}}
            <form action="{{ route('pelanggan.ulasan.store', $reservasi) }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="kartu-putih">
                    <h3>Ulasan Anda</h3>

                    <label class="form-label small fw-semibold mt-2">Rating perawatan</label>
                    <div>
                        <div class="rating-input">
                            @for ($i = 5; $i >= 1; $i--)
                                <input type="radio" id="bintang{{ $i }}" name="rating" value="{{ $i }}" {{ old('rating') == $i ? 'checked' : '' }} required>
                                <label for="bintang{{ $i }}" title="{{ $i }} bintang">&#9733;</label>
                            @endfor
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="komentar" class="form-label small fw-semibold">Ceritakan pengalaman Anda</label>
                        <textarea id="komentar" name="komentar" rows="5" maxlength="1000" class="form-control"
                                  placeholder="Bagaimana hasil perawatan, pelayanan, dan suasana salon?" oninput="hitung(this)" required>{{ old('komentar') }}</textarea>
                        <div class="form-text"><span id="jumlah">{{ strlen(old('komentar', '')) }}</span> / 1000 karakter</div>
                    </div>

                    <div class="mt-3">
                        <label for="foto" class="form-label small fw-semibold">Foto perawatan (opsional)</label>
                        <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png" class="form-control">
                        <div class="form-text">JPG atau PNG, maksimal 2 MB.</div>
                    </div>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="{{ route('pelanggan.reservasi.index') }}" class="btn btn-outline-noona">Batal</a>
                        <button type="submit" class="btn btn-noona">Kirim Ulasan</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            <div class="kartu-putih ringkasan">
                <img src="{{ $reservasi->layanan->foto_url }}" alt="{{ $reservasi->layanan->nama_layanan }}">
                <x-status-badge status="selesai" />
                <h3 class="mt-2">{{ $reservasi->layanan->nama_layanan }}</h3>
                <div class="baris"><span>Tanggal</span><span>{{ $reservasi->tanggal_reservasi->translatedFormat('d F Y') }}</span></div>
                <div class="baris"><span>Penata rambut</span><span>{{ $reservasi->stylist->nama_stylist ?? '-' }}</span></div>
                <div class="baris"><span>Pelanggan</span><span>{{ Auth::user()->nama_lengkap }}</span></div>
                <div class="baris"><span>Harga</span><span>Rp{{ number_format($reservasi->layanan->harga, 0, ',', '.') }}</span></div>
            </div>
        </div>
    </div>
</div>

<script>
    // Menghitung jumlah karakter komentar
    function hitung(el) {
        document.getElementById('jumlah').textContent = el.value.length;
    }
</script>
@endsection
