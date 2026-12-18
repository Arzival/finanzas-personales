<?php

namespace App\Console\Commands;

use App\Models\Analysis;
use App\Services\FinanceAnalyzer;
use Illuminate\Console\Command;

/**
 * fin:analyze --previous --trigger=auto --notify   (timer del día 1: analiza el mes anterior y avisa por Telegram)
 * fin:analyze --id=N                               (lo lanza la API en segundo plano)
 * fin:analyze --month=2026-09                      (a mano)
 */
class AnalyzeFinances extends Command
{
    protected $signature = 'fin:analyze {--id= : Ejecuta un análisis ya creado} {--month= : Periodo YYYY-MM} {--previous : Analiza el mes anterior}
        {--trigger=manual : manual o auto} {--notify : Manda el informe por Telegram} {--force : Repite aunque el periodo ya tenga análisis automático}';

    protected $description = 'Analiza las finanzas de un mes con Claude y guarda el resultado como memoria para los siguientes';

    public function handle(FinanceAnalyzer $analyzer): int
    {
        $analyzer->expireStale();
        if ($id = $this->option('id')) {
            $analysis = Analysis::find($id);
            if (! $analysis || ! in_array($analysis->status, ['queued', 'failed'], true)) {
                $this->error('Ese análisis no existe o ya se ejecutó.');

                return self::FAILURE;
            }
        } else {
            $period = $this->option('previous') ? FinanceAnalyzer::previousMonth() : ($this->option('month') ?: now(config('finanzas.timezone'))->format('Y-m'));
            if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
                $this->error('Periodo inválido; usa YYYY-MM.');

                return self::FAILURE;
            }
            $trigger = $this->option('trigger') === 'auto' ? 'auto' : 'manual';
            if ($trigger === 'auto' && ! $this->option('force') && Analysis::where('period', $period)->where('trigger', 'auto')->whereIn('status', ['running', 'done'])->exists()) {
                $this->info("El periodo $period ya tiene su análisis automático.");

                return self::SUCCESS;
            }
            if (Analysis::where('status', 'running')->exists()) {
                $this->error('Ya hay un análisis corriendo.');

                return self::FAILURE;
            }
            $analysis = Analysis::create(['period' => $period, 'trigger' => $trigger, 'notify' => (bool) $this->option('notify')]);
        }
        $this->info("Analizando {$analysis->period} (#{$analysis->id})…");
        $analysis = $analyzer->run($analysis);
        if ($analysis->notify) {
            $analyzer->notify($analysis);
        }
        if ($analysis->status !== 'done') {
            $this->error('Falló: '.$analysis->error);

            return self::FAILURE;
        }
        $this->info('Listo: '.($analysis->result['estado'] ?? '').' · '.($analysis->result['calificacion'] ?? '').'/100');

        return self::SUCCESS;
    }
}
