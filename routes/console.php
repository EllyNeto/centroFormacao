<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Rotas de Consola (Comandos Artisan)
|--------------------------------------------------------------------------
|
| Define comandos personalizados executáveis via linha de comandos (CLI)
| usando `php artisan`.
|
*/

// Comando de exemplo que exibe uma citação inspiradora no terminal.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
