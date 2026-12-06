<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TiketBalasan extends Model
{
    protected $table = 'tiket_balasan';

    protected $fillable = ['tiket_id', 'user_id', 'isi'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
