<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de formadores (`teachers`).
 */
return new class extends Migration
{
    /**
     * Cria a tabela `teachers` com dados pessoais, identificação única e especialidade.
     */
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();

            // Dados pessoais e documentos únicos do formador
            $table->string('name');
            $table->string('document_type', 30)->default('bi');
            $table->string('number_of_identify', 50)->unique();
            $table->string('email')->unique();
            $table->string('gender', 20);

            // Áreas de especialidade, contacto telefónico e fotografia de perfil
            $table->string('specialization');
            $table->string('specialization_2')->nullable();
            $table->string('specialization_3')->nullable();
            $table->string('phone', 30);
            $table->string('image')->nullable();

            // Registos temporais e eliminação lógica
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Remove a tabela `teachers` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
