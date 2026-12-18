<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Analysis;
use App\Models\AnalysisRecommendation;
use App\Models\RecurringRule;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Análisis financiero mensual con la CLI de Claude Code (suscripción del dueño).
 * La IA no toca la base: recibe un paquete de datos del periodo más la memoria de análisis anteriores
 * (con el estado que el dueño le dio a cada recomendación) y devuelve un resultado con esquema fijo.
 */
class FinanceAnalyzer
{
    public function __construct(private Ledger $ledger) {}

    public static function previousMonth(): string
    {
        return now(config('finanzas.timezone'))->startOfMonth()->subMonth()->format('Y-m');
    }

    public function goals(): ?string
    {
        $value = DB::table('settings')->where('key', 'goals')->value('value');

        return $value !== null && trim($value) !== '' ? $value : null;
    }

    public function setGoals(?string $goals): void
    {
        DB::table('settings')->updateOrInsert(['key' => 'goals'], ['value' => $goals, 'updated_at' => now(), 'created_at' => now()]);
    }

    /** Datos del periodo que verá la IA. Solo descripciones y notas que el dueño escribió o aprobó. */
    public function snapshot(string $period): array
    {
        $tz = config('finanzas.timezone');
        $start = Carbon::createFromFormat('Y-m-d', "$period-01", $tz)->startOfDay();
        $end = $start->copy()->endOfMonth();
        $today = now($tz)->startOfDay();
        [$from, $to] = [$start->toDateString(), $end->toDateString()];

        $accounts = Account::query()->orderBy('position')->orderBy('id')->get()->map(fn (Account $a) => [
            'nombre' => $a->name, 'tipo' => $a->type, 'archivada' => $a->archived, 'en_total' => $a->include_in_total,
            'saldo_al_cierre_del_periodo' => $this->ledger->balance($a, $end), 'saldo_hoy' => $this->ledger->balance($a),
            'meta' => $a->target_amount !== null ? (float) $a->target_amount : null, 'limite_credito' => $a->credit_limit !== null ? (float) $a->credit_limit : null,
        ])->values()->all();

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $start->copy()->subMonths($i);
            $months[] = ['mes' => $m->format('Y-m')] + $this->ledger->totals($m->toDateString(), $m->copy()->endOfMonth()->toDateString());
        }
        $prevStart = $start->copy()->subMonth();

        $transactions = Transaction::query()->with(['account:id,name', 'toAccount:id,name', 'category:id,name'])
            ->whereBetween('occurred_on', [$from, $to])->orderBy('occurred_on')->orderBy('id')->get()
            ->map(fn (Transaction $t) => array_filter([
                'fecha' => $t->occurred_on->format('Y-m-d'), 'tipo' => $t->kind, 'monto' => (float) $t->amount, 'cuenta' => $t->account?->name,
                'hacia' => $t->toAccount?->name, 'categoria' => $t->category?->name, 'descripcion' => $t->description, 'notas' => $t->notes, 'origen' => $t->source,
            ], fn ($v) => $v !== null && $v !== ''))->values()->all();

        $transfers = Transaction::query()->whereBetween('occurred_on', [$from, $to])->where('kind', 'transferencia')->with(['account:id,name', 'toAccount:id,name'])->get()
            ->groupBy(fn ($t) => ($t->account?->name ?? '?').' → '.($t->toAccount?->name ?? '?'))
            ->map(fn ($g, $k) => ['ruta' => $k, 'total' => round((float) $g->sum('amount'), 2), 'movimientos' => $g->count()])->values()->all();

        return [
            'periodo' => $period,
            'desde' => $from,
            'hasta' => $to,
            'periodo_completo' => $end->lt($today),
            'generado' => now($tz)->toDateTimeString(),
            'moneda' => config('finanzas.currency'),
            'metas_del_dueno' => $this->goals(),
            'totales_periodo' => $this->ledger->totals($from, $to),
            'totales_mes_anterior' => $this->ledger->totals($prevStart->toDateString(), $prevStart->copy()->endOfMonth()->toDateString()),
            'ultimos_6_meses' => $months,
            'gasto_por_categoria' => $this->ledger->byCategory($from, $to),
            'gasto_por_categoria_mes_anterior' => $this->ledger->byCategory($prevStart->toDateString(), $prevStart->copy()->endOfMonth()->toDateString()),
            'ingreso_por_categoria' => $this->ledger->byCategory($from, $to, 'ingreso'),
            'transferencias' => $transfers,
            'presupuestos' => $this->ledger->budgets($from, $to),
            'cuentas' => $accounts,
            'recurrentes_activos' => RecurringRule::query()->where('active', true)->with(['account:id,name', 'category:id,name'])->get()->map(fn ($r) => [
                'nombre' => $r->name, 'tipo' => $r->kind, 'monto' => (float) $r->amount, 'frecuencia' => $r->frequency, 'cuenta' => $r->account?->name, 'categoria' => $r->category?->name, 'modo' => $r->mode,
            ])->values()->all(),
            'movimientos' => $transactions,
            'total_movimientos' => count($transactions),
        ];
    }

    /** Memoria: análisis terminados anteriores, del más reciente al más viejo. */
    public function history(Analysis $current): array
    {
        return Analysis::query()->where('status', 'done')->where('id', '!=', $current->id)
            ->where('period', '<=', $current->period)->orderByDesc('period')->orderByDesc('id')
            ->limit((int) config('finanzas.analysis.history', 6))->with('recommendations')->get()
            ->map(fn (Analysis $a) => [
                'periodo' => $a->period,
                'fecha' => $a->finished_at?->timezone(config('finanzas.timezone'))->toDateString(),
                'estado' => $a->result['estado'] ?? null,
                'calificacion' => $a->result['calificacion'] ?? null,
                'resumen' => $a->result['resumen'] ?? null,
                'hallazgos' => array_map(fn ($h) => $h['titulo'] ?? '', $a->result['hallazgos'] ?? []),
                'totales_de_ese_periodo' => $a->input['totales_periodo'] ?? null,
                'cuentas_al_cierre' => array_map(fn ($c) => ['nombre' => $c['nombre'], 'saldo' => $c['saldo_al_cierre_del_periodo']], $a->input['cuentas'] ?? []),
                'recomendaciones' => $a->recommendations->map(fn (AnalysisRecommendation $r) => [
                    'id' => $r->id, 'titulo' => $r->title, 'detalle' => $r->detail, 'monto' => $r->amount !== null ? (float) $r->amount : null, 'plazo' => $r->deadline,
                    'estado_que_marco_el_dueno' => $r->status, 'nota_del_dueno' => $r->status_note,
                ])->all(),
            ])->all();
    }

    public function schema(): array
    {
        $str = ['type' => 'string'];

        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['resumen', 'estado', 'calificacion', 'datos_suficientes', 'comparacion_anterior', 'hallazgos', 'riesgos', 'recomendaciones', 'seguimiento', 'preguntas', 'informe_telegram'],
            'properties' => [
                'resumen' => $str,
                'estado' => ['type' => 'string', 'enum' => ['critico', 'ajustado', 'estable', 'sano']],
                'calificacion' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 100],
                'datos_suficientes' => ['type' => 'boolean'],
                'comparacion_anterior' => $str,
                'hallazgos' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['titulo', 'detalle', 'evidencia', 'tipo'], 'properties' => [
                    'titulo' => $str, 'detalle' => $str, 'evidencia' => $str, 'tipo' => ['type' => 'string', 'enum' => ['positivo', 'alerta', 'riesgo', 'neutral']],
                ]]],
                'riesgos' => ['type' => 'array', 'items' => $str],
                'recomendaciones' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['titulo', 'detalle', 'monto_estimado', 'plazo', 'prioridad'], 'properties' => [
                    'titulo' => $str, 'detalle' => $str, 'monto_estimado' => ['type' => ['number', 'null']], 'plazo' => $str, 'prioridad' => ['type' => 'string', 'enum' => ['alta', 'media', 'baja']],
                ]]],
                'seguimiento' => ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => false, 'required' => ['recomendacion_id', 'cumplida', 'comentario'], 'properties' => [
                    'recomendacion_id' => ['type' => 'integer'], 'cumplida' => ['type' => 'string', 'enum' => ['si', 'parcial', 'no', 'sin_datos']], 'comentario' => $str,
                ]]],
                'preguntas' => ['type' => 'array', 'items' => $str],
                'informe_telegram' => $str,
            ],
        ];
    }

    public function prompt(array $snapshot, array $history): string
    {
        $data = json_encode(['datos_del_periodo' => $snapshot, 'analisis_anteriores' => $history], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        $owner = trim((string) config('finanzas.owner_name')) ?: 'la persona dueña de esta app';

        return <<<PROMPT
Eres el asesor financiero personal de {$owner}. Analiza sus finanzas del periodo {$snapshot['periodo']} con los datos de abajo y devuelve el resultado con el esquema JSON pedido. Todo en español de México, directo y sin rodeos, como alguien de confianza.

Cómo leer los datos:
- Montos en MXN. Los ingresos y gastos son lo que entra y sale; las transferencias solo mueven dinero entre sus cuentas (apartar a "Fondo de ahorro" es ahorro, no gasto).
- La categoría "Deudas" agrupa pagos de deudas y cuotas de créditos que no están modelados como cuenta. Una cuenta de crédito con saldo negativo es deuda.
- "periodo_completo": false significa que el mes aún no termina; dilo y no extrapoles como si estuviera cerrado.
- Las metas del dueño, si existen, son la vara principal para juzgar.
- "analisis_anteriores" es tu memoria: lo que dijiste antes, las cifras de entonces y lo que el dueño marcó en cada recomendación (pendiente, hecha, ignorada, con su nota). Úsala para comparar y para no repetir consejos que ya ignoró sin buscar otro enfoque.

Reglas:
- Usa solo estos datos. Cada hallazgo lleva en "evidencia" las cifras concretas de donde sale. No inventes ingresos, deudas ni gastos que no estén.
- Si hay pocos movimientos o falta información (por ejemplo cuentas con saldo cero que seguramente no están registradas), pon "datos_suficientes": false, dilo en el resumen, baja tu confianza y pregunta lo necesario en "preguntas". No rellenes con generalidades.
- Revisa el ciclo de pagos (quincenas): cuánto dinero queda entre un pago y otro, si el gasto se concentra después de cobrar.
- Mide: tasa de ahorro (apartado ÷ ingresos), peso de las deudas sobre el ingreso, suscripciones y recurrentes, categorías que crecieron contra el mes anterior, presupuestos excedidos.
- "recomendaciones": de 2 a 5, accionables y medibles, con monto estimado en MXN cuando aplique y un plazo claro. Nada de "gasta menos" sin decir cuánto y en qué.
- "seguimiento": una entrada por cada recomendación de los análisis anteriores que puedas evaluar con estos datos (usa su "id"). Si no hay análisis anteriores, deja la lista vacía.
- "comparacion_anterior": qué mejoró y qué empeoró contra el análisis anterior; si no hay, dilo en una frase.
- "estado" y "calificacion" (0 a 100) reflejan la salud financiera del periodo.
- "informe_telegram": el informe que le llegará por Telegram. Texto plano (sin markdown), máximo 1,200 caracteres, con unos pocos emojis como viñetas: cómo le fue en una línea, ingresos, gastos y lo apartado, los 2 o 3 hallazgos clave con cifras, y las recomendaciones principales.

Datos:
$data
PROMPT;
    }

    public function command(): array
    {
        $binary = (string) config('finanzas.analysis.claude_path');
        if (! is_executable($binary)) {
            throw new RuntimeException('No encontré la CLI de Claude en '.$binary.'.');
        }

        return [$binary, '-p', '--output-format', 'json', '--json-schema', json_encode($this->schema(), JSON_THROW_ON_ERROR), '--tools', 'Read', '--allowedTools', 'Read', '--permission-mode', 'dontAsk',
            '--strict-mcp-config', '--mcp-config', '{"mcpServers":{}}', '--settings', '{"disableAllHooks":true}', '--setting-sources', 'user', '--no-session-persistence', '--max-turns', '10', '--model', (string) config('finanzas.analysis.model')];
    }

    /** Ejecuta un análisis en cola o fallido. Deja el registro en done o failed. */
    public function run(Analysis $analysis): Analysis
    {
        $analysis->update(['status' => 'running', 'started_at' => now(), 'error' => null, 'model' => config('finanzas.analysis.model')]);
        try {
            $snapshot = $this->snapshot($analysis->period);
            $history = $this->history($analysis);
            $directory = storage_path("app/private/analyses/{$analysis->id}");
            File::ensureDirectoryExists($directory, 0700);
            File::put("$directory/context.json", json_encode(['datos_del_periodo' => $snapshot, 'analisis_anteriores' => $history], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            $process = new Process($this->command(), $directory, ['ANTHROPIC_API_KEY' => false, 'CLAUDECODE' => false], $this->prompt($snapshot, $history), (float) config('finanzas.analysis.timeout'));
            $process->run();
            if (! $process->isSuccessful()) {
                $output = $process->getErrorOutput().' '.$process->getOutput();
                Log::warning('Finance analysis CLI failed.', ['analysis' => $analysis->id, 'exit' => $process->getExitCode(), 'output' => mb_substr($output, -2000)]);
                throw new RuntimeException(preg_match('/rate.limit|usage.limit|quota|limit reached|out of.*usage/i', $output)
                    ? 'Claude reportó un límite de uso de la suscripción. Reintenta más tarde.'
                    : 'La CLI de Claude no completó el análisis.');
            }
            $envelope = json_decode($process->getOutput(), true);
            if (! is_array($envelope) || ($envelope['is_error'] ?? false) || ! is_array($envelope['structured_output'] ?? null)) {
                throw new RuntimeException('Claude no entregó un resultado estructurado.');
            }
            $result = $this->validate($envelope['structured_output']);
            File::put("$directory/result.json", json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            DB::transaction(function () use ($analysis, $snapshot, $result): void {
                $analysis->recommendations()->delete();
                foreach ($result['recomendaciones'] as $i => $r) {
                    $analysis->recommendations()->create(['position' => $i, 'title' => mb_substr($r['titulo'], 0, 250), 'detail' => $r['detalle'], 'amount' => $r['monto_estimado'], 'deadline' => mb_substr($r['plazo'], 0, 250), 'priority' => $r['prioridad']]);
                }
                $analysis->update(['status' => 'done', 'input' => $snapshot, 'result' => $result, 'finished_at' => now()]);
            });
        } catch (\Throwable $error) {
            $analysis->update(['status' => 'failed', 'error' => mb_substr($error->getMessage(), 0, 500), 'finished_at' => now()]);
        }

        return $analysis->fresh('recommendations');
    }

    public function validate(array $r): array
    {
        foreach ($this->schema()['required'] as $key) {
            if (! array_key_exists($key, $r)) {
                throw new RuntimeException("El análisis llegó sin el campo $key.");
            }
        }
        if (! in_array($r['estado'], ['critico', 'ajustado', 'estable', 'sano'], true)) {
            throw new RuntimeException('Estado de análisis inválido.');
        }
        $r['calificacion'] = max(0, min(100, (int) $r['calificacion']));
        $r['recomendaciones'] = array_values(array_filter($r['recomendaciones'], fn ($x) => is_array($x) && trim((string) ($x['titulo'] ?? '')) !== ''));
        foreach ($r['recomendaciones'] as &$x) {
            $x['monto_estimado'] = is_numeric($x['monto_estimado'] ?? null) ? round((float) $x['monto_estimado'], 2) : null;
            $x['prioridad'] = in_array($x['prioridad'] ?? null, ['alta', 'media', 'baja'], true) ? $x['prioridad'] : 'media';
            $x['detalle'] = (string) ($x['detalle'] ?? '');
            $x['plazo'] = (string) ($x['plazo'] ?? '');
        }
        unset($x);
        $r['informe_telegram'] = mb_substr(trim((string) $r['informe_telegram']), 0, 3000);

        return $r;
    }

    /** Manda el informe por el bot de Telegram de Finanzas. */
    public function notify(Analysis $analysis): bool
    {
        $label = Carbon::createFromFormat('Y-m-d', $analysis->period.'-01')->locale('es')->translatedFormat('F Y');
        $front = rtrim((string) config('finanzas.analysis.front_url'), '/').'/#/analisis';
        $text = $analysis->status === 'done'
            ? "📊 Finanzas · análisis de $label\n\n".($analysis->result['informe_telegram'] ?? $analysis->result['resumen'] ?? '')."\n\nCompleto: $front"
            : "⚠️ Finanzas: el análisis de $label falló. ".($analysis->error ?? '')."\nPuedes relanzarlo desde $front";
        // Por el bot propio de Finanzas (antes salía por el bot del hub).
        if (app(TelegramBot::class)->send($text)) {
            $analysis->update(['notified_at' => now()]);

            return true;
        }
        Log::warning('Finance analysis Telegram notification failed.', ['analysis' => $analysis->id]);

        return false;
    }

    /** Marca como fallidos los análisis que quedaron colgados (proceso muerto o reinicio). */
    public function expireStale(): void
    {
        $limit = now()->subSeconds((int) config('finanzas.analysis.timeout') + 120);
        Analysis::query()->where('status', 'running')->where('started_at', '<', $limit)->update(['status' => 'failed', 'error' => 'El análisis se interrumpió (tiempo agotado o reinicio).', 'finished_at' => now()]);
        Analysis::query()->where('status', 'queued')->where('created_at', '<', $limit)->update(['status' => 'failed', 'error' => 'El análisis nunca arrancó.', 'finished_at' => now()]);
    }
}
