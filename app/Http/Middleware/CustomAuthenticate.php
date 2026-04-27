<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;

class CustomAuthenticate
{
    public function handle(Request $request, Closure $next): Response
{
    try {
        $token = $request->bearerToken();

        if (!$token) {
            return $this->errorResponse('Token no proporcionado', 401);
        }

        $user = JWTAuth::parseToken()->authenticate();

        if (!$user) {
            return $this->errorResponse('Usuario no encontrado', 401);
        }

        // Bloquear usuarios inactivos — solo super_admin puede reactivarlos
        if ($user->status === 'inactive') {
            return $this->errorResponse(
                'Tu cuenta está inactiva, comunícate con el super admin',
                403
            );
        }

        Auth::setUser($user);
        $request->attributes->add(['auth_user' => $user]);

    } catch (TokenExpiredException $e) {
        return $this->errorResponse('El token ha expirado', 401);
    } catch (TokenInvalidException $e) {
        return $this->errorResponse('Token inválido', 401);
    } catch (JWTException $e) {
        return $this->errorResponse('Error al procesar token', 401);
    }

    return $next($request);
}

    private function errorResponse(string $message, int $status): Response
    {
        return response()->json([
            'error'   => true,
            'message' => $message,
            'status'  => $status,
        ], $status);
    }
}