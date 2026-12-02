@extends('layouts.guest.app')

@section('title', 'Akses ditolak | Noona Salon')

@section('content')
<section class="hero">
    <div class="container text-center py-5">
        <p class="eyebrow">Kode 403</p>
        <h1 class="bagian-judul" style="font-size: 2.6rem;">Akses ditolak.</h1>
        <p class="bagian-sub mb-4">{{ $exception->getMessage() ?: 'Anda tidak memiliki akses ke halaman ini.' }}</p>
        <a href="{{ route('beranda') }}" class="btn btn-noona px-4">Kembali ke Beranda</a>
    </div>
</section>
@endsection
