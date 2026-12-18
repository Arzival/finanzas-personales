<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\RecurringRule;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Saldos, presupuestos y resumen. Todo se calcula a partir de las transacciones; no hay saldos cacheados. */
class Ledger
{
    public function balance(Account $account, ?Carbon $until = null): float
    {
        $q = Transaction::query()->where(fn ($w) => $w->where('account_id', $account->id)->orWhere('to_account_id', $account->id));
        if ($until) {
            $q->where('occurred_on', '<=', $until->toDateString());
        }
        $in = (clone $q)->where(fn ($w) => $w->where(fn ($x) => $x->where('kind', 'ingreso')->where('account_id', $account->id))->orWhere(fn ($x) => $x->where('kind', 'transferencia')->where('to_account_id', $account->id)))->sum('amount');
        $out = (clone $q)->where(fn ($w) => $w->where(fn ($x) => $x->where('kind', 'gasto')->where('account_id', $account->id))->orWhere(fn ($x) => $x->where('kind', 'transferencia')->where('account_id', $account->id)))->sum('amount');

        return round((float) $account->initial_balance + (float) $in - (float) $out, 2);
    }

    public function monthRange(?string $month = null): array
    {
        $start = $month ? Carbon::createFromFormat('Y-m', $month, config('finanzas.timezone'))->startOfMonth() : now(config('finanzas.timezone'))->startOfMonth();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }

    public function totals(string $from, string $to): array
    {
        $rows = Transaction::query()->whereBetween('occurred_on', [$from, $to])->whereIn('kind', ['ingreso', 'gasto'])->selectRaw('kind, sum(amount) as total')->groupBy('kind')->pluck('total', 'kind');

        return ['ingresos' => round((float) ($rows['ingreso'] ?? 0), 2), 'gastos' => round((float) ($rows['gasto'] ?? 0), 2), 'balance' => round((float) ($rows['ingreso'] ?? 0) - (float) ($rows['gasto'] ?? 0), 2)];
    }

    public function byCategory(string $from, string $to, string $kind = 'gasto'): array
    {
        return Transaction::query()->whereBetween('transactions.occurred_on', [$from, $to])->where('transactions.kind', $kind)
            ->leftJoin('categories', 'categories.id', '=', 'transactions.category_id')
            ->selectRaw('transactions.category_id, coalesce(categories.name, "Sin categoría") as name, coalesce(categories.color, "#777") as color, sum(transactions.amount) as total, count(*) as movimientos')
            ->groupBy('transactions.category_id', 'categories.name', 'categories.color')->orderByDesc('total')->get()
            ->map(fn ($r) => ['category_id' => $r->category_id, 'name' => $r->name, 'color' => $r->color, 'total' => round((float) $r->total, 2), 'count' => (int) $r->movimientos])->all();
    }

    public function budgets(string $from, string $to): array
    {
        $spent = Transaction::query()->whereBetween('occurred_on', [$from, $to])->where('kind', 'gasto')->whereNotNull('category_id')->selectRaw('category_id, sum(amount) as total')->groupBy('category_id')->pluck('total', 'category_id');
        $daysInPeriod = max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
        $elapsed = min($daysInPeriod, max(1, Carbon::parse($from)->diffInDays(now(config('finanzas.timezone'))) + 1));

        return Budget::query()->where('active', true)->with('category')->get()->map(function (Budget $b) use ($spent, $daysInPeriod, $elapsed) {
            $used = round((float) ($spent[$b->category_id] ?? 0), 2);
            $amount = (float) $b->amount;
            $pct = $amount > 0 ? round(100 * $used / $amount, 1) : null;
            $expectedPct = round(100 * $elapsed / $daysInPeriod, 1);

            return ['id' => $b->id, 'category_id' => $b->category_id, 'category' => $b->category?->name, 'color' => $b->category?->color, 'period' => $b->period, 'amount' => $amount, 'spent' => $used, 'remaining' => round($amount - $used, 2), 'pct' => $pct,
                'state' => $pct === null ? 'sin-limite' : ($pct >= 100 ? 'excedido' : ($pct > $expectedPct + 10 ? 'adelantado' : 'bien'))];
        })->all();
    }

    /**
     * Bolsas: topes mensuales que agrupan varias categorías, pero conservando el detalle (config/finanzas.php).
     * "Casa" atrapa todas las categorías de gasto que no reclamen las otras bolsas, así una categoría nueva cae sola ahí.
     */
    public function buckets(string $from, string $to): array
    {
        $defs = (array) config('finanzas.buckets', []);
        if (! $defs) {
            return [];
        }
        $spent = Transaction::query()->whereBetween('occurred_on', [$from, $to])->where('kind', 'gasto')->whereNotNull('category_id')
            ->selectRaw('category_id, sum(amount) as total, count(*) as n')->groupBy('category_id')->get()->keyBy('category_id');
        $cats = Category::query()->where('kind', 'gasto')->get(['id', 'name', 'color'])->keyBy('id');
        $claimed = collect($defs)->flatMap(fn ($d) => $d['categories'] ?? [])->all();
        $daysInPeriod = max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
        $elapsed = min($daysInPeriod, max(1, Carbon::parse($from)->diffInDays(now(config('finanzas.timezone'))) + 1));
        $expectedPct = round(100 * $elapsed / $daysInPeriod, 1);

        return array_map(function (array $d) use ($spent, $cats, $claimed, $expectedPct) {
            $ids = ! empty($d['catch_all'])
                ? $cats->keys()->reject(fn ($id) => in_array($id, $claimed, true))->all()
                : ($d['categories'] ?? []);
            $detalle = [];
            $used = 0.0;
            foreach ($ids as $id) {
                $t = round((float) ($spent[$id]->total ?? 0), 2);
                $used += $t;
                if ($t > 0) {
                    $detalle[] = ['category_id' => $id, 'name' => $cats[$id]->name ?? 'Sin categoría', 'color' => $cats[$id]->color ?? '#777', 'total' => $t, 'count' => (int) ($spent[$id]->n ?? 0)];
                }
            }
            usort($detalle, fn ($a, $b) => $b['total'] <=> $a['total']);
            $used = round($used, 2);
            $amount = (float) $d['amount'];
            $pct = $amount > 0 ? round(100 * $used / $amount, 1) : null;

            return ['key' => $d['key'], 'name' => $d['name'], 'nota' => $d['nota'] ?? null, 'amount' => $amount, 'spent' => $used, 'remaining' => round($amount - $used, 2),
                'pct' => $pct, 'state' => $pct === null ? 'sin-limite' : ($pct >= 100 ? 'excedido' : ($pct > $expectedPct + 10 ? 'adelantado' : 'bien')), 'detalle' => $detalle];
        }, $defs);
    }

    /** Ingresos y gastos por mes para los últimos N meses (incluye el mes actual). */
    public function cashflow(int $months = 7): array
    {
        $start = now(config('finanzas.timezone'))->startOfMonth()->subMonths($months - 1);
        $rows = Transaction::query()->where('occurred_on', '>=', $start->toDateString())->whereIn('kind', ['ingreso', 'gasto'])
            ->selectRaw("substr(occurred_on, 1, 7) as ym, kind, sum(amount) as total")->groupBy('ym', 'kind')->get();
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $ym = $start->copy()->addMonths($i)->format('Y-m');
            $in = (float) $rows->first(fn ($r) => $r->ym === $ym && $r->kind === 'ingreso')?->total;
            $outM = (float) $rows->first(fn ($r) => $r->ym === $ym && $r->kind === 'gasto')?->total;
            $out[] = ['month' => $ym, 'ingresos' => round($in, 2), 'gastos' => round($outM, 2), 'balance' => round($in - $outM, 2)];
        }

        return $out;
    }

    public function summary(?string $month = null): array
    {
        [$from, $to] = $this->monthRange($month);
        $accounts = Account::query()->where('archived', false)->orderBy('position')->orderBy('id')->get()->map(fn (Account $a) => [
            'id' => $a->id, 'name' => $a->name, 'type' => $a->type, 'color' => $a->color, 'balance' => $this->balance($a), 'target_amount' => $a->target_amount !== null ? (float) $a->target_amount : null, 'credit_limit' => $a->credit_limit !== null ? (float) $a->credit_limit : null, 'include_in_total' => $a->include_in_total,
        ]);
        $available = round($accounts->filter(fn ($a) => $a['include_in_total'] && in_array($a['type'], ['efectivo', 'debito'], true))->sum('balance'), 2);
        $savings = round($accounts->filter(fn ($a) => in_array($a['type'], ['ahorro', 'inversion'], true))->sum('balance'), 2);
        $debt = round($accounts->filter(fn ($a) => $a['type'] === 'credito')->sum(fn ($a) => min(0, $a['balance'])) * -1, 2) + 0.0;
        $savingIds = $accounts->filter(fn ($a) => in_array($a['type'], ['ahorro', 'inversion'], true))->pluck('id')->all();
        $creditIds = $accounts->filter(fn ($a) => $a['type'] === 'credito')->pluck('id')->all();
        $inMonth = Transaction::query()->whereBetween('occurred_on', [$from, $to]);
        $savingsMonth = round((float) (clone $inMonth)->where(fn ($w) => $w->whereIn('to_account_id', $savingIds)->orWhere(fn ($x) => $x->where('kind', 'ingreso')->whereIn('account_id', $savingIds)))->sum('amount')
            - (float) (clone $inMonth)->whereIn('account_id', $savingIds)->whereIn('kind', ['gasto', 'transferencia'])->sum('amount'), 2);
        $debtMonth = round((float) (clone $inMonth)->whereIn('account_id', $creditIds)->where('kind', 'gasto')->sum('amount')
            - (float) (clone $inMonth)->where(fn ($w) => $w->whereIn('to_account_id', $creditIds)->orWhere(fn ($x) => $x->where('kind', 'ingreso')->whereIn('account_id', $creditIds)))->sum('amount'), 2);
        $upcoming = RecurringRule::query()->where('active', true)->where('next_on', '<=', now(config('finanzas.timezone'))->addDays(14)->toDateString())->orderBy('next_on')->limit(10)->get(['id', 'name', 'kind', 'amount', 'next_on', 'mode']);
        $recent = Transaction::query()->with(['account:id,name,color', 'toAccount:id,name', 'category:id,name,color,icon'])->orderByDesc('occurred_on')->orderByDesc('id')->limit(10)->get();
        $daily = Transaction::query()->whereBetween('occurred_on', [$from, $to])->where('kind', 'gasto')->selectRaw('occurred_on as day, sum(amount) as total')->groupBy('day')->orderBy('day')->get()->map(fn ($r) => ['day' => $r->day instanceof \DateTimeInterface ? $r->day->format('Y-m-d') : (string) $r->day, 'total' => round((float) $r->total, 2)])->all();

        return [
            'month' => substr($from, 0, 7), 'from' => $from, 'to' => $to, 'currency' => config('finanzas.currency'),
            'available' => $available, 'savings' => $savings, 'debt' => $debt, 'net_worth' => round($accounts->where('include_in_total', true)->sum('balance'), 2),
            'month_totals' => $this->totals($from, $to), 'savings_month' => $savingsMonth, 'debt_month' => $debtMonth, 'cashflow' => $this->cashflow(7), 'by_category' => $this->byCategory($from, $to), 'budgets' => $this->budgets($from, $to), 'buckets' => $this->buckets($from, $to), 'daily_expenses' => $daily,
            'accounts' => $accounts->values()->all(), 'upcoming' => $upcoming, 'recent' => $recent,
        ];
    }
}
