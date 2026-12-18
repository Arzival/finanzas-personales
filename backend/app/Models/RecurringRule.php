<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RecurringRule extends Model
{
    public const FREQUENCIES = ['semanal', 'quincenal', 'mensual', 'anual'];

    protected $fillable = ['name', 'kind', 'amount', 'account_id', 'to_account_id', 'category_id', 'frequency', 'day_of_month', 'month_of_year', 'weekday', 'next_on', 'ends_on', 'mode', 'active', 'last_run_at'];

    protected $casts = ['amount' => 'decimal:2', 'next_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'active' => 'boolean', 'last_run_at' => 'datetime'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Siguiente fecha después de $from según la frecuencia. */
    public function nextAfter(Carbon $from): Carbon
    {
        return match ($this->frequency) {
            'semanal' => $from->copy()->addWeek(),
            'quincenal' => $from->copy()->addDays(15),
            'anual' => $from->copy()->addYearNoOverflow(),
            default => $this->day_of_month ? $from->copy()->addMonthNoOverflow()->setDay(min((int) $this->day_of_month, $from->copy()->addMonthNoOverflow()->daysInMonth)) : $from->copy()->addMonthNoOverflow(),
        };
    }
}
