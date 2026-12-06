<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Pesanan extends Model
{
    use HasFactory;

    protected $table = 'pesanan';

    protected $fillable = [
        'kode', 'user_id', 'kelompok_tani_id', 'total', 'metode_pengiriman',
        'ongkir', 'alamat_kirim', 'status', 'dana_diteruskan_oleh',
        'dana_diteruskan_pada', 'dikirim_pada',
    ];

    protected function casts(): array
    {
        return [
            'total' => 'integer',
            'ongkir' => 'integer',
            'dana_diteruskan_pada' => 'datetime',
            'dikirim_pada' => 'datetime',
        ];
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kelompokTani(): BelongsTo
    {
        return $this->belongsTo(KelompokTani::class, 'kelompok_tani_id');
    }

    public function item(): HasMany
    {
        return $this->hasMany(PesananItem::class, 'pesanan_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'pesanan_id');
    }

    public function penerusDana(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dana_diteruskan_oleh');
    }

    public function teruskanDanaOleh(User $admin): bool
    {
        return DB::transaction(function () use ($admin): bool {
            $pesanan = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($pesanan->status !== 'diterima') {
                return false;
            }

            $pesanan->update([
                'status' => 'dana_diteruskan',
                'dana_diteruskan_oleh' => $admin->id,
                'dana_diteruskan_pada' => now(),
            ]);

            return true;
        });
    }

    public function tandaiDikirim(): bool
    {
        return DB::transaction(function (): bool {
            $pesanan = self::query()->lockForUpdate()->findOrFail($this->id);

            if ($pesanan->status !== 'dibayar_ditahan') {
                return false;
            }

            $pesanan->update([
                'status' => 'dikirim',
                'dikirim_pada' => now(),
            ]);

            return true;
        });
    }
}
