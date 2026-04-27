<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class StockAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_id',
        'threshold_id',
        'quantity_at_alert',
        'status',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function stock()
    {
        return $this->belongsTo(Stock::class);
    }

    public function threshold()
    {
        return $this->belongsTo(AlertThreshold::class);
    }
}