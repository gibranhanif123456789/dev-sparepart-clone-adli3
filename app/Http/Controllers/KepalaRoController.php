<?php

namespace App\Http\Controllers;

use App\Models\Permintaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KepalaROController extends Controller
{
    // Dashboard: Daftar permintaan menunggu approval
    public function index()
{
    $user = Auth::user();

    $requests = Permintaan::with(['user', 'details'])
        ->where('status_ro', 'pending') // Cuma yang belum disetujui/ditolak
        ->whereHas('user', function($q) use ($user) {
            $q->where('region', $user->region);
        })
        ->get();

    return view('kepalaro.dashboard', compact('requests'));
}


    // History: Semua permintaan (disetujui/ditolak)
  public function history(Request $request)
{
    $user = Auth::user();

    $query = Permintaan::with(['user', 'details'])
        ->whereHas('user', function($q) use ($user) {
            $q->where('region', $user->region);
        });

    // Filter status
    if ($request->filled('status') && $request->status !== 'all') {
        $query->where('status', $request->status);
    }

    // Filter tanggal (created_at atau tanggal_permintaan)
    if ($request->filled('date_from') && $request->filled('date_to')) {
        $query->whereBetween('tanggal_permintaan', [
            $request->date_from,
            $request->date_to
        ]);
    }

   $requests = $query->orderByDesc('tanggal_permintaan')->get();


    return view('kepalaro.history', compact('requests'))
        ->with('filters', $request->only(['status', 'date_from', 'date_to']));
}

    // Approve permintaan
  public function approve($id)
{
    $user = Auth::user();

    $request = Permintaan::where('id', $id)
        ->whereHas('user', function($q) use ($user) {
            $q->where('region', $user->region);
        })
        ->where('status_ro', 'pending') // Pastikan belum diproses
        ->firstOrFail();

    $request->update([
        'status_ro' => 'approved',
        'approved_by_ro' => Auth::id(),
        // Jangan set status global = 'pending' agar tidak bingung
        // Kamu bisa kosongkan atau set ke nilai lain jika perlu
    ]);

    return redirect()->back()->with('success', 'Permintaan disetujui dan diteruskan!');
}

// Reject permintaan
public function reject($id)
{
    $user = Auth::user();

    $request = Permintaan::where('id', $id)
        ->whereHas('user', function($q) use ($user) {
            $q->where('region', $user->region);
        })
        ->where('status_ro', 'pending') // Hanya yang belum diproses
        ->firstOrFail();

    $request->update([
        'status_ro' => 'rejected',
        'catatan_ro' => $request->catatan ?? 'Ditolak oleh Kepala RO',
    ]);

    return redirect()->back()->with('success', 'Permintaan ditolak.');
}
}