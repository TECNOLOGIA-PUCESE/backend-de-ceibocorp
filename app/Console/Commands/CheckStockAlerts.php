<?php

namespace App\Console\Commands;

use App\Models\Stock;
use App\Services\AlertService;
use Illuminate\Console\Command;

class CheckStockAlerts extends Command
{
    protected $signature = 'stock:check-alerts';
    protected $description = 'Evalúa todos los stocks activos y genera/resuelve alertas según umbrales configurados';

    public function handle(): int
    {
        $stocks = Stock::where('quantity', '>', 0)
            ->with('plantSize.plant.category', 'headquarter')
            ->get();

        $created  = 0;
        $resolved = 0;

        $alertService = app(AlertService::class);

        foreach ($stocks as $stock) {
            $before = $stock->alerts()->where('status', 'active')->count();
            $alertService->evaluate($stock->fresh());
            $after = $stock->fresh()->alerts()->where('status', 'active')->count();

            if ($after > $before) {
                $created++;
            } elseif ($after < $before) {
                $resolved++;
            }
        }

        $this->info("Stocks evaluados: {$stocks->count()}");
        $this->info("Alertas creadas: {$created}");
        $this->info("Alertas resueltas: {$resolved}");

        return self::SUCCESS;
    }
}
