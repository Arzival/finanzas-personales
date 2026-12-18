<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    public const KINDS = ['ingreso', 'gasto', 'transferencia'];

    protected $fillable = ['kind', 'amount', 'account_id', 'to_account_id', 'category_id', 'occurred_on', 'description', 'notes', 'tags', 'source', 'recurring_rule_id'];

    protected $casts = ['amount' => 'decimal:2', 'occurred_on' => 'date:Y-m-d', 'tags' => 'array'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
