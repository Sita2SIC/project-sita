@extends('layouts.admin.app')

@section('title', 'Kelola Ulasan | Noona Salon')

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Kelola Ulasan</h1>
        <p class="mb-0 text-muted">Ulasan baru otomatis tampil. Sembunyikan jika ada ulasan yang kurang pantas.
            @if ($menunggu > 0)
                <strong>{{ $menunggu }} ulasan lama</strong> masih berstatus menunggu.
            @endif
        </p>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- Filter rating (dengan jumlah ulasan) --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('admin.ulasan.index') }}" class="chip {{ request('rating') || request('status') ? '' : 'aktif' }}">Semua ({{ $jumlah->sum() }})</a>
        @for ($i = 5; $i >= 1; $i--)
            <a href="{{ route('admin.ulasan.index', ['rating' => $i]) }}" class="chip {{ request('rating') == $i ? 'aktif' : '' }}">{{ $i }} &#9733; ({{ $jumlah[$i] ?? 0 }})</a>
        @endfor
        <a href="{{ route('admin.ulasan.index', ['status' => 'tampil']) }}" class="chip {{ request('status') == 'tampil' ? 'aktif' : '' }}">Tampil ({{ $tampil }})</a>
        <a href="{{ route('admin.ulasan.index', ['status' => 'disembunyikan']) }}" class="chip {{ request('status') == 'disembunyikan' ? 'aktif' : '' }}">Disembunyikan ({{ $disembunyikan }})</a>
        @if ($menunggu > 0)
            <a href="{{ route('admin.ulasan.index', ['status' => 'menunggu']) }}" class="chip {{ request('status') == 'menunggu' ? 'aktif' : '' }}">Menunggu ({{ $menunggu }})</a>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table tabel-noona mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Pelanggan</th>
                        <th>Layanan</th>
                        <th>Rating</th>
                        <th>Isi ulasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="ps-3">
                                {{ $item->user->nama_lengkap }}<br>
                                <small class="text-muted">{{ $item->tanggal_ulasan->translatedFormat('d M Y') }}</small>
                            </td>
                            <td>
                                {{ $item->reservasi->layanan->nama_layanan }}<br>
                                <small class="text-muted">Stylist: {{ $item->reservasi->stylist->nama_stylist ?? '-' }}</small>
                            </td>
                            <td><x-bintang :rating="$item->rating" /></td>
                            <td style="max-width: 280px; white-space: normal;">
                                {{ $item->komentar }}
                                @if ($item->foto_ulasan)
                                    <br><a href="{{ asset('storage/' . $item->foto_ulasan) }}" target="_blank" class="small">Lihat foto</a>
                                @endif
                            </td>
                            <td><x-status-badge :status="$item->status" /></td>
                            <td>
                                {{-- Tombol berubah sesuai status: kalau sudah tampil, aksinya menyembunyikan --}}
                                <form action="{{ route('admin.ulasan.status', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $item->status == 'tampil' ? 'disembunyikan' : 'tampil' }}">
                                    <button type="submit" class="btn btn-link p-0 aksi-link">{{ $item->status == 'tampil' ? 'Sembunyikan' : 'Tampilkan' }}</button>
                                </form>
                                &middot;
                                <form action="{{ route('admin.ulasan.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus ulasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link p-0 aksi-link text-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada ulasan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
