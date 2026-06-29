<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgarGps extends Command
{
    protected $signature   = 'gps:purgar {--dias=7}';
    protected $description = 'Elimina registros GPS con más de N días de antigüedad';

    public function handle(): int
    {
        $dias = (int) $this->option('dias');

        $eliminados = DB::table('gps_locations')
            ->where('recorded_at', '<', now()->subDays($dias))
            ->delete();

        $this->info("✓ Purga GPS: {$eliminados} registros eliminados (>{$dias} días).");

        return self::SUCCESS;
    }
}
