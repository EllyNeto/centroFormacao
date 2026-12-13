<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de salas físicas (`classrooms`).
 */
return new class extends Migration
{
    /**
     * Cria a tabela `classrooms` com numeração única, lotação máxima e descrição.
     */
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();

            // Identificação numérica única da sala, capacidade máxima e observações
            $table->integer('number_of_classroom')->unique();
            $table->integer('capacity');
            $table->text('description')->nullable();

            // Registos temporais e eliminação lógica
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Remove a tabela `classrooms` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
