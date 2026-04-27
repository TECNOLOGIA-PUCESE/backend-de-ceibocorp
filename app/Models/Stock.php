<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_size_id',
        'headquarter_id',
        'quantity',
        'recovery_quantity',
        'description',
        'status',
    ];

    protected $appends = ['sellable_quantity'];

    public function getSellableQuantityAttribute()
    {
        return max(0, $this->quantity - $this->recovery_quantity);
    }

    public function plantSize()
    {
        return $this->belongsTo(PlantSize::class);
    }

    public function headquarter()
    {
        return $this->belongsTo(Headquarter::class, 'headquarter_id');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function alerts()
    {
        return $this->hasMany(StockAlert::class);
    }
}
