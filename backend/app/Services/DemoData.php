<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Analysis;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\Transaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Genera la base de ejemplo (conexión "demo") con seis meses de movimientos inventados pero creíbles,
 * fechados respecto a hoy, para grabar la app sin mostrar datos reales.
 */
class DemoData
{
    public function path(): string
    {
        return (string) config('database.connections.demo.database');
    }

    public function exists(): bool
    {
        return is_file($this->path()) && filesize($this->path()) > 0;
    }

    public function generate(): array
    {
        $path = $this->path();
        $real = (string) config('database.connections.sqlite.database');
        $same = $path === $real || (realpath($path) !== false && realpath($path) === realpath($real));
        abort_if($path === '' || $same, 500, 'La base de ejemplo no puede ser la real.');
        DB::purge('demo');
        File::delete([$path, "$path-wal", "$path-shm"]);
        File::put($path, '');
        Artisan::call('migrate', ['--database' => 'demo', '--force' => true]);

        $previous = DB::getDefaultConnection();
        DB::setDefaultConnection('demo');
        try {
            return DB::transaction(fn () => $this->fill());
        } finally {
            DB::setDefaultConnection($previous);
        }
    }

    private function fill(): array
    {
        mt_srand(2026);
        (new DatabaseSeeder)->run();
        // Una sola bolsa, igual que la app real.
        Account::query()->whereIn('type', ['efectivo', 'credito'])->update(['archived' => true]);
        $money = Account::where('type', 'debito')->first();
        $money->update(['name' => 'Mi dinero', 'color' => '#00f0ff', 'initial_balance' => 2000, 'position' => 0]);
        $savings = Account::where('type', 'ahorro')->first();
        $savings->update(['initial_balance' => 6000, 'target_amount' => 30000, 'color' => '#e8ff3a']);
        $cat = fn (string $name) => Category::where('name', $name)->value('id');

        $tz = config('finanzas.timezone');
        $today = now($tz)->startOfDay();
        $start = $today->copy()->startOfMonth()->subMonths(5);
        $add = function (string $kind, float $amount, Carbon $day, ?string $category, string $description, array $extra = []) use ($money, $cat, $today): void {
            if ($day->gt($today)) {
                return;
            }
            Transaction::create(['kind' => $kind, 'amount' => round($amount, 2), 'account_id' => $extra['account_id'] ?? $money->id, 'to_account_id' => $extra['to_account_id'] ?? null,
                'category_id' => $category ? $cat($category) : null, 'occurred_on' => $day->toDateString(), 'description' => $description, 'source' => $extra['source'] ?? 'manual']);
        };
        $pick = fn (array $list) => $list[mt_rand(0, count($list) - 1)];

        for ($m = $start->copy(); $m->lte($today); $m->addMonth()) {
            $days = $m->daysInMonth;
            $late = $m->copy()->day($days);
            $add('ingreso', 13500, $m->copy()->day(15), 'Nómina', 'Quincena');
            $add('ingreso', 13500, $late, 'Nómina', 'Quincena');
            if (mt_rand(0, 2) > 0) {
                $add('ingreso', mt_rand(25, 70) * 100, $m->copy()->day(mt_rand(5, 25)), 'Freelance', $pick(['Landing para cliente', 'Ajustes de app', 'Proyecto freelance']));
            }
            $add('gasto', 6500, $m->copy()->day(1), 'Casa', 'Renta', ['source' => 'recurrente']);
            $add('gasto', mt_rand(380, 520), $m->copy()->day(6), 'Casa', 'Luz');
            $add('gasto', 499, $m->copy()->day(9), 'Casa', 'Internet', ['source' => 'recurrente']);
            $add('gasto', 219, $m->copy()->day(8), 'Suscripciones', 'Netflix', ['source' => 'recurrente']);
            $add('gasto', 129, $m->copy()->day(12), 'Suscripciones', 'Spotify', ['source' => 'recurrente']);
            $add('gasto', 399, $m->copy()->day(20), 'Suscripciones', 'Claude', ['source' => 'recurrente']);
            $add('gasto', 900, $m->copy()->day(15), 'Deudas', 'Pago deuda', ['source' => 'recurrente']);
            $add('gasto', 900, $late, 'Deudas', 'Pago deuda', ['source' => 'recurrente']);
            $add('transferencia', 1500, $m->copy()->day(16), null, 'Ahorro apartado', ['to_account_id' => $savings->id]);
            $add('transferencia', 1500, $late, null, 'Ahorro apartado', ['to_account_id' => $savings->id]);
            for ($w = 0; $w < 5; $w++) {
                $add('gasto', mt_rand(650, 1250), $m->copy()->day(min($days, 3 + $w * 7)), 'Súper', $pick(['Súper Walmart', 'Súper Soriana', 'Despensa']));
                $add('gasto', mt_rand(400, 700), $m->copy()->day(min($days, 5 + $w * 7)), 'Transporte', 'Gasolina');
            }
            for ($d = 1; $d <= $days; $d += mt_rand(1, 3)) {
                [$c, $desc, $lo, $hi] = $pick([['Comida', 'Tacos', 90, 220], ['Comida', 'Café', 45, 95], ['Comida', 'Comida', 150, 380], ['Comida', 'Rappi', 160, 340], ['Transporte', 'Uber', 70, 190], ['Ocio', 'Cine', 180, 320], ['Comida', 'Desayuno', 80, 160]]);
                $add('gasto', mt_rand($lo, $hi), $m->copy()->day($d), $c, $desc, ['source' => mt_rand(0, 2) === 0 ? 'telegram' : 'manual']);
            }
            if (mt_rand(0, 1)) {
                $add('gasto', mt_rand(5, 18) * 100, $m->copy()->day(mt_rand(10, 26)), 'Tecnología', $pick(['Teclado', 'Cable USB-C', 'SSD externo', 'Mouse']));
            }
            if (mt_rand(0, 2) === 0) {
                $add('gasto', mt_rand(4, 12) * 100, $m->copy()->day(mt_rand(10, 26)), 'Ropa', $pick(['Tenis', 'Playeras']));
            }
            $add('gasto', mt_rand(300, 900), $m->copy()->day(mt_rand(17, 27)), 'Ocio', $pick(['Salida con amigos', 'Videojuego', 'Concierto']));
        }
        $add('transferencia', 2000, $today->copy()->subMonthNoOverflow()->day(22), null, 'Retiro del ahorro: dentista', ['account_id' => $savings->id, 'to_account_id' => $money->id]);
        $add('gasto', 1800, $today->copy()->subMonthNoOverflow()->day(22), 'Salud', 'Dentista');

        foreach ([['Comida', 4500], ['Súper', 4500], ['Transporte', 2800], ['Ocio', 1200], ['Suscripciones', 800]] as [$name, $amount]) {
            Budget::create(['category_id' => $cat($name), 'amount' => $amount, 'period' => 'mensual']);
        }
        $next = fn (int $day) => ($today->day < $day ? $today->copy()->day($day) : $today->copy()->addMonthNoOverflow()->day($day))->toDateString();
        foreach ([['Renta', 'gasto', 6500, 'Casa', 1], ['Netflix', 'gasto', 219, 'Suscripciones', 8], ['Internet', 'gasto', 499, 'Casa', 9], ['Spotify', 'gasto', 129, 'Suscripciones', 12], ['Claude', 'gasto', 399, 'Suscripciones', 20]] as [$name, $kind, $amount, $c, $day]) {
            RecurringRule::create(['name' => $name, 'kind' => $kind, 'amount' => $amount, 'account_id' => $money->id, 'category_id' => $cat($c), 'frequency' => 'mensual', 'day_of_month' => $day, 'next_on' => $next($day), 'mode' => 'auto']);
        }
        RecurringRule::create(['name' => 'Pago deuda', 'kind' => 'gasto', 'amount' => 900, 'account_id' => $money->id, 'category_id' => $cat('Deudas'), 'frequency' => 'quincenal', 'next_on' => $next(15), 'ends_on' => $today->copy()->addMonths(3)->toDateString(), 'mode' => 'auto']);

        $this->sampleAnalyses($today);

        return ['transactions' => Transaction::count(), 'from' => $start->toDateString(), 'to' => $today->toDateString()];
    }

    private function sampleAnalyses(Carbon $today): void
    {
        $ledger = app(Ledger::class);
        $analyzer = app(FinanceAnalyzer::class);
        $periods = [$today->copy()->startOfMonth()->subMonths(2), $today->copy()->startOfMonth()->subMonth()];
        foreach ($periods as $i => $p) {
            $period = $p->format('Y-m');
            $t = $ledger->totals($p->toDateString(), $p->copy()->endOfMonth()->toDateString());
            $rate = $t['ingresos'] > 0 ? round(100 * 3000 / $t['ingresos'], 1) : 0;
            $first = $i === 0;
            $result = [
                'resumen' => $first
                    ? 'Mes estable: entraron $'.number_format($t['ingresos'], 2).' y salieron $'.number_format($t['gastos'], 2).". Apartaste $3,000 ({$rate}% del ingreso). La comida y el súper se llevan la mayor parte y la comida fuera de casa rebasó su presupuesto."
                    : 'Vas mejor que el mes pasado: mantuviste el ahorro de $3,000 por mes y bajaste lo que se va en comida fuera. El retiro de $2,000 del ahorro para el dentista fue justificado, pero conviene reponerlo.',
                'estado' => $first ? 'estable' : 'sano',
                'calificacion' => $first ? 68 : 74,
                'datos_suficientes' => true,
                'comparacion_anterior' => $first ? 'Primer análisis: este es el punto de partida.' : 'Contra el mes anterior: la comida bajó y seguiste apartando cada quincena. Subió el gasto en salud por el dentista.',
                'hallazgos' => [
                    ['titulo' => 'El ahorro ya es costumbre', 'detalle' => 'Apartas $1,500 cada quincena justo después de cobrar.', 'evidencia' => "Transferencias al Fondo de ahorro: \$3,000 = {$rate}% del ingreso", 'tipo' => 'positivo'],
                    ['titulo' => 'Comida fuera de casa', 'detalle' => 'Tacos, Rappi y cafés suman más que el súper algunas semanas.', 'evidencia' => 'Comida vs presupuesto de $4,500', 'tipo' => $first ? 'alerta' : 'neutral'],
                    ['titulo' => 'Suscripciones bajo control', 'detalle' => 'Netflix, Spotify y Claude son el 2.3% del ingreso.', 'evidencia' => '$747 al mes', 'tipo' => 'neutral'],
                ],
                'riesgos' => ['La deuda quincenal de $1,600 sigue hasta que termine el plan.'],
                'recomendaciones' => [],
                'seguimiento' => [],
                'preguntas' => [],
                'informe_telegram' => 'Ejemplo',
            ];
            $analysis = Analysis::create(['period' => $period, 'trigger' => 'auto', 'status' => 'done', 'notify' => true, 'model' => 'opus', 'input' => ['totales_periodo' => $t], 'result' => $result,
                'started_at' => $p->copy()->addMonth()->setTime(9, 0), 'finished_at' => $p->copy()->addMonth()->setTime(9, 1), 'notified_at' => $p->copy()->addMonth()->setTime(9, 1)]);
            $recs = $first
                ? [['Tope semanal para comida fuera', 'Ponte $700 a la semana para tacos, Rappi y cafés.', 700, 'Cada semana', 'alta', 'hecha'], ['Subir el apartado a $1,750', 'Cuando termine la deuda, pasa esos pesos al ahorro.', 1750, 'Al terminar el plan de la deuda', 'media', 'pendiente'], ['Revisar suscripciones cada trimestre', 'Cancela la que no hayas usado.', null, 'Cada 3 meses', 'baja', 'ignorada']]
                : [['Reponer el retiro del dentista', 'Aparta $500 extra por quincena hasta reponer los $2,000.', 500, 'Próximas 2 quincenas', 'alta', 'pendiente'], ['Fondo de emergencia de 3 meses', 'La meta del Fondo de ahorro ($30,000) cubre unos 3 meses de gastos fijos.', 30000, 'Diciembre', 'media', 'pendiente']];
            foreach ($recs as $k => [$title, $detail, $amount, $deadline, $priority, $status]) {
                $analysis->recommendations()->create(['position' => $k, 'title' => $title, 'detail' => $detail, 'amount' => $amount, 'deadline' => $deadline, 'priority' => $priority, 'status' => $status]);
            }
            $result['recomendaciones'] = array_map(fn ($r) => ['titulo' => $r[0], 'detalle' => $r[1], 'monto_estimado' => $r[2], 'plazo' => $r[3], 'prioridad' => $r[4]], $recs);
            $analysis->update(['result' => $result]);
        }
        $analyzer->setGoals('Ejemplo: juntar un fondo de emergencia de $30,000 para diciembre y terminar de pagar la deuda.');
    }
}
