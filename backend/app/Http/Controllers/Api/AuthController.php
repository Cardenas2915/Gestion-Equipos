<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     * Verifica email y contraseña. Si son correctos, devuelve un token JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // attempt() busca el usuario por email, compara la contraseña con el hash
        // y, si coincide, genera el token. Si no, devuelve false.
        $token = auth('api')->attempt($request->validated());

        if (! $token) {
            // Mensaje genérico a propósito: no revelamos si falló el email o la contraseña
            return response()->json([
                'message' => 'El correo o la contraseña son incorrectos.',
            ], 401);
        }

        return $this->respondWithToken($token);
    }

    /**
     * GET /api/auth/me
     * Devuelve los datos del usuario dueño del token.
     */
    public function me(): JsonResponse
    {
        return response()->json(auth('api')->user());
    }

    /**
     * POST /api/auth/logout
     * Invalida el token actual (lo agrega a una "lista negra")
     * para que no pueda volver a usarse.
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    /**
     * POST /api/auth/refresh
     * Cambia un token (incluso recién vencido) por uno nuevo,
     * para no obligar al usuario a iniciar sesión otra vez.
     */
    public function refresh(): JsonResponse
    {
        return $this->respondWithToken(auth('api')->refresh());
    }

    /**
     * Arma la respuesta estándar con el token, su duración y el usuario.
     * La usan login y refresh para responder siempre con el mismo formato.
     */
    private function respondWithToken(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60, // en segundos
            'user' => auth('api')->user(),
        ]);
    }
}