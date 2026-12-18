<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\Ledger;
use App\Services\QuickCapture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SummaryController extends Controller
{
    public function index(Request $request, Ledger $ledger): JsonResponse
    {
        $data = $request->validate(['month' => 'nullable|date_format:Y-m']);

        return response()->json($ledger->summary($data['month'] ?? null));
    }

    /** Borra el último movimiento registrado desde una fuente (para "$ deshacer" en Telegram). */
    public function undoLast(Request $request, QuickCapture $capture): JsonResponse
    {
        $data = $request->validate(['source' => 'sometimes|string|max:20']);
        $copy = $capture->undo($data['source'] ?? 'telegram');
        abort_unless($copy, 404, 'No hay movimientos de esa fuente para deshacer.');

        return response()->json(['undone' => $copy]);
    }

    /** Captura rápida por texto. Con confirm=false solo interpreta; con confirm=true registra. */
    public function quick(Request $request, QuickCapture $capture): JsonResponse
    {
        $data = $request->validate(['text' => 'required|string|max:200', 'confirm' => 'sometimes|boolean', 'source' => 'sometimes|string|max:20', 'occurred_on' => 'nullable|date']);
        ['parsed' => $parsed, 'transaction' => $tx] = $capture->record($data['text'], $data['source'] ?? 'manual', ! empty($data['confirm']), $data['occurred_on'] ?? null);
        if (! $parsed['ok']) {
            return response()->json($parsed, 422);
        }

        return $tx ? response()->json(['transaction' => $tx, 'parsed' => $parsed], 201) : response()->json($parsed);
    }
}
