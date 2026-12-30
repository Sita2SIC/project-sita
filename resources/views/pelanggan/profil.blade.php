@extends('layouts.pelanggan.app')

@section('title', 'Profil Saya | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Profil saya</h1>
    <p class="bagian-sub mb-4">Kelola informasi pribadi dan keamanan akun Anda.</p>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif
    @error('password_hapus')
        <x-alert type="danger">{{ $message }}</x-alert>
    @enderror

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="kartu-putih text-center">
                <span class="avatar-besar">{{ Auth::user()->inisial }}</span>
                <h3 class="mt-3 mb-1">{{ Auth::user()->nama_lengkap }}</h3>
                <p class="small text-muted mb-0">Bergabung sejak {{ Auth::user()->created_at->translatedFormat('d F Y') }}</p>
            </div>
        </div>

        <div class="col-lg-8">

            {{-- Informasi pribadi --}}
            <form action="{{ route('pelanggan.profil.update') }}" method="POST" class="kartu-putih mb-3">
                @csrf
                @method('PUT')
                <h3>Informasi pribadi</h3>

                <div class="mb-3 mt-3">
                    <label for="nama_lengkap" class="form-label small fw-semibold">Nama lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', Auth::user()->nama_lengkap) }}"
                           class="form-control @error('nama_lengkap') is-invalid @enderror" required>
                    @error('nama_lengkap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="row">
                    <div class="col-md-7 mb-3">
                        <label for="email" class="form-label small fw-semibold">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email', Auth::user()->email) }}"
                               class="form-control @error('email') is-invalid @enderror" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-5 mb-3">
                        <label for="no_hp" class="form-label small fw-semibold">No. HP</label>
                        <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', Auth::user()->no_hp) }}"
                               class="form-control @error('no_hp') is-invalid @enderror" required>
                        @error('no_hp') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-noona">Simpan Perubahan</button>
            </form>

            {{-- Ubah password --}}
            <form action="{{ route('pelanggan.profil.password') }}" method="POST" class="kartu-putih">
                @csrf
                @method('PUT')
                <h3>Ubah password</h3>

                <div class="mb-3 mt-3">
                    <label for="password_lama" class="form-label small fw-semibold">Password saat ini</label>
                    <input type="password" id="password_lama" name="password_lama" class="form-control @error('password_lama') is-invalid @enderror" required>
                    @error('password_lama') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="password" class="form-label small fw-semibold">Password baru</label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi password baru</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-noona">Perbarui Password</button>
            </form>

            {{-- Hapus akun --}}
            <div class="kartu-putih mt-3 border border-danger-subtle">
                <h3 class="text-danger">Hapus akun</h3>
                <p class="small text-muted mb-3">
                    Penghapusan akun akan menganonimkan data pribadi Anda serta menghapus notifikasi dan ulasan yang pernah dikirim.
                    Riwayat transaksi tetap disimpan untuk keperluan laporan salon. Akun tidak dapat dihapus jika masih ada reservasi aktif.
                </p>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalHapusAkun">
                    Hapus Akun
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal konfirmasi hapus akun --}}
<div class="modal fade" id="modalHapusAkun" tabindex="-1" aria-labelledby="modalHapusAkunLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('pelanggan.profil.hapus') }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title text-danger" id="modalHapusAkunLabel">Hapus akun secara permanen?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small mb-3">
                        Tindakan ini tidak dapat dibatalkan. Anda akan langsung keluar dari akun dan tidak bisa masuk kembali.
                        Masukkan password Anda untuk mengonfirmasi.
                    </p>
                    <div>
                        <label for="password_hapus" class="form-label small fw-semibold">Password saat ini</label>
                        <input type="password" id="password_hapus" name="password_hapus"
                               class="form-control @error('password_hapus') is-invalid @enderror" required>
                        @error('password_hapus')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-noona" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Ya, Hapus Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@if ($errors->has('password_hapus'))
    @push('scripts')
    <script>
        new bootstrap.Modal(document.getElementById('modalHapusAkun')).show();
    </script>
    @endpush
@endif
