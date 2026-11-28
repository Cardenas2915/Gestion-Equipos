<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Deja pasar la petición solo si el usuario tiene alguno de los roles indicados.
     *
     * Uso en rutas:
     *   ->middleware('role:admin')          solo administradores
     *   ->middleware('role:admin,member')   cualquiera de los dos
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Seguridad extra: si no hay usuario autenticado, no seguimos
        if (! $user) {
            return response()->json([
                'message' => 'Debes iniciar sesión para acceder a este recurso.',
            ], 401);
        }

        // El rol viene de la base de datos (cast a Enum), no del token
        if (! in_array($user->role->value, $roles, true)) {
            return response()->json([
                'message' => 'No tienes permisos para realizar esta acción.',
            ], 403);
        }

        // Todo bien: la petición continúa hacia el controlador
        return $next($request);
    }
}