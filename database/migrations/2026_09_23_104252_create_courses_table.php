<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de cursos (`courses`).
 *
 * Armazena o catálogo formativo do centro de formação com carga horária,
 * estado de activação e valor da propina em Kwanzas.
 */
class CreateCoursesTable extends Migration
{
    /**
     * Cria a tabela `courses` com suporte a eliminação lógica (SoftDeletes).
     *
     * @return void
     */
    public function up()
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();

            // Dados principais e descrição do curso
            $table->string('name');
            $table->text('description')->nullable();

            // Carga horária (em horas), estado activo/inactivo e valor da propina
            $table->integer('duration');
            $table->boolean('status');
            $table->decimal('value', 12, 2);

            // Marcas temporais de criação, actualização e eliminação lógica
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Remove a tabela `courses` ao reverter a migração.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('courses');
    }
}
