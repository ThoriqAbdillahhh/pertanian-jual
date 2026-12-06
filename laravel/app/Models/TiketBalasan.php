<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TiketBalasan extends Model
{
    protected $table = 'tiket_balasan';

    protected $fillable = ['tiket_id', 'user_id', 'isi'];
}
