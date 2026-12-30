{{--
    PARTIAL VIEW: form stylist (dipakai oleh halaman tambah dan edit)
    Variabel: $stylist (hanya ada saat edit)
--}}
@php
    $s = $stylist ?? null;
    $hariTerpilih = old('hari_kerja', $s ? $s->hari_kerja_list : [1, 2, 3, 4, 5, 6]);
@endphp

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="nama_stylist" class="form-label">Nama stylist</label>
        <input type="text" id="nama_stylist" name="nama_stylist" value="{{ old('nama_stylist', $s->nama_stylist ?? '') }}"
               class="form-control" maxlength="100" placeholder="Contoh: Rani Kartika" required>
    </div>
    <div class="col-md-6 mb-3">
        <label for="no_hp" class="form-label">No. HP (opsional)</label>
        <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $s->no_hp ?? '') }}"
               class="form-control" placeholder="081234567890">
    </div>
</div>

<div class="mb-3">
    <label class="form-label d-block">Hari kerja</label>
    <div class="d-flex flex-wrap gap-3">
        @foreach (\App\Models\Stylist::NAMA_HARI as $nomor => $label)
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="hari_kerja[]" value="{{ $nomor }}"
                       id="hari_{{ $nomor }}" {{ in_array($nomor, $hariTerpilih) ? 'checked' : '' }}>
                <label class="form-check-label" for="hari_{{ $nomor }}">{{ $label }}</label>
            </div>
        @endforeach
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="jam_mulai" class="form-label">Jam mulai</label>
        <input type="time" id="jam_mulai" name="jam_mulai"
               value="{{ old('jam_mulai', $s ? substr($s->jam_mulai, 0, 5) : '09:00') }}" class="form-control" required>
    </div>
    <div class="col-md-4 mb-3">
        <label for="jam_selesai" class="form-label">Jam selesai</label>
        <input type="time" id="jam_selesai" name="jam_selesai"
               value="{{ old('jam_selesai', $s ? substr($s->jam_selesai, 0, 5) : '19:00') }}" class="form-control" required>
    </div>
    <div class="col-md-4 mb-3">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select" required>
            <option value="aktif" {{ old('status', $s->status ?? 'aktif') == 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="nonaktif" {{ old('status', $s->status ?? '') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </div>
</div>

<div class="mb-4">
    <label for="foto" class="form-label">Foto stylist (opsional, JPG/PNG, maksimal 2 MB)</label>
    <img id="preview" src="{{ $s && $s->foto_url ? $s->foto_url : '' }}" alt="Pratinjau foto" class="thumb-besar {{ ($s && $s->foto_url) ? '' : 'd-none' }}">
    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png" class="form-control" onchange="tampilPreview(this)">
</div>

<script>
    function tampilPreview(input) {
        var img = document.getElementById('preview');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                img.classList.remove('d-none');
            };
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
