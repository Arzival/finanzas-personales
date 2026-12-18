<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AnalysisController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DemoController;
use App\Http\Controllers\Api\RecurringRuleController;
use App\Http\Controllers\Api\SummaryController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Middleware\DemoMode;
use App\Http\Middleware\LocalTokenAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([LocalTokenAccess::class, DemoMode::class])->group(function (): void {
    Route::post('/demo/reset', [DemoController::class, 'reset']);
    Route::get('/summary', [SummaryController::class, 'index']);
    Route::post('/quick', [SummaryController::class, 'quick']);
    Route::post('/quick/undo', [SummaryController::class, 'undoLast']);
    Route::apiResource('accounts', AccountController::class)->except('show');
    Route::apiResource('categories', CategoryController::class)->except('show');
    Route::apiResource('transactions', TransactionController::class)->except('show');
    Route::apiResource('budgets', BudgetController::class)->except('show');
    Route::apiResource('recurring', RecurringRuleController::class)->except('show')->parameters(['recurring' => 'rule']);
    Route::post('/recurring/run', [RecurringRuleController::class, 'run']);
    Route::get('/analyses', [AnalysisController::class, 'index']);
    Route::post('/analyses', [AnalysisController::class, 'store']);
    Route::get('/analyses/{analysis}', [AnalysisController::class, 'show']);
    Route::delete('/analyses/{analysis}', [AnalysisController::class, 'destroy']);
    Route::put('/analysis-recommendations/{recommendation}', [AnalysisController::class, 'updateRecommendation']);
    Route::put('/goals', [AnalysisController::class, 'goals']);
});
