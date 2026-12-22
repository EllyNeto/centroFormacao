<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adiciona a coluna `duration_unit` à tabela `courses` para suportar dias ou meses.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('courses', 'duration_unit')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->string('duration_unit', 16)->default('days')->after('duration');
            });
        }
    }

    /**
     * Remove a coluna `duration_unit` da tabela `courses` ao reverter a migração.
     */
    public function down(): void
    {
        if (Schema::hasColumn('courses', 'duration_unit')) {
            Schema::table('courses', function (Blueprint $table): void {
                $table->dropColumn('duration_unit');
            });
        }
    }
};
