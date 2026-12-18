<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RecurringRule;
use App\Services\RecurringRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecurringRuleController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['rules' => RecurringRule::query()->with(['account:id,name', 'category:id,name,color'])->orderBy('active', 'desc')->orderBy('next_on')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['rule' => RecurringRule::create($this->validated($request))], 201);
    }

    public function update(Request $request, RecurringRule $rule): JsonResponse
    {
        $rule->update($this->validated($request));

        return response()->json(['rule' => $rule->fresh()]);
    }

    public function destroy(RecurringRule $rule): JsonResponse
    {
        $rule->delete();

        return response()->json(['deleted' => true]);
    }

    public function run(RecurringRunner $runner): JsonResponse
    {
        return response()->json($runner->run());
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:80', 'kind' => ['required', Rule::in(['ingreso', 'gasto', 'transferencia'])], 'amount' => 'required|numeric|gt:0', 'account_id' => 'required|integer|exists:accounts,id', 'to_account_id' => 'nullable|integer|exists:accounts,id|different:account_id', 'category_id' => 'nullable|integer|exists:categories,id',
            'frequency' => ['required', Rule::in(RecurringRule::FREQUENCIES)], 'day_of_month' => 'nullable|integer|min:1|max:31', 'month_of_year' => 'nullable|integer|min:1|max:12', 'weekday' => 'nullable|integer|min:0|max:6', 'next_on' => 'required|date', 'ends_on' => 'nullable|date|after:next_on', 'mode' => ['sometimes', Rule::in(['auto', 'recordatorio'])], 'active' => 'sometimes|boolean']);
    }
}
