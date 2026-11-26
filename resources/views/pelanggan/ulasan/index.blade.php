@extends('layouts.pelanggan.app')

@section('title', 'Ulasan Saya | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Cerita Anda berarti.</h1>
    <p class="bagian-sub">Ulasan membantu kami merawat lebih baik.</p>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- Perawatan yang menunggu ulasan --}}
    <h2 class="mt-4 mb-3" style="font-size: 1.5rem;">Menunggu ulasan Anda</h2>
    <div class="row g-3">
        @forelse ($belumDiulas as $item)
            <div class="col-md-6">
                <div class="kartu-putih d-flex gap-3 align-items-center">
                    <img src="{{ $item->layanan->foto_url }}" alt="{{ $item->layanan->nama_layanan }}" style="width: 90px; height: 70px; object-fit: cover; border-radius: 8px;">
                    <div class="flex-grow-1">
                        <strong class="d-block">{{ $item->layanan->nama_layanan }}</strong>
                        <small class="text-muted">{{ $item->tanggal_reservasi->translatedFormat('d F Y') }}</small>
                    </div>
                    <a href="{{ route('pelanggan.ulasan.create', $item) }}" class="btn btn-noona btn-sm">Beri Ulasan</a>
                </div>
            </div>
        @empty
            <p class="text-muted small">Tidak ada perawatan yang menunggu ulasan.</p>
        @endforelse
    </div>

    {{-- Ulasan yang pernah ditulis --}}
    <h2 class="mt-5 mb-3" style="font-size: 1.5rem;">Ulasan saya</h2>
    <div class="row g-3">
        @forelse ($ulasanSaya as $item)
            <div class="col-md-6">
                <div class="testimoni">
                    <div class="d-flex justify-content-between">
                        <x-bintang :rating="$item->rating" />
                        <x-status-badge :status="$item->status" />
                    </div>
                    <p>{{ $item->komentar }}</p>
                    <small class="text-muted">{{ $item->reservasi->layanan->nama_layanan }} &middot; {{ $item->tanggal_ulasan->translatedFormat('d F Y') }}</small>
                </div>
            </div>
        @empty
            <p class="text-muted small">Anda belum menulis ulasan.</p>
        @endforelse
    </div>
</div>
@endsection
