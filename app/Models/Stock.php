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

    protected $appends = ['sellable_quantity', 'alert_threshold'];

    public function getSellableQuantityAttribute()
    {
        return max(0, $this->quantity - $this->recovery_quantity);
    }

    /**
     * Umbral más sensible que aplica a este stock (o null si no hay ninguno).
     * Se usa para marcar alertas visuales en el inventario (ej: ⚠ 5/10 mín).
     */
    public function getAlertThresholdAttribute()
    {
        return app(\App\Services\AlertService::class)
            ->applicableThresholds($this)
            ->sortByDesc('min_quantity')
            ->first();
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
