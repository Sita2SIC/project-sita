@extends('layouts.admin.app')

@section('title', 'Kelola Stylist | Noona Salon')

@section('content')
<div class="py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h1 class="judul-halaman">Kelola Stylist</h1>
            <p class="mb-0 text-muted">Atur data penata rambut, hari kerja, jam bertugas, dan status aktif.</p>
        </div>
        <a href="{{ route('admin.stylist.create') }}" class="btn btn-primary">+ Tambah Stylist</a>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    {{-- Pencarian dan filter --}}
    <form method="GET" action="{{ route('admin.stylist.index') }}" class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama stylist...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="{{ route('admin.stylist.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table tabel-noona mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Stylist</th>
                        <th>No. HP</th>
                        <th>Hari kerja</th>
                        <th>Jam kerja</th>
                        <th>Reservasi</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="ps-3">
                                @if ($item->foto_url)
                                    <img src="{{ $item->foto_url }}" alt="{{ $item->nama_stylist }}" class="thumb-layanan">
                                @endif
                                {{ $item->nama_stylist }}
                            </td>
                            <td>{{ $item->no_hp ?? '-' }}</td>
                            <td>{{ $item->hari_kerja_teks }}</td>
                            <td>{{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }}</td>
                            <td>{{ $item->reservasi_count }}</td>
                            <td>
                                @if ($item->ulasan_count > 0)
                                    &#9733; {{ number_format($item->ulasan_avg_rating, 1, ',', '.') }} / 5 <small class="text-muted">({{ $item->ulasan_count }})</small>
                                @else
                                    <span class="text-muted small">Belum ada</span>
                                @endif
                            </td>
                            <td><x-status-badge :status="$item->status" /></td>
                            <td>
                                <a href="{{ route('admin.stylist.edit', $item) }}" class="aksi-link">Edit</a>
                                &middot;
                                <form action="{{ route('admin.stylist.destroy', $item) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus stylist {{ $item->nama_stylist }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link p-0 aksi-link text-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada data stylist.</td>
                        </tr>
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
