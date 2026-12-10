<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\Produk;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || trim($serverKey) === '') {
            Log::error('Midtrans webhook ditolak karena server key belum dikonfigurasi.');

            return response()->json(['message' => 'Konfigurasi pembayaran tidak tersedia.'], 503);
        }

        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
            'status_code' => ['required', 'string', 'regex:/\A\d{3}\z/'],
            'gross_amount' => ['required', 'string', 'max:20', 'regex:/\A\d{1,15}(?:\.\d{1,2})?\z/'],
            'signature_key' => ['required', 'string', 'regex:/\A[a-f0-9]{128}\z/i'],
            'transaction_status' => ['required', 'string', 'in:capture,settlement,pending,cancel,deny,expire'],
            'fraud_status' => ['nullable', 'string', 'in:accept,challenge,deny'],
            'transaction_id' => ['nullable', 'string', 'max:255'],
        ]);

        $signature = hash(
            'sha512',
            $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey,
        );

        if (! hash_equals($signature, $data['signature_key'])) {
            return response()->json(['message' => 'Tanda tangan tidak valid.'], 403);
        }

        $pesanan = Pesanan::where('kode', $data['order_id'])->first();
        if (! $pesanan) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        if (
            $this->normalisasiJumlah($data['gross_amount'])
            !== $this->normalisasiJumlah((string) $pesanan->total)
        ) {
            Log::warning('Midtrans webhook ditolak karena gross amount tidak cocok.', [
                'order_id' => $data['order_id'],
            ]);

            return response()->json(['message' => 'Jumlah pembayaran tidak sesuai.'], 422);
        }

        $result = DB::transaction(function () use ($pesanan, $data): string {
            $pesanan = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            $pembayaran = Pembayaran::where('pesanan_id', $pesanan->id)->lockForUpdate()->firstOrFail();

            if ($pembayaran->status === 'settlement') {
                return 'duplicate';
            }

            $isPaid = $data['transaction_status'] === 'settlement'
                || ($data['transaction_status'] === 'capture' && ($data['fraud_status'] ?? null) === 'accept');
            if ($isPaid && $pesanan->status !== 'menunggu_pembayaran') {
                return 'conflict';
            }

            $isDeniedCapture = $data['transaction_status'] === 'capture'
                && ($data['fraud_status'] ?? null) === 'deny';
            $pembayaran->update([
                'referensi' => $data['transaction_id'] ?? null,
                'status' => $isPaid ? 'settlement' : ($isDeniedCapture ? 'deny' : ($data['fraud_status'] ?? $data['transaction_status'])),
                'payload' => $data,
                'dibayar_pada' => $isPaid ? now() : null,
            ]);

            if ($isPaid) {
                foreach ($pesanan->item()->with('produk')->get() as $item) {
                    $produk = Produk::lockForUpdate()->findOrFail($item->produk_id);
                    if ($produk->stok < $item->jumlah) {
                        throw new \RuntimeException('Stok berubah tidak mencukupi.');
                    }
                    $stokSebelumnya = $produk->stok;
                    $produk->decrement('stok', $item->jumlah);
                    $stokTersisa = $stokSebelumnya - $item->jumlah;
                    $ambangMenipis = config('stok.menipis_ambang');

                    if ($stokSebelumnya > $ambangMenipis && $stokTersisa <= $ambangMenipis) {
                        $kelompok = $produk->kelompokTani()->with('pemilik')->firstOrFail();
                        $pemilik = $kelompok->pemilik;

                        if ($pemilik) {
                            Notification::make()
                                ->title('Stok produk menipis')
                                ->body("Stok {$produk->nama} tersisa {$stokTersisa} {$produk->komoditas->satuan}.")
                                ->warning()
                                ->sendToDatabase($pemilik);
                        }
                    }
                }
                $pesanan->update(['status' => 'dibayar_ditahan']);
            }

            if (
                (in_array($data['transaction_status'], ['cancel', 'deny', 'expire'], true) || $isDeniedCapture)
                && $pesanan->status === 'menunggu_pembayaran'
            ) {
                $pesanan->update(['status' => 'dibatalkan']);
            }

            return 'processed';
        });

        if ($result === 'conflict') {
            return response()->json(['message' => 'Status pesanan tidak dapat menerima pembayaran.'], 409);
        }

        return response()->json(['message' => 'OK']);
    }

    private function normalisasiJumlah(string $amount): ?string
    {
        if (! preg_match('/\A\d{1,15}(?:\.\d{1,2})?\z/', $amount)) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $minorUnits = ltrim($whole.str_pad($fraction, 2, '0'), '0');

        return $minorUnits === '' ? '0' : $minorUnits;
    }
}
