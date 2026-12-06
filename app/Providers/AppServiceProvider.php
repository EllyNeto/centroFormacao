<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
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
    }
}
