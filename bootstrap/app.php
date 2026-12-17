<?php

use App\Http\Middleware\EnsureUserRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Confia nos cabeçalhos X-Forwarded-* de proxies/túneis (ex: Cloudflare Tunnel) para gerar URLs HTTPS correctas.
        $middleware->trustProxies(at: '*');

        // Alias de middleware para controlo de permissões por nível de utilizador (admin, editor, viewer).
        $middleware->alias([
            'role' => EnsureUserRole::class,
        ]);

        // Redirecciona utilizadores já autenticados directamente para o painel administrativo ao aceder a rotas guest.
        $middleware->redirectUsersTo(fn (): string => route('dashboard.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
