@extends('layouts.admin.app')

@section('title', 'Kelola Pelanggan | Noona Salon')

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Kelola Pelanggan</h1>
        <p class="mb-0 text-muted">Kenali pelanggan dan riwayat perawatan mereka.</p>
    </div>

    {{-- Pencarian (method GET) --}}
    <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="mb-3">
        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama, email, atau nomor HP...">
    </form>

    <div class="row g-3">
        <div class="{{ $detail ? 'col-lg-8' : 'col-12' }}">
            <div class="card border-0 shadow-sm">
                <div class="table-responsive">
                    <table class="table tabel-noona mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">Pelanggan</th>
                                <th>No. HP</th>
                                <th>Reservasi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $item)
                                @php
                                    $isTamu = str_starts_with($item->username, 'tamu-');
                                    $emailPlaceholder = str_ends_with($item->email, '@noona.invalid');
                                @endphp
                                <tr class="{{ $detail && $detail->id_user == $item->id_user ? 'table-active' : '' }}">
                                    <td class="ps-3">
                                        {{ $item->nama_lengkap }}
                                        @if ($isTamu)
                                            <span class="badge bg-light text-dark border ms-1" style="font-size: 0.7rem;">Walk-in / Tamu</span>
                                        @endif
                                        @if (! $emailPlaceholder)
                                            <br><small class="text-muted">{{ $item->email }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item->no_hp }}</td>
                                    <td>{{ $item->reservasi_count }}</td>
                                    <td>
                                        <a href="{{ route('admin.pelanggan.index', ['lihat' => $item->id_user, 'search' => request('search'), 'page' => request('page')]) }}" class="aksi-link">Lihat detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">Pelanggan tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-3">
                {{ $data->links('pagination::bootstrap-5') }}
            </div>
        </div>

        {{-- Panel detail pelanggan --}}
        @if ($detail)
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm panel-detail">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h2 class="judul-kartu">Detail Pelanggan</h2>
                            <a href="{{ route('admin.pelanggan.index', ['search' => request('search'), 'page' => request('page')]) }}" class="text-muted" aria-label="Tutup">&times;</a>
                        </div>

                        <div class="text-center my-3">
                            <span class="avatar-inisial" style="width: 56px; height: 56px; font-size: 1rem;">{{ $detail->inisial }}</span>
                            <h3 class="mt-2 mb-0" style="font-size: 1.3rem;">{{ $detail->nama_lengkap }}</h3>
                            @if (str_starts_with($detail->username, 'tamu-'))
                                <span class="badge bg-light text-dark border mt-1">Walk-in / Tamu</span>
                            @endif
                        </div>

                        <div class="baris-info"><span>Email</span><span>{{ str_ends_with($detail->email, '@noona.invalid') ? '-' : $detail->email }}</span></div>
                        <div class="baris-info"><span>No. HP</span><span>{{ $detail->no_hp }}</span></div>
                        <div class="baris-info"><span>Bergabung</span><span>{{ $detail->created_at->translatedFormat('d F Y') }}</span></div>
                        <div class="baris-info"><span>Total kunjungan</span><span>{{ $detail->reservasi_count }} reservasi</span></div>

                        <h3 class="mt-4" style="font-size: 1.1rem;">Riwayat reservasi</h3>
                        @forelse ($riwayat as $r)
                            <div class="mb-2 pb-2 border-bottom" style="font-size: 0.8rem;">
                                <strong>{{ $r->layanan->nama_layanan }}</strong><br>
                                <span class="text-muted">{{ $r->tanggal_reservasi->translatedFormat('d M Y') }} &middot; Rp{{ number_format($r->pembayaran->total_bayar ?? $r->layanan->harga, 0, ',', '.') }}</span>
                                <div class="mt-1"><x-status-badge :status="$r->status_reservasi" /></div>
                            </div>
                        @empty
                            <p class="small text-muted mb-0">Belum ada reservasi.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
