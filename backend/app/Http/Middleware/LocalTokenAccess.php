<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Un solo usuario: acceso con el token del .env, por cabecera X-Finanzas-Token o Authorization: Bearer. */
class LocalTokenAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('finanzas.token');
        $given = (string) ($request->header('X-Finanzas-Token') ?: $request->bearerToken());
        abort_unless(strlen($expected) >= 32 && hash_equals($expected, $given), 403, 'Acceso no autorizado.');

        return $next($request);
    }
}
