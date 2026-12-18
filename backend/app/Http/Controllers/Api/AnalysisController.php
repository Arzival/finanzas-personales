<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\AnalysisRecommendation;
use App\Services\FinanceAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalysisController extends Controller
{
    public function index(FinanceAnalyzer $analyzer): JsonResponse
    {
        $analyzer->expireStale();
        $list = Analysis::query()->withCount(['recommendations', 'recommendations as pending_count' => fn ($q) => $q->where('status', 'pendiente')])
            ->orderByDesc('id')->limit(60)->get()
            ->map(fn (Analysis $a) => [
                'id' => $a->id, 'period' => $a->period, 'trigger' => $a->trigger, 'status' => $a->status, 'notify' => $a->notify, 'error' => $a->error,
                'estado' => $a->result['estado'] ?? null, 'calificacion' => $a->result['calificacion'] ?? null, 'resumen' => $a->result['resumen'] ?? null,
                'recommendations_count' => $a->recommendations_count, 'pending_count' => $a->pending_count,
                'created_at' => $a->created_at, 'started_at' => $a->started_at, 'finished_at' => $a->finished_at, 'notified_at' => $a->notified_at,
            ]);

        return response()->json(['analyses' => $list, 'goals' => $analyzer->goals(), 'default_period' => FinanceAnalyzer::previousMonth()]);
    }

    public function show(Analysis $analysis): JsonResponse
    {
        $analysis->load('recommendations');
        $previous = collect($analysis->result['seguimiento'] ?? [])->pluck('recomendacion_id')->filter()->all();

        return response()->json([
            'analysis' => $analysis->makeHidden('input'),
            'previous_recommendations' => AnalysisRecommendation::query()->whereIn('id', $previous)->with('analysis:id,period')->get(),
        ]);
    }

    public function store(Request $request, FinanceAnalyzer $analyzer): JsonResponse
    {
        abort_if($request->header('X-Finanzas-Demo') === '1', 409, 'Con datos de ejemplo no se lanzan análisis reales; los que ves son de muestra.');
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m'], 'notify' => 'sometimes|boolean']);
        $analyzer->expireStale();
        abort_if(Analysis::whereIn('status', ['queued', 'running'])->exists(), 409, 'Ya hay un análisis en curso; espera a que termine.');
        $analysis = Analysis::create(['period' => $data['month'] ?? FinanceAnalyzer::previousMonth(), 'trigger' => 'manual', 'notify' => (bool) ($data['notify'] ?? false)]);
        if (config('finanzas.analysis.background')) {
            $log = storage_path("logs/analysis-{$analysis->id}.log");
            exec(sprintf('cd %s && setsid %s artisan fin:analyze --id=%d > %s 2>&1 < /dev/null &', escapeshellarg(base_path()), escapeshellarg(PHP_BINARY), $analysis->id, escapeshellarg($log)));
        } else {
            $analysis = $analyzer->run($analysis);
            if ($analysis->notify) {
                $analyzer->notify($analysis);
            }
        }

        return response()->json(['analysis' => $analysis->fresh()->makeHidden('input')], 202);
    }

    public function destroy(Analysis $analysis): JsonResponse
    {
        abort_if($analysis->status === 'running', 409, 'No se puede borrar un análisis en curso.');
        $analysis->delete();

        return response()->json(['deleted' => true]);
    }

    public function updateRecommendation(Request $request, AnalysisRecommendation $recommendation): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(AnalysisRecommendation::STATUSES)], 'status_note' => 'nullable|string|max:250']);
        $recommendation->update($data);

        return response()->json(['recommendation' => $recommendation]);
    }

    public function goals(Request $request, FinanceAnalyzer $analyzer): JsonResponse
    {
        $data = $request->validate(['goals' => 'nullable|string|max:2000']);
        $analyzer->setGoals($data['goals'] ?? null);

        return response()->json(['goals' => $analyzer->goals()]);
    }
}
