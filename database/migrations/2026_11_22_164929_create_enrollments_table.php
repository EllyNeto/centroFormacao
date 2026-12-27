<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de inscrições/candidaturas (`enrollments`).
 *
 * Regista os candidatos aos cursos, incluindo dados pessoais, turno preferido,
 * propina contratada, eventuais descontos aplicados e auditoria da taxa.
 */
return new class extends Migration
{
    /**
     * Cria a tabela `enrollments` e o índice composto para estatísticas por género e curso.
     */
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();

            // Dados pessoais, contacto e documentação do candidato
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('document_type', 30)->default('bi');
            $table->string('number_of_identify', 50);
            $table->string('gender', 20)->nullable();
            $table->string('image')->nullable();

            // Preferência de turno, estado da inscrição, data e curso pretendido
            $table->string('shift', 30);
            $table->string('status', 30)->default('Pendente');
            $table->dateTime('date')->nullable();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnUpdate()->restrictOnDelete();

            // Negociação financeira: propina base congelada, desconto, motivo e auditoria
            $table->decimal('course_fee', 12, 2)->nullable();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('discount_reason')->nullable();
            $table->foreignId('fee_updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fee_updated_at')->nullable();

            // Marcas temporais e eliminação lógica
            $table->timestamps();
            $table->softDeletes();

            // Índice composto usado em relatórios de adesão e distribuição por género
            $table->index(['gender', 'course_id']);
        });
    }

    /**
     * Remove a tabela `enrollments` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
