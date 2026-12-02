@extends('layouts.guest.app')

@section('title', 'Halaman tidak ditemukan. | Noona Salon')

@section('content')
<section class="hero">
    <div class="container text-center py-5">
        <p class="eyebrow">Kode 404</p>
        <h1 class="bagian-judul" style="font-size: 2.6rem;">Halaman tidak ditemukan.</h1>
        <p class="bagian-sub mb-4">Alamat yang Anda buka tidak tersedia atau sudah dipindahkan.</p>
        <a href="{{ route('beranda') }}" class="btn btn-noona px-4">Kembali ke Beranda</a>
    </div>
</section>
@endsection
