<?php

namespace App\Services;

use App\Models\RecurringRule;
use App\Models\Transaction;
use Illuminate\Support\Carbon;

/** Genera los movimientos recurrentes vencidos (modo auto) y avanza la siguiente fecha. */
class RecurringRunner
{
    public function run(?Carbon $today = null): array
    {
        $today = $today ?? now(config('finanzas.timezone'))->startOfDay();
        $created = [];
        $reminders = [];
        foreach (RecurringRule::query()->where('active', true)->where('next_on', '<=', $today->toDateString())->get() as $rule) {
            $guard = 0;
            while ($rule->next_on->lte($today) && $guard++ < 36) {
                if ($rule->ends_on && $rule->next_on->gt($rule->ends_on)) {
                    $rule->active = false;
                    break;
                }
                if ($rule->mode === 'auto') {
                    $created[] = Transaction::create(['kind' => $rule->kind, 'amount' => $rule->amount, 'account_id' => $rule->account_id, 'to_account_id' => $rule->to_account_id, 'category_id' => $rule->category_id,
                        'occurred_on' => $rule->next_on->toDateString(), 'description' => $rule->name, 'source' => 'recurrente', 'recurring_rule_id' => $rule->id]);
                } else {
                    $reminders[] = ['rule' => $rule->name, 'amount' => (float) $rule->amount, 'on' => $rule->next_on->toDateString()];
                }
                $rule->next_on = $rule->nextAfter($rule->next_on);
            }
            $rule->last_run_at = now();
            $rule->save();
        }

        return ['created' => count($created), 'reminders' => $reminders];
    }
}
