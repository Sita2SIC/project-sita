{{--
    BLADE COMPONENT: <x-stepper :aktif="2" />
    Penunjuk 4 langkah reservasi. aktif = nomor langkah yang sedang dibuka.
--}}
@props(['aktif' => 1])

@php
    $langkah = ['Pilih Layanan', 'Pilih Tanggal & Jam', 'Konfirmasi', 'Pembayaran'];
@endphp

<div class="stepper">
    @foreach ($langkah as $i => $nama)
        @php
            $no = $i + 1;
            $kelas = $no < $aktif ? 'selesai' : ($no == $aktif ? 'aktif' : '');
        @endphp
        <div class="stepper-item {{ $kelas }}">
            <span class="stepper-no">{{ $no < $aktif ? '✓' : $no }}</span>
            {{ $nama }}
        </div>
    @endforeach
</div>
