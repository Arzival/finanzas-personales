<?php

namespace App\Services;

use App\Models\Transaction;

/** Captura rápida por texto ("café 45", "ayer gasolina 600 con crédito"), usada por el API y por el bot. */
class QuickCapture
{
    public function __construct(private QuickParser $parser) {}

    /** Interpreta y, si $confirm, registra. Devuelve ['parsed' => …, 'transaction' => ?Transaction]. */
    public function record(string $text, string $source = 'manual', bool $confirm = true, ?string $occurredOn = null): array
    {
        $parsed = $this->parser->parse($text);
        if (! $parsed['ok'] || ! $confirm) {
            return ['parsed' => $parsed, 'transaction' => null];
        }
        abort_unless($parsed['account_id'], 422, 'No hay cuentas configuradas.');
        $tx = Transaction::create(['kind' => $parsed['kind'], 'amount' => $parsed['amount'], 'account_id' => $parsed['account_id'], 'to_account_id' => $parsed['to_account_id'], 'category_id' => $parsed['category_id'],
            'occurred_on' => $occurredOn ?? $parsed['occurred_on'] ?? now(config('finanzas.timezone'))->toDateString(), 'description' => $parsed['description'] ?? $parsed['original'], 'source' => $source]);

        return ['parsed' => $parsed, 'transaction' => $tx->load(['account:id,name', 'toAccount:id,name', 'category:id,name'])];
    }

    /** Borra el último movimiento de esa fuente. Devuelve su copia o null. */
    public function undo(string $source = 'telegram'): ?array
    {
        $tx = Transaction::query()->where('source', $source)->orderByDesc('id')->first();
        if (! $tx) {
            return null;
        }
        $copy = $tx->load(['account:id,name', 'category:id,name'])->toArray();
        $tx->delete();

        return $copy;
    }

    /** La línea que responde el bot al registrar algo (la misma que daba el bot del hub). */
    public static function replyLine(array $p, array $tx): string
    {
        $amount = number_format((float) $p['amount'], 2);
        $desc = (string) ($p['description'] ?? '');
        $what = match (true) {
            $p['kind'] === 'ingreso' => "💰 Ingreso de \$$amount",
            $p['kind'] === 'transferencia' && str_starts_with($desc, 'Retiro del ahorro') => "🏦 Sacaste \$$amount de {$p['account']} a {$p['to_account']}",
            $p['kind'] === 'transferencia' && str_starts_with($desc, 'Ahorro apartado') => "🐷 Apartaste \$$amount en {$p['to_account']}",
            $p['kind'] === 'transferencia' => "🔁 Transferencia de \$$amount a {$p['to_account']}",
            default => "💸 Gasto de \$$amount",
        };
        $line = "$what · ".($p['category'] ?? 'sin categoría').' · '.($p['account'] ?? '?').' · '.(substr((string) ($tx['occurred_on'] ?? ''), 0, 10) ?: 'hoy').' (#'.$tx['id'].')';
        if (! empty($p['guessed'])) {
            $line .= "\nAdiviné: ".implode(', ', $p['guessed']).'. Corrígelo en Finanzas si no es así.';
        }

        return $line;
    }
}
