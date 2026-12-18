<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Analysis extends Model
{
    public const STATUSES = ['queued', 'running', 'done', 'failed'];

    protected $fillable = ['period', 'trigger', 'status', 'notify', 'model', 'input', 'result', 'error', 'started_at', 'finished_at', 'notified_at'];

    protected $casts = ['notify' => 'boolean', 'input' => 'array', 'result' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'notified_at' => 'datetime'];

    public function recommendations(): HasMany
    {
        return $this->hasMany(AnalysisRecommendation::class)->orderBy('position');
    }
}
