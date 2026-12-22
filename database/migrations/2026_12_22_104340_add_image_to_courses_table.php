<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona a coluna `image` à tabela `courses` para guardar a imagem ilustrativa do curso.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('courses', 'image')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->string('image')->nullable()->after('description');
            });
        }
    }

    /**
     * Remove a coluna `image` da tabela `courses` ao reverter a migração.
     */
    public function down(): void
    {
        if (Schema::hasColumn('courses', 'image')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->dropColumn('image');
            });
        }
    }
};
