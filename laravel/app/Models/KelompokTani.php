<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KelompokTani extends Model
{
    use HasFactory;

    protected $table = 'kelompok_tani';

    protected $fillable = [
        'user_id',
        'nama',
        'wilayah',
        'alamat_titik_kumpul',
        'ongkir_manual',
        'status_verifikasi',
        'dokumen_verifikasi',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
        ];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'kelompok_tani_id');
    }
}
