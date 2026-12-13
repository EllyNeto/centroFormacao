<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração das tabelas do sistema de filas (`jobs`, `job_batches` e `failed_jobs`).
 */
return new class extends Migration
{
    /**
     * Cria as tabelas de tarefas em fila, lotes de processamento e falhas.
     */
    public function up(): void
    {
        // Fila de trabalhos assíncronos aguardando execução
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedSmallInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        // Agrupamento (lotes) de trabalhos para acompanhamento conjunto de progresso
        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        // Registo de tarefas que falharam durante o processamento em fila
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('connection');
            $table->string('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();

            // Índice composto para consulta rápida de falhas por ligação, fila e data
            $table->index(['connection', 'queue', 'failed_at']);
        });
    }

    /**
     * Remove as tabelas de filas ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};
