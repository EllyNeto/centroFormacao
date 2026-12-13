<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração inicial de autenticação e sessões (`users`, `password_reset_tokens`, `sessions`).
 *
 * Cria a tabela de utilizadores com perfil de acesso, a tabela de tokens de
 * recuperação de palavra-passe e a tabela de sessões HTTP.
 */
return new class extends Migration
{
    /**
     * Cria as tabelas de utilizadores, tokens de redefinição e sessões.
     */
    public function up(): void
    {
        // Tabela principal de contas de utilizador e respectivos perfis (admin, editor, viewer)
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('role', 20)->default('viewer')->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // Tabela de tokens temporários para recuperação de palavra-passe por e-mail
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Tabela de armazenamento de sessões activas dos utilizadores
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Remove as tabelas de utilizadores, tokens e sessões ao reverter a migração.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
