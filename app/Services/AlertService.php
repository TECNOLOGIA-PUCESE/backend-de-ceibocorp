<?php

namespace App\Services;

use App\Models\Stock;
use App\Models\StockAlert;
use App\Models\AlertThreshold;

class AlertService
{
    public function evaluate(Stock $stock): void
    {
        // Cargar relaciones necesarias para evaluar umbrales
        $stock->loadMissing('plantSize.plant.category');

        $thresholds = $this->getApplicableThresholds($stock);

        foreach ($thresholds as $threshold) {
            $isBelow = $stock->sellable_quantity < $threshold->min_quantity;

            $existingAlert = StockAlert::where('stock_id', $stock->id)
                ->where('threshold_id', $threshold->id)
                ->where('status', 'active')
                ->first();

            if ($isBelow && !$existingAlert) {
                // Crear alerta nueva
                StockAlert::create([
                    'stock_id'          => $stock->id,
                    'threshold_id'      => $threshold->id,
                    'quantity_at_alert' => $stock->sellable_quantity,
                    'status'            => 'active',
                ]);
            }

            if (!$isBelow && $existingAlert) {
                // Resolver alerta automáticamente
                $existingAlert->update([
                    'status'      => 'resolved',
                    'resolved_at' => now(),
                ]);
            }
        }
    }

    private function getApplicableThresholds(Stock $stock): \Illuminate\Support\Collection
    {
        $categoryId  = $stock->plantSize?->plant?->category_id;
        $plantSizeId = $stock->plant_size_id;
        $hqId        = $stock->headquarter_id;

        return AlertThreshold::where('active', true)
            ->where(function ($q) use ($categoryId, $plantSizeId, $hqId) {
                $q->where(function ($q) use ($hqId) {
                    // Global: aplica a todas las sedes o solo a esta sede
                    $q->where('type', 'global')
                      ->where(function ($q) use ($hqId) {
                          $q->whereNull('headquarter_id')
                            ->orWhere('headquarter_id', $hqId);
                      });
                })
                ->orWhere(function ($q) use ($categoryId, $hqId) {
                    // Por categoría
                    $q->where('type', 'category')
                      ->where('category_id', $categoryId)
                      ->where(function ($q) use ($hqId) {
                          $q->whereNull('headquarter_id')
                            ->orWhere('headquarter_id', $hqId);
                      });
                })
                ->orWhere(function ($q) use ($plantSizeId, $hqId) {
                    // Por plant_size específico
                    $q->where('type', 'plant_size')
                      ->where('plant_size_id', $plantSizeId)
                      ->where(function ($q) use ($hqId) {
                          $q->whereNull('headquarter_id')
                            ->orWhere('headquarter_id', $hqId);
                      });
                });
            })
            ->get();
    }
}