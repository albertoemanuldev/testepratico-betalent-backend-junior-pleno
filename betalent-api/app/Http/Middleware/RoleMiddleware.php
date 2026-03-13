<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Não autenticado'], 401);
        }

        $user = Auth::user();

        // O ADMIN tem passe livre para tudo
        if ($user->role === 'ADMIN') {
            return $next($request);
        }

        if (!in_array($user->role, $roles)) {
            return response()->json([
                'message' => 'Você não tem permissão para acessar esta rota',
            ], 403);
        }

        return $next($request);
    }
}
