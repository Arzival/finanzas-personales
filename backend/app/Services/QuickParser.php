<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Category;

/**
 * Convierte un texto corto en un movimiento: "café 45", "gasto 350 super con débito", "ingreso 15000 nómina",
 * "transferencia 500 de débito a ahorro", "ahorro 1000". Devuelve los campos y qué se adivinó.
 */
class QuickParser
{
    public function parse(string $text): array
    {
        $original = trim($text);
        $lower = mb_strtolower($original);
        // La fecha va primero para que "el 28 tacos 90" no tome 28 como monto.
        [$occurredOn, $lower] = $this->extractDate($lower);
        $kind = 'gasto';
        // "abono de quincena", "me cayó la quincena", "aguinaldo" también son ingresos (2026-10-30: se registraban como gasto).
        if (preg_match('/\b(ingreso|ingres[oé]|cobr[eé]|me pagaron|me cay[oó]|n[oó]mina|sueldo|dep[oó]sito|quincena|aguinaldo)\b/u', $lower)) {
            $kind = 'ingreso';
        }
        if (preg_match('/\b(transferencia|transfer[ií]|mov[ií]|pas[eé]|apart[eé]|ahorr[oé]|guard[eé])\b/u', $lower)) {
            $kind = 'transferencia';
        }
        // "abono a fondo de emergencia", "aboné 500 al ahorro": pasar dinero a una cuenta de ahorro (2026-10-30: caía como gasto en Deudas).
        if (preg_match('/\babon[oéa]\w*\s+(?:a|al|a la|a mi)\s+(?:fondo|ahorro|apartado)/u', $lower)) {
            $kind = 'transferencia';
        }
        // Retiro del ahorro: "saqué 500 del ahorro", "retiré 1000 del fondo de ahorro".
        $withdraw = (bool) preg_match('/\b(saqu[eé]|sacar|saco|retir[eé]|retirar|retiro|tom[eé])\b/u', $lower) && (bool) preg_match('/\b(ahorro|fondo|apartado)/u', $lower);
        if ($withdraw) {
            $kind = 'transferencia';
        }
        if (! preg_match('/(\d[\d,]*(?:\.\d{1,2})?)\s*(k|mil)?/u', $lower, $m)) {
            return ['ok' => false, 'error' => 'No encontré el monto. Ejemplo: "café 45".'];
        }
        $amount = (float) str_replace(',', '', $m[1]);
        if (! empty($m[2])) {
            $amount *= 1000;
        }
        $accounts = Account::query()->where('archived', false)->get();
        $findAccount = function (string $fragment) use ($accounts): ?Account {
            $f = mb_strtolower(trim($fragment));
            if ($f === '') {
                return null;
            }
            foreach ($accounts as $a) {
                $n = mb_strtolower($a->name);
                if (str_contains($f, $n) || str_contains($n, $f) || str_contains($f, $a->type)) {
                    return $a;
                }
            }
            return null;
        };
        $account = null;
        $toAccount = null;
        $accountClause = '';
        $guessed = [];
        if ($kind === 'transferencia' && preg_match('/\bde\s+(.+?)\s+a\s+(.+)$/u', $lower, $t)) {
            $account = $findAccount($t[1]);
            $toAccount = $findAccount($t[2]);
            $accountClause = $t[0];
        } elseif ($kind === 'transferencia') {
            $savingsAccounts = $accounts->whereIn('type', ['ahorro', 'inversion'])->values();
            $spendingAccounts = $accounts->whereIn('type', ['efectivo', 'debito', 'credito'])->values();
            $savings = null;
            if (preg_match('/\b(?:del|de la|de mi|de)\s+((?:fondo de\s+)?(?:ahorro|apartado|fondo)(?:\s+de\s+ahorro)?)\b/u', $lower, $c)) {
                $savings = $savingsAccounts->first(fn ($a) => str_contains(mb_strtolower($c[1]), mb_strtolower($a->name)) || str_contains(mb_strtolower($a->name), trim(mb_strtolower($c[1]))));
                if ($withdraw) {
                    $accountClause = $c[0];
                }
            }
            // Por nombre: "fondo de emergencia" va a "Fondo de emergencias", no a la primera cuenta de ahorro.
            $savings ??= $savingsAccounts->first(function ($a) use ($lower) {
                foreach (preg_split('/\s+/u', mb_strtolower($a->name)) as $w) {
                    if (mb_strlen($w) >= 5 && $w !== 'fondo' && str_contains($lower, mb_substr($w, 0, max(5, mb_strlen($w) - 2)))) {
                        return true;
                    }
                }

                return false;
            });
            $savings ??= $savingsAccounts->first();
            if ($savingsAccounts->count() > 1) {
                $guessed[] = $withdraw ? 'cuenta de origen' : 'cuenta destino';
            }
            if ($withdraw) {
                $account = $savings;
                $toAccount = $spendingAccounts->firstWhere('type', 'debito') ?? $spendingAccounts->first();
            } else {
                $toAccount = $savings;
            }
        }
        if (! $account) {
            if (preg_match('/\b(?:con|desde|de la|del|de mi|en)\s+([a-záéíóúñ ]+)$/u', $lower, $c)) {
                $account = $findAccount($c[1]);
                if ($account) {
                    $accountClause = $c[0];
                }
            }
            if (! $account) {
                // El dinero se maneja como una sola bolsa: si solo hay una cuenta de gasto activa, todo va ahí sin preguntar.
                $spending = $accounts->whereIn('type', ['efectivo', 'debito', 'credito'])->values();
                $account = $spending->firstWhere('type', 'debito') ?? $spending->first() ?? $accounts->first();
                if ($spending->count() > 1) {
                    $guessed[] = 'cuenta';
                }
            }
        }
        if ($kind === 'transferencia' && $account && $toAccount && $account->id === $toAccount->id) {
            $account = $accounts->whereIn('type', ['efectivo', 'debito', 'credito'])->sortBy(fn ($a) => $a->type === 'debito' ? 0 : 1)->first();
            $accountClause = '';
        }
        $category = null;
        if ($kind !== 'transferencia') {
            foreach (Category::query()->where('kind', $kind)->where('archived', false)->get() as $cat) {
                $needles = array_merge([mb_strtolower($cat->name)], array_map('mb_strtolower', $cat->keywords ?? []));
                foreach ($needles as $needle) {
                    // Palabra completa (2026-11-03: «gas» de Casa atrapaba «gasto» y una salida caía en Casa).
                    if ($needle !== '' && preg_match('/\b'.preg_quote($needle, '/').'(?:s|es)?\b/u', $lower)) {
                        $category = $cat;
                        break 2;
                    }
                }
            }
            if (! $category) {
                $guessed[] = 'categoría';
            }
        }
        if ($accountClause !== '') {
            $lower = trim(str_replace($accountClause, ' ', $lower));
        }
        $description = trim(preg_replace('/\b(gasto|gast[eé]|pagu[eé]|ingreso|ingres[eé]|transferencia|transfer[ií]|saqu[eé]|retir[eé]|con|desde|de la|del|de mi|en)\b/u', ' ', preg_replace('/(\d[\d,]*(?:\.\d{1,2})?)\s*(k|mil)?/u', ' ', $lower)));
        $description = preg_replace('/\s+/', ' ', $description) ?: null;
        if ($kind === 'transferencia') {
            // Quita palabras de la acción y nombra claro el movimiento: "Retiro del ahorro: renta", "Ahorro apartado".
            $rest = trim(preg_replace('/\b(sacar|saco|retirar|retiro|tom[eé]|apart[eé]|ahorr[oé]|guard[eé]|mov[ií]|pas[eé]|abon[oéa]\w*|emergencias?|para|el|la|los|las|fondo|de|al|a)\b/u', ' ', (string) $description));
            $rest = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\s]/u', ' ', $rest)));
            if ($withdraw) {
                $description = 'retiro del ahorro'.($rest !== '' ? ": $rest" : '');
            } elseif ($toAccount && in_array($toAccount->type, ['ahorro', 'inversion'], true)) {
                $description = 'abono a '.mb_strtolower($toAccount->name).($rest !== '' ? ": $rest" : '');
            }
        }

        return ['ok' => true, 'kind' => $kind, 'amount' => round($amount, 2), 'account_id' => $account?->id, 'account' => $account?->name, 'to_account_id' => $toAccount?->id, 'to_account' => $toAccount?->name,
            'category_id' => $category?->id, 'category' => $category?->name, 'description' => $description ? mb_strtoupper(mb_substr($description, 0, 1)).mb_substr($description, 1) : null, 'occurred_on' => $occurredOn, 'guessed' => $guessed, 'original' => $original];
    }

    /**
     * Fecha dentro del texto: hoy, ayer, antier, "el lunes" (último lunes), "el 28", "28/09", "28-09-2026", "2026-09-28".
     * Devuelve [fecha Y-m-d o null, texto sin la fecha].
     */
    public function extractDate(string $lower): array
    {
        $today = now(config('finanzas.timezone'))->startOfDay();
        $date = null;
        $patterns = [
            '/\b(hoy)\b/u' => fn () => $today->copy(),
            '/\b(ayer)\b/u' => fn () => $today->copy()->subDay(),
            '/\b(antier|anteayer)\b/u' => fn () => $today->copy()->subDays(2),
            '/\bel\s+(lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo)\b/u' => function ($m) use ($today) {
                $days = ['domingo' => 0, 'lunes' => 1, 'martes' => 2, 'miercoles' => 3, 'miércoles' => 3, 'jueves' => 4, 'viernes' => 5, 'sabado' => 6, 'sábado' => 6];
                $target = $days[$m[1]];
                $d = $today->copy();
                while ($d->dayOfWeek !== $target || $d->isSameDay($today)) {
                    $d->subDay();
                }
                return $d;
            },
            '/\b(\d{4})-(\d{2})-(\d{2})\b/' => fn ($m) => $today->copy()->setDate((int) $m[1], (int) $m[2], (int) $m[3]),
            '/\b(\d{1,2})[\/-](\d{1,2})[\/-](\d{4})\b/' => fn ($m) => $today->copy()->setDate((int) $m[3], (int) $m[2], (int) $m[1]),
            '/\b(\d{1,2})[\/-](\d{1,2})\b/' => fn ($m) => $today->copy()->setDate($today->year, (int) $m[2], (int) $m[1]),
            '/\bel\s+(\d{1,2})\b/u' => function ($m) use ($today) {
                $d = $today->copy()->setDay(min((int) $m[1], $today->daysInMonth));
                return $d->gt($today) ? $d->subMonthNoOverflow() : $d;
            },
        ];
        foreach ($patterns as $pattern => $resolver) {
            if (preg_match($pattern, $lower, $m)) {
                try {
                    $resolved = $resolver($m);
                    if ($resolved->gt($today->copy()->addDay())) {
                        $resolved = $resolved->subYear();
                    }
                    $date = $resolved->toDateString();
                    $lower = trim(preg_replace($pattern, ' ', $lower, 1));
                } catch (\Throwable) {
                }
                break;
            }
        }

        return [$date, $lower];
    }
}
