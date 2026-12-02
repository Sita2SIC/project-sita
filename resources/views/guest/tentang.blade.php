@extends('layouts.guest.app')

@section('title', 'Tentang & Kontak | Noona Salon by Cortis')

@section('content')
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <p class="eyebrow">Cortis Pekanbaru</p>
                <h1 class="bagian-judul" style="font-size: 2.6rem; line-height: 1.2;">Tempat Anda merasa menjadi diri sendiri.</h1>
                <p class="lead-noona mt-3">Noona lahir dari keyakinan sederhana: merawat diri bukan kemewahan, melainkan cara untuk kembali merasa utuh. Kami menghadirkan perawatan personal yang mengutamakan kenyamanan, kebersihan, dan perhatian pada detail.</p>
                <p class="lead-noona">Di setiap kunjungan, tim kami mendengarkan kebutuhan Anda terlebih dahulu. Tak ada standar kecantikan yang harus dikejar, hanya ruang tenang untuk merawat diri dengan cara Anda sendiri.</p>

                <blockquote class="kutipan">
                    &ldquo;Cantik dimulai dari rasa nyaman.&rdquo;
                    <footer>Tim Noona Salon by Cortis</footer>
                </blockquote>
            </div>
            <div class="col-lg-6">
                <img src="{{ asset('images/salon-interior.jpg') }}" alt="Ruang perawatan Noona Salon" class="foto-ruang">
            </div>
        </div>
    </div>
</section>

<section class="bagian" id="kontak">
    <div class="container">
        <h2 class="bagian-judul">Mari berkunjung.</h2>
        <p class="bagian-sub mb-4">Kami siap menyambut Anda di ruang kami.</p>

        <div class="row g-4 info-kontak">
            <div class="col-md-4">
                <strong>Alamat</strong>
                <p>Jl. Geso 6, Umban Sari Atas<br>Rumbai, 28265</p>
            </div>
            <div class="col-md-4">
                <strong>Jam operasional</strong>
                <p>Senin-Sabtu &middot; 09.00-19.00<br>Minggu &middot; 10.00-17.00</p>
                <p class="text-muted small">Reservasi terakhir 60 menit sebelum tutup.</p>
            </div>
            <div class="col-md-4">
                <strong>Hubungi kami</strong>
                <p>WhatsApp &middot; 0812-3456-7890<br>noonasalon@gmail.com</p>
            </div>
        </div>
    </div>
</section>
@endsection
