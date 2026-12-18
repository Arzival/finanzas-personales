<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const TYPES = ['efectivo', 'debito', 'credito', 'ahorro', 'inversion'];

    protected $fillable = ['name', 'type', 'currency', 'initial_balance', 'target_amount', 'credit_limit', 'color', 'include_in_total', 'archived', 'position'];

    protected $casts = ['initial_balance' => 'decimal:2', 'target_amount' => 'decimal:2', 'credit_limit' => 'decimal:2', 'include_in_total' => 'boolean', 'archived' => 'boolean'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
