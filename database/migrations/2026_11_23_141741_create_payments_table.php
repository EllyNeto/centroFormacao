<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migração da tabela de pagamentos e facturação (`payments`).
 *
 * Armazena todos os lançamentos financeiros associados às inscrições e matrículas,
 * suportando pagamentos totais ou parcelados, emissão de número sequencial de factura,
 * controlo de estados (Pendente, Confirmado, Anulado) e histórico auditável com SoftDeletes.
 */
return new class extends Migration
{
    /**
     * Cria a estrutura da tabela `payments` e os índices de consulta frequente.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Número sequencial oficial da factura (ex: FT-2026-0001), único no sistema.
            $table->string('invoice_number', 40)->unique();

            // Número sequencial oficial do recibo (ex: RC-2026-0001), gerado na confirmação.
            $table->string('receipt_number', 40)->nullable()->unique();

            // Referência única do comprovativo/recibo (gerada automaticamente ou inserida da guia bancária).
            $table->string('reference', 60)->unique();

            // Inscrição/candidato titular do pagamento (não permite apagar a inscrição enquanto houver pagamentos).
            $table->foreignId('enrollment_id')
                ->constrained('enrollments')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            // Matrícula opcional vinculada ao pagamento (pode ser associada antes ou depois de matricular).
            $table->foreignId('registration_id')
                ->nullable()
                ->constrained('registrations')
                ->cascadeOnUpdate()
                ->nullOnDelete();

            // Categoria do lançamento financeiro (Propina do Curso ou taxa adicional).
            $table->string('payment_type', 40)->default('Propina do Curso');

            // Descrição livre do item facturado (obrigatória para "Outro / Valor Adicional").
            $table->string('description')->nullable();

            // Montante do pagamento em Kwanzas (AOA / Kz) com precisão de duas casas decimais.
            $table->decimal('amount', 12, 2);

            // Método utilizado (Dinheiro, Transferência Bancária, Multicaixa Express, TPA, Depósito).
            $table->string('payment_method', 40);

            // Data contabilística do pagamento / emissão da factura.
            $table->date('payment_date');

            // Data e hora exacta em que o pagamento foi validado/confirmado pela secretaria.
            $table->timestamp('paid_at')->nullable();

            // Utilizador que confirmou o pagamento.
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();

            // Estado do pagamento: 'Pendente' (Pró-Forma), 'Confirmado' ou 'Anulado'.
            $table->string('status', 30)->default('Pendente');

            // Observações livres sobre o lançamento financeiro.
            $table->text('notes')->nullable();

            // Auditoria de anulação (motivo obrigatório, utilizador e data/hora).
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('annulled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('annulled_at')->nullable();

            // Contador de emissões/impressões do recibo (para indicar "2.ª via" em reimpressões).
            $table->unsignedInteger('receipt_print_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Índices compostos para acelerar relatórios financeiros, filtros por estado e cálculo de saldo por inscrição.
            $table->index(['status', 'payment_date']);
            $table->index(['enrollment_id', 'status', 'payment_type']);
        });
    }

    /**
     * Remove a tabela `payments` caso a migração seja revertida.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
