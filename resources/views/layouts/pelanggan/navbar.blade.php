{{-- start navbar pelanggan --}}
<nav class="navbar navbar-expand-lg navbar-noona">
    <div class="container">
        <a class="navbar-brand" href="{{ route('pelanggan.dashboard') }}">@include('layouts.partials.logo')</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavbar" aria-controls="menuNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuNavbar">
            {{-- Menu pelanggan --}}
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('pelanggan.dashboard') ? 'active' : '' }}" href="{{ route('pelanggan.dashboard') }}">Beranda</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('pelanggan.layanan', 'pelanggan.reservasi.jadwal', 'pelanggan.reservasi.konfirmasi', 'pelanggan.reservasi.pembayaran') ? 'active' : '' }}" href="{{ route('pelanggan.layanan') }}">Layanan</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('pelanggan.reservasi.index', 'pelanggan.reservasi.show') ? 'active' : '' }}" href="{{ route('pelanggan.reservasi.index') }}">Reservasi</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('pelanggan.ulasan.*') ? 'active' : '' }}" href="{{ route('pelanggan.ulasan.index') }}">Ulasan</a></li>
            </ul>

            <div class="d-flex align-items-center gap-3">
                {{-- Notifikasi: data diisi oleh View Composer di AppServiceProvider --}}
                <div class="dropdown">
                    <a href="#" class="ikon-lonceng" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1112 0c0 7 3 8 3 8H3s3-1 3-8z"/><path d="M10 20a2 2 0 004 0"/></svg>
                        @if (($notifBelumDibaca ?? 0) > 0)
                            <span class="titik"></span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-end mt-2 p-0" style="min-width: 320px;">
                        <div class="p-3 border-bottom small fw-semibold">Notifikasi</div>
                        @forelse (($notifTerbaru ?? []) as $n)
                            <a href="{{ route('notifikasi.buka', $n) }}" class="notif-item {{ $n->status == 'belum_dibaca' ? 'baru' : '' }}">
                                <strong>{{ $n->judul }}</strong>
                                <span>{{ $n->pesan }}</span>
                                <small>{{ $n->created_at->diffForHumans() }}</small>
                            </a>
                        @empty
                            <div class="p-3 text-center small text-muted">Belum ada notifikasi.</div>
                        @endforelse
                        <a href="{{ route('notifikasi.index') }}" class="d-block p-2 text-center small">Lihat semua notifikasi &rarr;</a>
                    </div>
                </div>

                {{-- Avatar + menu profil --}}
                <div class="dropdown">
                    <a href="#" class="avatar-inisial text-decoration-none" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ Auth::user()->inisial }}
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text small fw-semibold">{{ Auth::user()->nama_lengkap }}</span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('pelanggan.profil') }}">Profil saya</a></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
{{-- end navbar pelanggan --}}
