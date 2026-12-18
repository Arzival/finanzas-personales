<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DemoData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DemoController extends Controller
{
    /** Regenera los datos de ejemplo con fechas hasta hoy. Solo actúa sobre la base de ejemplo. */
    public function reset(Request $request, DemoData $demo): JsonResponse
    {
        abort_unless($request->header('X-Finanzas-Demo') === '1', 409, 'Activa los datos de ejemplo para regenerarlos.');

        return response()->json(['demo' => $demo->generate()]);
    }
}
