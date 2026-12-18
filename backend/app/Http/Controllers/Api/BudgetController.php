<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Services\Ledger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    public function index(Request $request, Ledger $ledger): JsonResponse
    {
        [$from, $to] = $ledger->monthRange($request->query('month'));

        return response()->json(['budgets' => $ledger->budgets($from, $to), 'from' => $from, 'to' => $to]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['category_id' => 'required|integer|exists:categories,id', 'amount' => 'required|numeric|min:0', 'period' => ['sometimes', Rule::in(['mensual', 'semanal'])], 'active' => 'sometimes|boolean']);
        $budget = Budget::updateOrCreate(['category_id' => $data['category_id'], 'period' => $data['period'] ?? 'mensual'], $data);

        return response()->json(['budget' => $budget], 201);
    }

    public function update(Request $request, Budget $budget): JsonResponse
    {
        $budget->update($request->validate(['amount' => 'sometimes|numeric|min:0', 'active' => 'sometimes|boolean']));

        return response()->json(['budget' => $budget->fresh()]);
    }

    public function destroy(Budget $budget): JsonResponse
    {
        $budget->delete();

        return response()->json(['deleted' => true]);
    }
}
