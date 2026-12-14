<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Produk extends Model
{
    use HasFactory;

    protected $table = 'produk';

    protected $fillable = [
        'kelompok_tani_id',
        'komoditas_id',
        'nama',
        'deskripsi',
        'spesifikasi_panen',
        'foto',
        'harga_petani',
        'stok',
        'status',
        'tanggal_panen',
    ];

    protected function casts(): array
    {
        return [
            'harga_petani' => 'integer',
            'stok' => 'integer',
            'tanggal_panen' => 'date',
        ];
    }

    public function kelompokTani(): BelongsTo
    {
        return $this->belongsTo(KelompokTani::class, 'kelompok_tani_id');
    }

    public function komoditas(): BelongsTo
    {
        return $this->belongsTo(Komoditas::class, 'komoditas_id');
    }

    public function ulasan(): HasManyThrough
    {
        return $this->hasManyThrough(
            Ulasan::class,
            PesananItem::class,
            'produk_id',
            'pesanan_item_id',
        );
    }

    public function hargaPasarTerbaru(): ?HargaPasar
    {
        $wilayah = $this->kelompokTani->wilayah;

        return $this->komoditas
            ->hargaPasar()
            ->where(function ($query) {
                $query->where('wilayah', $this->kelompokTani->wilayah)
                    ->orWhere('wilayah', 'Nasional');
            })
            ->orderByRaw('CASE WHEN wilayah = ? THEN 0 ELSE 1 END', [$wilayah])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();
    }

    public function getSelisihAttribute(): ?int
    {
        $hargaPasar = $this->hargaPasarTerbaru();

        return $hargaPasar ? $hargaPasar->harga - $this->harga_petani : null;
    }

    public function getPersenAttribute(): ?float
    {
        $hargaPasar = $this->hargaPasarTerbaru();
        if (! $hargaPasar || $hargaPasar->harga === 0) {
            return null;
        }

        return round((($hargaPasar->harga - $this->harga_petani) / $hargaPasar->harga) * 100, 2);
    }
}
