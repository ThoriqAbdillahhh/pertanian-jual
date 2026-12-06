<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ulasan extends Model
{
    protected $table = 'ulasan';

    protected $fillable = ['pesanan_item_id', 'user_id', 'rating', 'isi'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PesananItem::class, 'pesanan_item_id');
    }

    public function pembeli(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
