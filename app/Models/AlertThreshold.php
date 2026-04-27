<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AlertThreshold extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'category_id',
        'plant_size_id',
        'headquarter_id',
        'min_quantity',
        'active',
        'description',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function plantSize()
    {
        return $this->belongsTo(PlantSize::class);
    }

    public function headquarter()
    {
        return $this->belongsTo(Headquarter::class);
    }

    public function alerts()
    {
        return $this->hasMany(StockAlert::class, 'threshold_id');
    }
}