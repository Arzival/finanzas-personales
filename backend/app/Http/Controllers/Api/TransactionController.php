<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $f = $request->validate(['month' => 'nullable|date_format:Y-m', 'from' => 'nullable|date', 'to' => 'nullable|date', 'account_id' => 'nullable|integer', 'category_id' => 'nullable|integer', 'kind' => ['nullable', Rule::in(Transaction::KINDS)], 'q' => 'nullable|string|max:80', 'per_page' => 'nullable|integer|min:1|max:500']);
        $q = Transaction::query()->with(['account:id,name,color,type', 'toAccount:id,name', 'category:id,name,color,icon']);
        if (! empty($f['month'])) {
            $q->whereBetween('occurred_on', [$f['month'].'-01', date('Y-m-t', strtotime($f['month'].'-01'))]);
        }
        if (! empty($f['from'])) {
            $q->where('occurred_on', '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $q->where('occurred_on', '<=', $f['to']);
        }
        if (! empty($f['account_id'])) {
            $q->where(fn ($w) => $w->where('account_id', $f['account_id'])->orWhere('to_account_id', $f['account_id']));
        }
        if (! empty($f['category_id'])) {
            $q->where('category_id', $f['category_id']);
        }
        if (! empty($f['kind'])) {
            $q->where('kind', $f['kind']);
        }
        if (! empty($f['q'])) {
            $q->where(fn ($w) => $w->where('description', 'like', '%'.$f['q'].'%')->orWhere('notes', 'like', '%'.$f['q'].'%'));
        }

        return response()->json($q->orderByDesc('occurred_on')->orderByDesc('id')->paginate($f['per_page'] ?? 100));
    }

    public function store(Request $request): JsonResponse
    {
        $tx = Transaction::create($this->validated($request) + ['source' => $request->input('source', 'manual')]);

        return response()->json(['transaction' => $tx->load(['account:id,name,color', 'toAccount:id,name', 'category:id,name,color,icon'])], 201);
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $transaction->update($this->validated($request));

        return response()->json(['transaction' => $transaction->fresh(['account:id,name,color', 'toAccount:id,name', 'category:id,name,color,icon'])]);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        $transaction->delete();

        return response()->json(['deleted' => true]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate(['kind' => ['required', Rule::in(Transaction::KINDS)], 'amount' => 'required|numeric|gt:0', 'account_id' => 'required|integer|exists:accounts,id', 'to_account_id' => 'nullable|integer|exists:accounts,id|different:account_id', 'category_id' => 'nullable|integer|exists:categories,id', 'occurred_on' => 'required|date', 'description' => 'nullable|string|max:160', 'notes' => 'nullable|string|max:2000', 'tags' => 'nullable|array|max:10', 'tags.*' => 'string|max:30', 'source' => ['sometimes', Rule::in(['manual', 'telegram', 'recurrente', 'importado'])]]);
        if ($data['kind'] === 'transferencia') {
            abort_unless(! empty($data['to_account_id']), 422, 'Una transferencia necesita cuenta destino.');
            $data['category_id'] = null;
        } else {
            $data['to_account_id'] = null;
        }

        return $data;
    }
}
