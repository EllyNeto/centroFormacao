<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração das tabelas de cache em base de dados (`cache` e `cache_locks`).
 */
return new class extends Migration
{
    /**
     * Cria as tabelas para armazenamento de entradas de cache e bloqueios atómicos.
     */
    public function up(): void
    {
        // Registos de chave/valor da cache e respectivo prazo de expiração
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        // Bloqueios atómicos usados para evitar condições de corrida em operações concorrentes
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    /**
     * Remove as tabelas de cache ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
