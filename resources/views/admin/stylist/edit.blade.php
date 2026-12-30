@extends('layouts.admin.app')

@section('title', 'Edit Stylist | Noona Salon')

@section('content')
<div class="py-4">

    <div class="mb-4">
        <h1 class="judul-halaman">Edit stylist.</h1>
        <p class="mb-0 text-muted">Ubah data {{ $stylist->nama_stylist }}, lalu simpan perubahan.</p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form action="{{ route('admin.stylist.update', $stylist) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('admin.stylist._form')

                <div class="d-flex gap-2">
                    <a href="{{ route('admin.stylist.index') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
