<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * Inserta el umbral global por defecto para que cualquier planta que baje
     * de 10 unidades genere una alerta de stock, sin necesidad de configurarlo.
     */
    public function up(): void
    {
        $exists = DB::table('alert_thresholds')
            ->where('type', 'global')
            ->whereNull('headquarter_id')
            ->exists();

        if (!$exists) {
            DB::table('alert_thresholds')->insert([
                'type'         => 'global',
                'category_id'  => null,
                'plant_size_id' => null,
                'headquarter_id' => null,
                'min_quantity' => 10,
                'active'       => true,
                'description'  => 'Umbral global por defecto (10 unidades)',
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('alert_thresholds')
            ->where('type', 'global')
            ->whereNull('headquarter_id')
            ->where('description', 'Umbral global por defecto (10 unidades)')
            ->delete();
    }
};
