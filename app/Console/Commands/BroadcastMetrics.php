<?php

namespace App\Console\Commands;

use App\Events\MetricsUpdated;
use App\Services\ServerMetrics;
use Illuminate\Console\Command;

class BroadcastMetrics extends Command
{
    protected $signature = 'metrics:broadcast {--interval=3 : Segundos entre lecturas}';

    protected $description = 'Lee las métricas del servidor y las emite por WebSocket (una sola lectura para todos los usuarios)';

    public function handle(ServerMetrics $metrics): int
    {
        $interval = max(1, (int) $this->option('interval'));
        $this->info("Emitiendo métricas cada {$interval} s. Ctrl+C para detener.");

        while (true) {
            try {
                MetricsUpdated::dispatch($metrics->snapshot());
            } catch (\Throwable $e) {
                $this->warn('No se pudo emitir: ' . $e->getMessage());
            }
            sleep($interval);
        }
    }
}
