<?php

namespace App\Services;

use App\Models\Pesanan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransSnapService
{
    public function createOrReuse(Pesanan $pesanan): string
    {
        if ($pesanan->status !== 'menunggu_pembayaran') {
            throw new RuntimeException('Pesanan tidak lagi menunggu pembayaran.');
        }

        $pembayaran = $pesanan->pembayaran;
        if (! $pembayaran || $pembayaran->gateway !== 'midtrans' || $pembayaran->status !== 'menunggu') {
            throw new RuntimeException('Data pembayaran pesanan tidak valid.');
        }

        $redirectUrl = data_get($pembayaran->payload, 'snap.redirect_url');
        if (is_string($redirectUrl) && $redirectUrl !== '') {
            return $redirectUrl;
        }

        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || trim($serverKey) === '') {
            Log::error('Snap tidak dapat dibuat karena server key belum dikonfigurasi.', [
                'order_id' => $pesanan->kode,
            ]);

            throw new RuntimeException('Konfigurasi pembayaran belum tersedia.');
        }

        $payload = $this->requestPayload($pesanan);
        $baseUrl = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/snap/v1/transactions', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Tidak dapat terhubung ke Midtrans Snap.', [
                'order_id' => $pesanan->kode,
            ]);

            throw new RuntimeException('Layanan pembayaran sedang tidak dapat dihubungi.', previous: $exception);
        }

        $data = $response->json();
        $token = is_array($data) ? ($data['token'] ?? null) : null;
        $redirectUrl = is_array($data) ? ($data['redirect_url'] ?? null) : null;
        $redirectHost = is_string($redirectUrl) ? parse_url($redirectUrl, PHP_URL_HOST) : null;
        $expectedHost = parse_url($baseUrl, PHP_URL_HOST);

        if (
            ! $response->successful()
            || ! is_string($token)
            || ! is_string($redirectUrl)
            || parse_url($redirectUrl, PHP_URL_SCHEME) !== 'https'
            || $redirectHost !== $expectedHost
        ) {
            Log::warning('Midtrans Snap menolak pembuatan transaksi.', [
                'order_id' => $pesanan->kode,
                'http_status' => $response->status(),
            ]);

            throw new RuntimeException('Transaksi pembayaran gagal disiapkan. Silakan coba lagi.');
        }

        $pembayaran->update([
            'referensi' => $token,
            'payload' => array_merge($pembayaran->payload ?? [], [
                'snap' => [
                    'token' => $token,
                    'redirect_url' => $redirectUrl,
                ],
            ]),
        ]);

        return $redirectUrl;
    }

    private function requestPayload(Pesanan $pesanan): array
    {
        $pesanan->loadMissing(['pembeli', 'item.produk']);
        $items = $pesanan->item->map(fn ($item) => [
            'id' => 'produk-'.$item->produk_id,
            'price' => $item->harga_satuan,
            'quantity' => $item->jumlah,
            'name' => Str::limit($item->produk->nama, 50, ''),
        ])->all();

        if ($pesanan->ongkir > 0) {
            $items[] = [
                'id' => 'ongkir',
                'price' => $pesanan->ongkir,
                'quantity' => 1,
                'name' => 'Ongkos kirim',
            ];
        }

        return [
            'transaction_details' => [
                'order_id' => $pesanan->kode,
                'gross_amount' => $pesanan->total,
            ],
            'item_details' => $items,
            'callbacks' => [
                'finish' => route('pesanan.show', $pesanan),
            ],
            'customer_details' => array_filter([
                'first_name' => Str::limit($pesanan->pembeli->name, 50, ''),
                'email' => $pesanan->pembeli->email,
                'phone' => $pesanan->pembeli->no_hp,
            ], fn ($value) => $value !== null && $value !== ''),
            'credit_card' => ['secure' => true],
        ];
    }
}
