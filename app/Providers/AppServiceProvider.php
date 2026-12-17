<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Provedor principal de serviços da aplicação (`AppServiceProvider`).
 *
 * Configura a prevenção de lazy loading fora de produção, a paginação Bootstrap 5
 * e os limitadores de taxa (`RateLimiter`) para autenticação e recuperação de senha.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Regista serviços adicionais no contentor da aplicação.
     */
    public function register(): void
    {
        // Sem registos adicionais necessários neste momento.
    }

    /**
     * Inicializa definições globais da aplicação após o arranque dos serviços.
     */
    public function boot(): void
    {
        // Bloqueia lazy loading em desenvolvimento/testes para detectar consultas N+1 cedo.
        Model::preventLazyLoading(! $this->app->isProduction());
        Paginator::useBootstrapFive();

        // Limite de tentativas de início de sessão por combinação de email + IP (protecção contra força bruta).
        RateLimiter::for('login', function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip();

            return Limit::perMinute(5)->by($throttleKey)->response(function () {
                return back()
                    ->withErrors(['email' => 'Demasiadas tentativas de início de sessão. Aguarde um minuto e tente novamente.'])
                    ->onlyInput('email');
            });
        });

        // Limite de pedidos de recuperação de palavra-passe por combinação de email + IP.
        RateLimiter::for('password-reset', function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input('email'))).'|'.$request->ip();

            return Limit::perMinutes(10, 5)->by($throttleKey)->response(function () {
                return back()
                    ->withErrors(['email' => 'Demasiados pedidos de recuperação. Aguarde alguns minutos antes de tentar novamente.'])
                    ->onlyInput('email');
            });
        });

        // Limite de submissões públicas no site (pré-inscrição e contactos) para prevenção de spam.
        RateLimiter::for('site-forms', function (Request $request): Limit {
            return Limit::perMinutes(10, 10)->by($request->ip())->response(function () {
                return back()
                    ->withInput()
                    ->with('error', 'Demasiadas submissões em poucos minutos. Aguarde alguns instantes antes de tentar novamente.');
            });
        });
    }
}
