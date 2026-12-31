<?php

namespace App\Http\Controllers;

use App\Models\Stylist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StylistController extends Controller
{
    // Daftar stylist dengan pencarian, filter status, dan pagination
    public function index(Request $request)
    {
        $data = Stylist::withCount(['reservasi', 'ulasan'])
            ->withAvg('ulasan', 'rating')
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('nama_stylist', 'LIKE', '%' . $request->search . '%');
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->status);
            })
            ->orderBy('id_stylist')
            ->paginate(10)
            ->withQueryString();

        return view('admin.stylist.index', compact('data'));
    }

    // Form tambah stylist
    public function create()
    {
        return view('admin.stylist.create');
    }

    // Menyimpan stylist baru
    public function store(Request $request)
    {
        $request->validate($this->aturan(), $this->pesan());

        $hariKerja = array_map('intval', $request->hari_kerja);
        sort($hariKerja);

        $data = [
            'nama_stylist' => $request->nama_stylist,
            'no_hp'        => $request->no_hp,
            'hari_kerja'   => implode(',', array_unique($hariKerja)),
            'jam_mulai'    => $request->jam_mulai,
            'jam_selesai'  => $request->jam_selesai,
            'status'       => $request->status,
        ];

        if ($request->hasFile('foto')) {
            $data['foto'] = $request->file('foto')->store('stylist', 'public');
        }

        Stylist::create($data);

        return redirect()->route('admin.stylist.index')->with('success', 'Stylist berhasil ditambahkan.');
    }

    // Form edit stylist
    public function edit(Stylist $stylist)
    {
        return view('admin.stylist.edit', compact('stylist'));
    }

    // Menyimpan perubahan stylist
    public function update(Request $request, Stylist $stylist)
    {
        $request->validate($this->aturan(), $this->pesan());

        $hariKerja = array_map('intval', $request->hari_kerja);
        sort($hariKerja);

        $data = [
            'nama_stylist' => $request->nama_stylist,
            'no_hp'        => $request->no_hp,
            'hari_kerja'   => implode(',', array_unique($hariKerja)),
            'jam_mulai'    => $request->jam_mulai,
            'jam_selesai'  => $request->jam_selesai,
            'status'       => $request->status,
        ];

        if ($request->hasFile('foto')) {
            if ($stylist->foto) {
                Storage::disk('public')->delete($stylist->foto);
            }
            $data['foto'] = $request->file('foto')->store('stylist', 'public');
        }

        $stylist->update($data);

        return redirect()->route('admin.stylist.index')->with('success', 'Stylist berhasil diperbarui.');
    }

    // Menghapus stylist (tidak boleh jika sudah pernah dipakai reservasi)
    public function destroy(Stylist $stylist)
    {
        if ($stylist->reservasi()->exists()) {
            return back()->with('error', 'Stylist tidak bisa dihapus karena sudah dipakai di reservasi. Ubah statusnya menjadi nonaktif.');
        }

        if ($stylist->foto) {
            Storage::disk('public')->delete($stylist->foto);
        }

        $stylist->delete();

        return redirect()->route('admin.stylist.index')->with('success', 'Stylist berhasil dihapus.');
    }

    // Aturan validasi (dipakai store dan update)
    private function aturan()
    {
        return [
            'nama_stylist' => 'required|string|max:100',
            'no_hp'        => 'nullable|numeric|digits_between:9,15',
            'hari_kerja'   => 'required|array|min:1',
            'hari_kerja.*' => 'integer|between:1,7',
            'jam_mulai'    => 'required|date_format:H:i',
            'jam_selesai'  => 'required|date_format:H:i|after:jam_mulai',
            'status'       => 'required|in:aktif,nonaktif',
            'foto'         => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];
    }

    private function pesan()
    {
        return [
            'nama_stylist.required' => 'Nama stylist wajib diisi.',
            'no_hp.numeric'         => 'Nomor HP hanya boleh berisi angka.',
            'no_hp.digits_between'  => 'Nomor HP harus 9 sampai 15 digit.',
            'hari_kerja.required'   => 'Pilih minimal satu hari kerja.',
            'jam_mulai.required'    => 'Jam mulai wajib diisi.',
            'jam_selesai.required'  => 'Jam selesai wajib diisi.',
            'jam_selesai.after'     => 'Jam selesai harus lebih besar dari jam mulai.',
            'status.required'       => 'Status wajib dipilih.',
            'foto.image'            => 'File harus berupa gambar.',
            'foto.mimes'            => 'Foto harus berformat JPG atau PNG.',
            'foto.max'              => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
