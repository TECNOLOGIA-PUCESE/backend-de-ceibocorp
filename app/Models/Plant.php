<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'description', 
        'category_id',
        'headquarter_id'
    ];

    // Una planta pertenece a una categoría (many to one)
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    // Una planta tiene muchos tamaños (one to many)
    public function plantSizes()
    {
        return $this->hasMany(PlantSize::class);
    }

    public function headquarter()
    {
        return $this->belongsTo(Headquarter::class);
    }
}