<?php

namespace App\Console\Commands;

use App\Services\RecurringRunner;
use Illuminate\Console\Command;

class RunRecurring extends Command
{
    protected $signature = 'fin:run-recurring';

    protected $description = 'Registra los movimientos recurrentes vencidos (ejecutar a diario)';

    public function handle(RecurringRunner $runner): int
    {
        $result = $runner->run();
        $this->info("Creados: {$result['created']}. Recordatorios: ".count($result['reminders']).'.');
        $this->line(json_encode($result, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
