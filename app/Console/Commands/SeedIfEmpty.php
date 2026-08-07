<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SeedIfEmpty extends Command
{
    protected $signature = 'db:seed-if-empty';

    protected $description = 'Sembra la BD solo si no hay usuarios (evita resetear datos en redeploys)';

    public function handle(): int
    {
        if (User::exists()) {
            $this->info('BD ya sembrada, se omite');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--force' => true]);

        return self::SUCCESS;
    }
}
