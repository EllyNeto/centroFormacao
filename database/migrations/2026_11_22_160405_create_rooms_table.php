<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de turmas (`rooms`).
 *
 * Liga cada turma a um curso, um formador e opcionalmente a uma sala física,
 * controlando capacidade máxima, estado, turno, horários e dias da semana.
 */
return new class extends Migration
{
    /**
     * Cria a tabela `rooms` com as chaves estrangeiras e estrutura de horários.
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');

            // Relações com curso, formador (restritas ao eliminar) e sala física (nula ao eliminar)
            $table->foreignId('course_id')->constrained('courses')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->cascadeOnUpdate()->nullOnDelete();

            // Vagas, estado da turma e turno (Manhã, Tarde, Noite)
            $table->unsignedInteger('max_capacity');
            $table->string('status', 30)->default('Aberta');
            $table->string('shift', 30);

            // Janela horária, período lectivo e lista JSON de dias da semana
            $table->time('start_time');
            $table->time('end_time');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('days_of_week');

            // Marcas temporais e eliminação lógica
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Remove a tabela `rooms` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
