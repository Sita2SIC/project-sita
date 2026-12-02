@extends('layouts.guest.app')

@section('title', 'Sesi Anda sudah berakhir. | Noona Salon')

@section('content')
<section class="hero">
    <div class="container text-center py-5">
        <p class="eyebrow">Kode 419</p>
        <h1 class="bagian-judul" style="font-size: 2.6rem;">Sesi Anda sudah berakhir.</h1>
        <p class="bagian-sub mb-4">Silakan muat ulang halaman, lalu coba lagi.</p>
        <a href="{{ route('beranda') }}" class="btn btn-noona px-4">Kembali ke Beranda</a>
    </div>
</section>
@endsection
