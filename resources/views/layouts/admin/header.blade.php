{{-- start header --}}
        <header class="header-noona">

            {{-- Sapaan di kiri --}}
            <span class="fw-semibold small">Selamat pagi, {{ strtok(Auth::user()->nama_lengkap, ' ') }}</span>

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

                {{-- Avatar inisial + menu --}}
                <div class="dropdown">
                    <a href="#" class="avatar-inisial text-decoration-none" data-bs-toggle="dropdown" aria-expanded="false">{{ Auth::user()->inisial }}</a>
                    <div class="dropdown-menu dropdown-menu-end mt-2">
                        <span class="dropdown-item-text small fw-semibold">{{ Auth::user()->nama_lengkap }}</span>
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        {{-- end header --}}
