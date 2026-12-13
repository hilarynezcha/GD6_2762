<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;

class LaporanController extends Controller
{
    public function index(): JsonResponse
    {
        $jumlahPesanan = Pesanan::count();
        $totalPendapatan = (int) Pesanan::where('status', 'lunas')->sum('total');

        $perStatusRaw = Pesanan::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return response()->json([
            'data' => [
                'jumlah_pesanan'   => $jumlahPesanan,
                'total_pendapatan' => $totalPendapatan,
                'per_status'       => [
                    'menunggu_bayar' => (int) ($perStatusRaw['menunggu_bayar'] ?? 0),
                    'lunas'          => (int) ($perStatusRaw['lunas'] ?? 0),
                    'batal'          => (int) ($perStatusRaw['batal'] ?? 0),
                ],
            ],
        ]);
    }
}