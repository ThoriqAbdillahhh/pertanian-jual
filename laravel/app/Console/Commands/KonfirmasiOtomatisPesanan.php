<?php

namespace App\Console\Commands;

use App\Models\Pesanan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pesanan:auto-konfirmasi')]
#[Description('Konfirmasi otomatis pesanan yang telah dikirim selama batas waktu yang ditentukan')]
class KonfirmasiOtomatisPesanan extends Command
{
    public function handle(): int
    {
        $hari = (int) config('pesanan.auto_konfirmasi_hari');

        if ($hari < 1) {
            $this->error('PESANAN_AUTO_KONFIRMASI_HARI harus berupa bilangan positif.');

            return self::FAILURE;
        }

        $jumlah = Pesanan::query()
            ->where('status', 'dikirim')
            ->whereNotNull('dikirim_pada')
            ->where('dikirim_pada', '<=', now()->subDays($hari))
            ->update([
                'status' => 'diterima',
                'updated_at' => now(),
            ]);

        $this->info("{$jumlah} pesanan dikonfirmasi otomatis.");

        return self::SUCCESS;
    }
}
