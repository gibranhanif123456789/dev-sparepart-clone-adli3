<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use App\Models\Permintaan;


class SuperAdminController extends Controller
{
    public function dashboard()
    {
        return view('superadmin.dashboard');
    }

  public function requestIndex()
{
    $user = Auth::user();

    if ($user->id === 13) {
        // Admin (Mbak Inong)
        $requests = \App\Models\Permintaan::with(['user', 'details'])
            ->where('status_ro', 'approved')
            ->where('status_gudang', 'approved')
            ->where('status_admin', 'pending')
            ->orderBy('tanggal_permintaan', 'desc')
            ->paginate(10);
    } elseif ($user->id === 14) {
        // Super Admin (Mas Septian)
        $requests = \App\Models\Permintaan::with(['user', 'details'])
            ->where('status_admin', 'approved')
            ->where('status_super_admin', 'pending')
            ->orderBy('tanggal_permintaan', 'desc')
            ->paginate(10);
    } else {
        $requests = collect(); // kosong
    }

    return view('superadmin.request', compact('requests'));
}


    public function historyIndex()
    {
        return view('superadmin.history');
    }
   public function approve(Request $request)
{
    $tiket = $request->tiket;
    $user = Auth::user();

    // User ID 13 -> Admin
    if ($user->id === 13) {
        $permintaan = \App\Models\Permintaan::where('tiket', $tiket)->firstOrFail();

        // Validasi status sebelumnya (harus sudah lewat kepala RO & gudang)
        if ($permintaan->status_ro !== 'approved' || $permintaan->status_gudang !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan belum disetujui oleh RO/Gudang.'
            ], 400);
        }

        // Update status admin
        $permintaan->update([
            'status_admin' => 'approved',
            'approved_by_admin' => $user->id,
            'catatan_admin' => $request->catatan ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan disetujui oleh Admin (Mbak Inong).'
        ]);
    }

    // User ID 14 -> Super Admin final approve
    if ($user->id === 14) {
        $permintaan = \App\Models\Permintaan::where('tiket', $tiket)->firstOrFail();

        // Validasi: harus sudah di-approve admin (ID 13)
        if ($permintaan->status_admin !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan belum disetujui oleh Admin.'
            ], 400);
        }

        // Update status super admin
        $permintaan->update([
            'status_super_admin' => 'approved',
            'approved_by_super_admin' => $user->id,
            'catatan_super_admin' => $request->catatan ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan disetujui final oleh Super Admin (Mas Septian).'
        ]);
    }

    return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
}

public function finalApprove(Request $request)
{
    $tiket = $request->tiket;
    $user = Auth::user();

    if ($user->id !== 14) {
        return response()->json(['success' => false, 'message' => 'Hanya Mas Septian yang dapat menyetujui final.'], 403);
    }

    $permintaan = \App\Models\Permintaan::where('tiket', $tiket)->firstOrFail();

    if ($permintaan->status_super_admin !== 'approved' || $permintaan->approved_by_super_admin !== 13) {
        return response()->json(['success' => false, 'message' => 'Permintaan belum disetujui Mbak Inong.'], 400);
    }

    $permintaan->update([
        'status_super_admin' => 'approved',
        'approved_by_super_admin' => 14,
        'catatan_super_admin' => $request->catatan ?? null,
        'status_barang' => 'on_delivery' // bisa juga update status barang sekalian
    ]);

    return response()->json(['success' => true, 'message' => 'Permintaan final disetujui oleh Mas Septian. Barang siap dikirim.']);
}




public function reject(Request $request)
{
    $tiket = $request->tiket;
    $user = Auth::user();

    // User ID 13 -> Admin
    if ($user->id === 13) {
        $permintaan = \App\Models\Permintaan::where('tiket', $tiket)->firstOrFail();

        if ($permintaan->status_ro !== 'approved' || $permintaan->status_gudang !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan belum disetujui oleh RO/Gudang.'
            ], 400);
        }

        $permintaan->update([
            'status_admin' => 'rejected',
            'approved_by_admin' => $user->id,
            'catatan_admin' => $request->catatan ?? 'Ditolak oleh Admin (Mbak Inong)',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan ditolak oleh Admin.'
        ]);
    }

    // User ID 14 -> Super Admin
    if ($user->id === 14) {
        $permintaan = \App\Models\Permintaan::where('tiket', $tiket)->firstOrFail();

        if ($permintaan->status_admin !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Permintaan belum disetujui oleh Admin.'
            ], 400);
        }

        $permintaan->update([
            'status_super_admin' => 'rejected',
            'approved_by_super_admin' => $user->id,
            'catatan_super_admin' => $request->catatan ?? 'Ditolak oleh Super Admin (Mas Septian)',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan ditolak oleh Super Admin.'
        ]);
    }

    return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
}
public function show($tiket)
{
    $permintaan = \App\Models\Permintaan::with(['user', 'details', 'pengiriman'])
        ->where('tiket', $tiket)
        ->firstOrFail();

    return response()->json($permintaan);
}



}
