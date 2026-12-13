<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração de remoção da tabela obsoleta `access_requests`.
 */
return new class extends Migration
{
    /**
     * Remove a tabela `access_requests` que deixou de ser utilizada pelo sistema.
     */
    public function up(): void
    {
        Schema::dropIfExists('access_requests');
    }

    /**
     * Recria a tabela `access_requests` com a sua estrutura original em caso de rollback.
     */
    public function down(): void
    {
        Schema::create('access_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->index();
            $table->string('department_or_role', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 30)->default('Pendente')->index();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }
};
