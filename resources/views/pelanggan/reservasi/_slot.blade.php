{{--
    PARTIAL VIEW: pilihan slot jam (dipakai oleh jadwal baru & ubah jadwal)
    Variabel: $slot, $jamTerpilih (opsional)
--}}
<div class="slot-grid">
    @foreach ($slot as $s)
        @php $aktif = ($s['status'] == 'tersedia'); @endphp
        <label class="slot {{ ! $aktif ? 'nonaktif' : '' }}"
               title="{{ $s['status'] == 'terisi' ? 'Jadwal sudah terisi' : ($s['status'] == 'lewat' ? 'Jam sudah lewat' : '') }}">
            <input type="radio" name="jam" value="{{ $s['jam'] }}"
                   {{ ! $aktif ? 'disabled' : '' }}
                   {{ ($aktif && ($jamTerpilih ?? null) == $s['jam']) ? 'checked' : '' }}
                   required>
            <span>{{ $s['jam'] }}</span>
        </label>
    @endforeach
</div>

<p class="small text-muted">Jam yang dicoret sudah terisi atau sudah lewat. Reservasi terakhir 60 menit sebelum salon tutup.</p>
