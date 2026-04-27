<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SaleDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'plant_size_id',
        'quantity',
        'price',
        'subtotal',
        'description'
    ];

    // Un detalle pertenece a una venta (many to one)
    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    // Un detalle pertenece a un tamaño de planta (many to one)
    public function plantSize()
    {
        return $this->belongsTo(PlantSize::class);
    }
}