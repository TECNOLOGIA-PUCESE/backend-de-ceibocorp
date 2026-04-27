<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlantSize extends Model
{
    use HasFactory;

    protected $fillable = [
        'plant_id',
        'size_name',
        'unit_price',
        'wholesale_price',
    ];

    // Un tamaño pertenece a una planta (many to one)
    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    // Un tamaño tiene muchos registros de stock (one to many)
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    // Un tamaño aparece en muchos detalles de venta (one to many)
    public function saleDetails()
    {
        return $this->hasMany(SaleDetail::class);
    }
}