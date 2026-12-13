<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração histórica da tabela de solicitações de acesso (`access_requests`).
 */
return new class extends Migration
{
    /**
     * Cria a tabela `access_requests` para armazenar solicitações de acesso enviadas ao administrador.
     */
    public function up(): void
    {
        Schema::create('access_requests', function (Blueprint $table): void {
            $table->id();

            // Dados do requerente, cargo/departamento e justificativa do pedido
            $table->string('name', 120);
            $table->string('email')->index();
            $table->string('department_or_role', 100)->nullable();
            $table->text('message')->nullable();

            // Estado de revisão do pedido e data de análise
            $table->string('status', 30)->default('Pendente')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Remove a tabela `access_requests` ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
