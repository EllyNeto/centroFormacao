<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona a coluna `area` à tabela `courses` para categorização e filtragem no site.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('courses', 'area')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->string('area', 40)->nullable()->after('name');
            });
        }
    }

    /**
     * Remove a coluna `area` da tabela `courses` ao reverter a migração.
     */
    public function down(): void
    {
        if (Schema::hasColumn('courses', 'area')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->dropColumn('area');
            });
        }
    }
};
