@extends('layouts.guest.app')

@section('title', 'Ulasan | Noona Salon by Cortis')

@section('content')
<section class="hero pb-5">
    <div class="container">
        <p class="eyebrow">Cerita pelanggan</p>
        <h1 class="bagian-judul" style="font-size: 2.6rem;">Kata mereka tentang Noona.</h1>
        <p class="bagian-sub mb-4">Pengalaman nyata dari pelanggan yang mempercayakan perawatannya kepada kami.</p>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="kartu-putih text-center h-100">
                    <div style="font-family: 'Playfair Display', serif; font-size: 3.2rem; line-height: 1.1;">{{ $jumlah > 0 ? number_format($rata, 1, ',', '.') : '-' }}</div>
                    <x-bintang :rating="(int) round($rata ?? 0)" />
                    <div class="small text-muted mt-1">Dari {{ $jumlah }} ulasan terverifikasi</div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="kartu-putih h-100">
                    <h3>Kepuasan yang terasa</h3>
                    @foreach ($sebaran as $bintang => $n)
                        <div class="sebaran-baris">
                            <span>{{ $bintang }} &#9733;</span>
                            <div class="progress">
                                <div class="progress-bar" style="width: {{ $jumlah > 0 ? round($n / $jumlah * 100) : 0 }}%"></div>
                            </div>
                            <span>{{ $n }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Filter rating --}}
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="{{ route('ulasan') }}" class="chip {{ request('rating') ? '' : 'aktif' }}">Semua rating</a>
            @for ($i = 5; $i >= 1; $i--)
                <a href="{{ route('ulasan', ['rating' => $i]) }}" class="chip {{ request('rating') == $i ? 'aktif' : '' }}">{{ $i }} bintang</a>
            @endfor
        </div>

        <div class="row g-3">
            @forelse ($data as $item)
                <div class="col-md-6">
                    <div class="testimoni">
                        <x-bintang :rating="$item->rating" />
                        <p>{{ $item->komentar }}</p>
                        <div class="testimoni-nama">
                            <span class="avatar-inisial">{{ $item->user->inisial }}</span>
                            <div>
                                <strong>{{ $item->user->nama_lengkap }}</strong>
                                <small>{{ $item->reservasi->layanan->nama_layanan }} &middot; {{ $item->tanggal_ulasan->translatedFormat('d F Y') }}</small>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-center text-muted py-5">Belum ada ulasan.</p>
            @endforelse
        </div>

        <div class="mt-4">
            {{ $data->links('pagination::bootstrap-5') }}
        </div>
    </div>
</section>
@endsection
