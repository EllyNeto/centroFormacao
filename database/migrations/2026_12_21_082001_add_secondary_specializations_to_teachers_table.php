<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adiciona dois campos opcionais de especialização (`specialization_2` e `specialization_3`)
 * à tabela de formadores (`teachers`).
 */
return new class extends Migration
{
    /**
     * Adiciona as colunas opcionais de especialização na tabela `teachers`.
     */
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            if (! Schema::hasColumn('teachers', 'specialization_2')) {
                $table->string('specialization_2')->nullable()->after('specialization');
            }

            if (! Schema::hasColumn('teachers', 'specialization_3')) {
                $table->string('specialization_3')->nullable()->after('specialization_2');
            }
        });
    }

    /**
     * Remove as colunas opcionais de especialização ao reverter a migração.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            $columnsToDrop = array_values(array_filter(
                ['specialization_2', 'specialization_3'],
                static fn (string $column): bool => Schema::hasColumn('teachers', $column),
            ));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
