@extends('layouts.admin.app')

@section('title', 'Tambah Stylist | Noona Salon')

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Tambahkan stylist baru.</h1>
        <p class="mb-0 text-muted">Isi data penata rambut dan jadwal kerjanya.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.stylist.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                @include('admin.stylist._form')

                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stylist.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Stylist</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
