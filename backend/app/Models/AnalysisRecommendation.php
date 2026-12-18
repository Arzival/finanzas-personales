<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisRecommendation extends Model
{
    public const STATUSES = ['pendiente', 'hecha', 'ignorada'];

    protected $fillable = ['analysis_id', 'position', 'title', 'detail', 'amount', 'deadline', 'priority', 'status', 'status_note'];

    protected $casts = ['amount' => 'decimal:2'];

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }
}
