<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de logs de auditoria (`activity_logs`).
 *
 * Regista as acções críticas executadas pelos utilizadores (criação, edição,
 * eliminação, confirmações e autenticação) com snapshot do autor e contexto HTTP.
 */
return new class extends Migration
{
    /**
     * Cria a tabela `activity_logs` e os índices para filtragem na interface de auditoria.
     */
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();

            // Autor da acção (mantém snapshot do nome e perfil mesmo se o utilizador for removido)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_role', 30)->nullable();

            // Identificação da acção e módulo afectado
            $table->string('action', 60);
            $table->string('module', 50);

            // Referência polimórfica ao registo afectado e descrição legível da ocorrência
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->string('description', 500);
            $table->json('properties')->nullable();

            // Metadados da requisição HTTP e carimbo temporal de criação
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Índices compostos para paginação cronológica e filtros por módulo, acção e entidade
            $table->index(['created_at', 'id']);
            $table->index(['module', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Remove a tabela `activity_logs` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
