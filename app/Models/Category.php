<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 
        'description'
    ];

    // Una categoría tiene muchas plantas (one to many)
    public function plants()
    {
        return $this->hasMany(Plant::class);
    }
}