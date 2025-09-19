<?php

namespace App\Http\Controllers;

use App\Models\Permintaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Pengiriman;
use App\Models\PengirimanDetail;


class KepalaGudangController extends Controller
{
    public function dashboard()
    {
        return view('kepalagudang.dashboard');
    }

    /**
     * Tampilkan daftar request yang sudah di-approve Kepala RO
     */
    public function requestIndex()
    {
        $requests = Permintaan::where('status_ro', 'approved')
            ->where('status_gudang', 'pending')
            ->with(['user', 'details'])
            ->orderBy('tanggal_permintaan', 'desc')
            ->get();

        return view('kepalagudang.request', compact('requests'));
    }

    public function sparepartIndex()
    {
        return view('kepalagudang.sparepart');
    }

    public function sparepartStore(Request $request)
    {
        // Akan kita isi nanti jika diperlukan
    }

    public function historyIndex()
    {
        return view('kepalagudang.history');
    }

    public function historyDetail($id)
    {
        // Akan kita isi nanti jika diperlukan
    }

    public function kirim($id)
    {
        $permintaan = Permintaan::findOrFail($id);
        $permintaan->status_barang = 'on_delivery';
        $permintaan->save();

        return redirect()->back()->with('success', 'Barang berhasil dikirim.');
    }

    /**
     * Approve permintaan dari Kepala Gudang
     * Status gudang diubah ke 'approved' saat approve
     */
  public function approve(Request $request)
{
    \Log::info("🔥 approve() dipanggil", $request->all());

    $user = Auth::user();
    \Log::info("👤 User saat approve:", [
        'id' => $user?->id,
        'name' => $user?->name,
        'email' => $user?->email,
        'role' => $user?->role,
        'logged_in' => Auth::check(),
    ]);

    if (!$user) {
        \Log::error("❌ Tidak ada user login");
        return response()->json(['success' => false, 'message' => 'Anda harus login.'], 401);
    }

    if ((int) $user->role !== 3) {
        \Log::warning("❌ Role salah", ['role' => $user->role]);
        return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
    }

    try {
        $request->validate([
            'tiket' => 'required|string|exists:permintaan,tiket',
            'tanggal_pengiriman' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.kategori' => 'required|string',
            'items.*.nama_item' => 'required|string',
            'items.*.jumlah' => 'required|integer|min:1',
        ]);

        $tiket = $request->tiket;
        $permintaan = Permintaan::where('tiket', $tiket)->firstOrFail();

        if ($permintaan->status_gudang !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan sudah diproses.'
            ], 400);
        }

        // === SIMPAN KE PENGIRIMAN & DETAIL ===
        $tiketKirim = 'TKT-KRM-' . now()->format('YmdHis');

        $pengiriman = Pengiriman::create([
            'tiket_pengiriman' => $tiketKirim,
            'user_id' => $user->id,
            'tiket_permintaan' => $tiket,
            'tanggal_transaksi' => $request->tanggal_pengiriman,
            'status' => 'dikirim',
            'tanggal_perubahan' => now(),
        ]);

        foreach ($request->items as $item) {
            PengirimanDetail::create([
                'tiket_pengiriman' => $tiketKirim,
                'nama_item' => $item['nama_item'],
                'deskripsi' => $item['deskripsi'] ?? null,
                'jumlah' => $item['jumlah'],
                'keterangan' => $item['keterangan'] ?? null,
            ]);
        }

        // === UPDATE STATUS ===
        $permintaan->update([
            'status_gudang' => 'approved',
            'status_admin' => 'pending',
            'approved_by_admin' => 13,
            'catatan_admin' => null,
        ]);

        \Log::info("✅ Status gudang dan admin berhasil diupdate");
        \Log::info("📦 Data pengiriman disimpan dengan tiket: " . $tiketKirim);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan berhasil dikirim ke Super Admin untuk approval.',
            'tiket_pengiriman' => $tiketKirim
        ]);
    } catch (\Exception $e) {
        \Log::error("💥 ERROR DI APPROVE(): " . $e->getMessage());
        return response()->json([
            'success' => false,
            'message' => 'Gagal proses approval. Cek log server.'
        ], 500);
    }
}
    /**
     * Tolak permintaan
     */
    public function reject(Request $request)
    {
        try {
            $request->validate(['tiket' => 'required|string|exists:permintaan,tiket']);

            $user = Auth::user();
            if (!$user || $user->role !== 3) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }

            $permintaan = Permintaan::where('tiket', $request->tiket)->firstOrFail();

            if ($permintaan->status_gudang !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Permintaan sudah diproses.'
                ], 400);
            }

            $permintaan->update([
                'status_gudang' => 'rejected',
                'catatan_gudang' => $request->catatan ?? 'Ditolak oleh Kepala Gudang',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Permintaan berhasil ditolak.'
            ]);
        } catch (\Exception $e) {
            \Log::error("💥 ERROR DI REJECT(): " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal menolak permintaan.'
            ], 500);
        }
    }
}