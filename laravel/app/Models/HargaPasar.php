<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HargaPasar extends Model
{
    use HasFactory;

    protected $table = 'harga_pasar';

    protected $fillable = [
        'komoditas_id',
        'tanggal',
        'harga',
        'wilayah',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'harga' => 'integer',
        ];
    }

    public function komoditas(): BelongsTo
    {
        return $this->belongsTo(Komoditas::class, 'komoditas_id');
    }
}
