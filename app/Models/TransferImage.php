<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferImage extends Model
{
    protected $fillable = [
        'transfer_id',
        'user_id',
        'public_id',
        'url',
        'description',
    ];

    public function transfer()
    {
        return $this->belongsTo(Transfer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
