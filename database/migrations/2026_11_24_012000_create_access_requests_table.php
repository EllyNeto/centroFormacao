<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cria a tabela `access_requests` para armazenar solicitações de acesso enviadas ao administrador.
     */
    public function up(): void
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

    /**
     * Remove a tabela `access_requests`.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
