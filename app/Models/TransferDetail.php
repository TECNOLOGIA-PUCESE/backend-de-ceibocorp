<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TransferDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'transfer_id',
        'plant_size_id',
        'quantity',
        'received_quantity',
        'quantity_good',
        'quantity_recovery',
        'quantity_discarded',
        'description',
    ];

    public function transfer()
    {
        return $this->belongsTo(Transfer::class);
    }

    public function plantSize()
    {
        return $this->belongsTo(PlantSize::class);
    }
}