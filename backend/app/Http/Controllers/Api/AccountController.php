<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\Ledger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index(Ledger $ledger): JsonResponse
    {
        return response()->json(['accounts' => Account::query()->orderBy('archived')->orderBy('position')->orderBy('id')->get()->map(fn ($a) => $a->toArray() + ['balance' => $ledger->balance($a)])]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['account' => Account::create($this->validated($request))], 201);
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        $account->update($this->validated($request));

        return response()->json(['account' => $account->fresh()]);
    }

    public function destroy(Account $account): JsonResponse
    {
        abort_if($account->transactions()->exists() || \App\Models\Transaction::where('to_account_id', $account->id)->exists(), 409, 'La cuenta tiene movimientos; archívala en lugar de borrarla.');
        $account->delete();

        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request): array
    {
        return $request->validate(['name' => 'required|string|max:80', 'type' => ['required', Rule::in(Account::TYPES)], 'currency' => 'sometimes|string|size:3', 'initial_balance' => 'sometimes|numeric', 'target_amount' => 'nullable|numeric|min:0', 'credit_limit' => 'nullable|numeric|min:0', 'color' => 'sometimes|string|max:9', 'include_in_total' => 'sometimes|boolean', 'archived' => 'sometimes|boolean', 'position' => 'sometimes|integer|min:0']);
    }
}
