<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesananResource;
use App\Models\Konser;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananController extends Controller
{
    public function index()
    {
        return PesananResource::collection(Pesanan::latest()->get());
    }

    public function store(Request $request, Konser $konser): JsonResponse
    {
        $data = $request->validate([
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'email'        => ['required', 'email', 'max:100'],
            'jumlah'       => ['required', 'integer', 'min:1'],
        ]);

        $pesanan = DB::transaction(function () use ($konser, $data) {
            $terkunci = Konser::lockForUpdate()->findOrFail($konser->id);

            if ($data['jumlah'] > $terkunci->sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Sisa tiket hanya ' . $terkunci->sisa . '.',
                ]);
            }

            $pesanan = Pesanan::create([
                'konser_id'    => $terkunci->id,
                'nama_pemesan' => $data['nama_pemesan'],
                'email'        => $data['email'],
                'jumlah'       => $data['jumlah'],
                'harga_satuan' => $terkunci->harga,
                'total'        => $terkunci->harga * $data['jumlah'],
                'status'       => Pesanan::MENUNGGU_BAYAR,
            ]);

            $terkunci->decrement('sisa', $data['jumlah']);

            return $pesanan;
        });

        return (new PesananResource($pesanan))
            ->response()
            ->setStatusCode(201);
    }

      public function bayar(Pesanan $pesanan)
    {
        return DB::transaction(function () use ($pesanan) {
            $locked = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu_bayar') {
                return response()->json([
                    'message' => 'Hanya pesanan berstatus menunggu_bayar yang dapat dibayar.',
                ], 409);
            }

            $locked->update(['status' => 'lunas']);

            return new PesananResource($locked->load('konser'));
        });
    }

    public function batal(Pesanan $pesanan)
    {
        return DB::transaction(function () use ($pesanan) {
            $locked = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu_bayar') {
                return response()->json([
                    'message' => 'Hanya pesanan berstatus menunggu_bayar yang dapat dibatalkan.',
                ], 409);
            }

            $locked->update(['status' => 'batal']);
            Konser::whereKey($locked->konser_id)->increment('sisa', $locked->jumlah);

            return new PesananResource($locked->load('konser'));
        });
    }
}
