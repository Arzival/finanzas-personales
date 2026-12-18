<?php

namespace App\Http\Middleware;

use App\Services\DemoData;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Con la cabecera X-Finanzas-Demo: 1 toda la petición usa la base de ejemplo (conexión "demo").
 * La base real no se lee ni se escribe. Si la base de ejemplo no existe, se genera.
 */
class DemoMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header('X-Finanzas-Demo') !== '1') {
            return $next($request);
        }
        $demo = app(DemoData::class);
        if (! $demo->exists()) {
            $demo->generate();
        }
        $previous = DB::getDefaultConnection();
        DB::setDefaultConnection('demo');
        try {
            $response = $next($request);
        } finally {
            DB::setDefaultConnection($previous);
        }
        $response->headers->set('X-Finanzas-Demo', '1');

        return $response;
    }
}
