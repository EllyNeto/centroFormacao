<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de matrículas (`registrations`).
 *
 * Formaliza a alocação de uma inscrição numa turma específica, atribuindo
 * número de estudante, ano lectivo, estado e data de confirmação.
 */
return new class extends Migration
{
    /**
     * Cria a tabela `registrations` com chaves estrangeiras para `enrollments` e `rooms`.
     */
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();

            // Código codificado único da matrícula (`MAT-AAAA-NNNNNN`) e nº oficial de estudante
            $table->string('registration_code', 32)->nullable()->unique();
            $table->string('student_number', 40)->nullable()->index();

            // Vínculos com a inscrição de origem e a turma atribuída
            $table->foreignId('enrollment_id')->constrained('enrollments')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnUpdate()->restrictOnDelete();

            // Dados lectivos, estado da matrícula, data de confirmação e observações
            $table->string('academic_year', 20);
            $table->date('registration_date');
            $table->string('status', 30)->default('Activo');
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();

            // Marcas temporais e eliminação lógica
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Remove a tabela `registrations` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
