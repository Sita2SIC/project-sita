@extends(Auth::user()->role == 'admin' ? 'layouts.admin.app' : 'layouts.pelanggan.app')

@section('title', 'Notifikasi | Noona Salon')

@section('content')
@php $admin = Auth::user()->role == 'admin'; @endphp

<div class="{{ $admin ? 'py-4' : 'container py-5' }}">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h1 class="{{ $admin ? 'judul-halaman' : 'bagian-judul' }}">Notifikasi</h1>
            <p class="mb-0 text-muted">Pemberitahuan terbaru seputar reservasi dan pembayaran.</p>
        </div>
        <form action="{{ route('notifikasi.baca-semua') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">Tandai semua dibaca</button>
        </form>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    <div class="card border-0 shadow-sm overflow-hidden">
        @forelse ($data as $n)
            <a href="{{ route('notifikasi.buka', $n) }}" class="notif-item {{ $n->status == 'belum_dibaca' ? 'baru' : '' }}">
                <strong>{{ $n->judul }}</strong>
                <span>{{ $n->pesan }}</span>
                <small>{{ $n->created_at->diffForHumans() }}</small>
            </a>
        @empty
            <p class="text-center text-muted py-5 mb-0">Belum ada notifikasi.</p>
        @endforelse
    </div>

    <div class="mt-3">
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
