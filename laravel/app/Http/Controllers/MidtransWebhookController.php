<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.(string) config('services.midtrans.server_key'));

        if (! hash_equals($signature, (string) $request->input('signature_key'))) {
            return response()->json(['message' => 'Tanda tangan tidak valid'], 403);
        }

        $pesanan = Pesanan::where('kode', $orderId)->first();
        if (! $pesanan) {
            return response()->json(['message' => 'Pesanan tidak ditemukan'], 404);
        }

        DB::transaction(function () use ($pesanan, $request) {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($pembayaran->status === 'settlement') {
                return;
            }

            $status = (string) $request->input('transaction_status');
            $payload = $request->all();
            $pembayaran->update([
                'referensi' => $request->input('transaction_id'),
                'status' => in_array($status, ['capture', 'settlement']) ? 'settlement' : $status,
                'payload' => $payload,
                'dibayar_pada' => in_array($status, ['capture', 'settlement']) ? now() : null,
            ]);

            if (in_array($status, ['capture', 'settlement']) && $pesanan->status === 'menunggu_pembayaran') {
                foreach ($pesanan->item()->with('produk')->get() as $item) {
                    $produk = Produk::lockForUpdate()->findOrFail($item->produk_id);
                    if ($produk->stok < $item->jumlah) {
                        throw new \RuntimeException('Stok berubah tidak mencukupi.');
                    }
                    $produk->decrement('stok', $item->jumlah);
                }
                $pesanan->update(['status' => 'dibayar_ditahan']);
            }

            if (in_array($status, ['cancel', 'deny', 'expire']) && $pesanan->status !== 'dibatalkan') {
                $pesanan->update(['status' => 'dibatalkan']);
            }
        });

        return response()->json(['message' => 'OK']);
    }
}
