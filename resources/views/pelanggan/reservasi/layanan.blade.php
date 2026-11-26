@extends('layouts.pelanggan.app')

@section('title', 'Pilih Layanan | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Perawatan apa untuk hari Anda?</h1>
    <p class="bagian-sub mb-0">Pilih satu layanan. Kami akan membantu menemukan waktu terbaik untuk Anda.</p>

    <x-stepper :aktif="1" />

    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    <div class="row g-3">
        @forelse ($data as $item)
            <div class="col-md-6">
                <x-kartu-layanan :layanan="$item" />
            </div>
        @empty
            <p class="text-center text-muted py-5">Belum ada layanan yang tersedia.</p>
        @endforelse
    </div>
</div>
@endsection
