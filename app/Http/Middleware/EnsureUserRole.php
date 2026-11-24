<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de Controlo de Nível de Acesso (`EnsureUserRole`).
 *
 * Verifica se o utilizador autenticado possui um dos perfis permitidos na rota
 * (ex.: `role:admin` ou `role:admin,editor`), bloqueando com HTTP 403 caso contrário.
 */
class EnsureUserRole
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Não tem permissão para executar esta operação.');
        }

        return $next($request);
    }
}
