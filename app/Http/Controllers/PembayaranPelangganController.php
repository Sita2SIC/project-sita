<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembayaranPelangganController extends Controller
{
    // LANGKAH 4: halaman pembayaran (pilih DP atau lunas, metode, dan unggah bukti)
    public function form(Reservasi $reservasi)
    {
        if (! $this->bolehBayar($reservasi)) {
            return redirect()->route('pelanggan.dashboard')
                ->with('error', 'Pembayaran untuk reservasi ini sudah dikirim atau tidak dapat diubah.');
        }

        $pembayaran = $reservasi->pembayaran;

        return view('pelanggan.reservasi.pembayaran', compact('reservasi', 'pembayaran'));
    }

    // Menyimpan bukti pembayaran. Status berubah menjadi "menunggu konfirmasi" sampai admin memeriksa.
    public function bayar(Request $request, Reservasi $reservasi)
    {
        if (! $this->bolehBayar($reservasi)) {
            return redirect()->route('pelanggan.dashboard')
                ->with('error', 'Pembayaran untuk reservasi ini sudah dikirim atau tidak dapat diubah.');
        }

        $request->validate([
            'jenis_pembayaran'  => 'required|in:dp,lunas',
            'metode_pembayaran' => 'required|in:transfer,ewallet,qris',
            'bukti'             => 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ], [
            'jenis_pembayaran.required'  => 'Pilih jumlah pembayaran (DP atau lunas).',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'bukti.required'             => 'Unggah bukti pembayaran.',
            'bukti.mimes'                => 'Bukti pembayaran harus berformat JPG, PNG, atau PDF.',
            'bukti.max'                  => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        $pembayaran = $reservasi->pembayaran;
        $path = $request->file('bukti')->store('bukti-pembayaran', 'public');

        $pembayaran->update([
            'jenis_pembayaran'   => $request->jenis_pembayaran,
            'metode_pembayaran'  => $request->metode_pembayaran,
            'sisa_bayar'         => $request->jenis_pembayaran == 'lunas' ? 0 : $pembayaran->total_bayar - $pembayaran->nominal_dp,
            'status_pembayaran'  => 'menunggu_konfirmasi',
            'bukti_pembayaran'   => $path,
            'tanggal_pembayaran' => now(),
        ]);

        Notifikasi::kirim(Auth::id(), 'Bukti pembayaran diterima', 'Pembayaran Anda sedang diperiksa oleh kasir.', $reservasi->id_reservasi);
        Notifikasi::kirimKeAdmin('Pembayaran perlu dicek', Auth::user()->nama_lengkap . ' mengirim bukti pembayaran untuk reservasi ' . $reservasi->kode_reservasi . '.', $reservasi->id_reservasi);

        return redirect()->route('pelanggan.dashboard')
            ->with('success', 'Bukti pembayaran berhasil dikirim. Mohon tunggu konfirmasi dari kasir.');
    }

    // Reservasi harus milik pelanggan ini, belum dibatalkan, dan pembayarannya masih "belum bayar"
    private function bolehBayar(Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        $reservasi->load(['layanan', 'pembayaran']);

        return $reservasi->status_reservasi != 'dibatalkan'
            && $reservasi->pembayaran
            && $reservasi->pembayaran->status_pembayaran == 'belum_bayar';
    }
}
