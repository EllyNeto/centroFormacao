<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = (int) now()->format('Y');

        return [
            'invoice_number' => fn (): string => Payment::generateInvoiceNumber($year),
            'receipt_number' => null,
            'reference' => fn (): string => Payment::generateReference(),
            'enrollment_id' => Enrollment::factory(),
            'registration_id' => null,
            'payment_type' => Payment::TYPE_TUITION,
            'description' => null,
            'amount' => fake()->randomElement([25000.00, 45000.00, 55000.00, 65000.00, 75000.00]),
            'payment_method' => fake()->randomElement(Payment::METHODS),
            'payment_date' => now()->toDateString(),
            'paid_at' => null,
            'confirmed_by' => null,
            'status' => Payment::STATUS_PENDING,
            'notes' => null,
            'cancellation_reason' => null,
            'annulled_by' => null,
            'annulled_at' => null,
            'receipt_print_count' => 0,
        ];
    }

    /**
     * Estado de pagamento pendente (Factura Pró-Forma).
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'receipt_number' => null,
            'paid_at' => null,
            'confirmed_by' => null,
            'status' => Payment::STATUS_PENDING,
        ]);
    }

    /**
     * Estado de pagamento confirmado com recibo emitido.
     */
    public function confirmed(?User $confirmedBy = null): static
    {
        $year = (int) now()->format('Y');

        return $this->state(fn (array $attributes): array => [
            'receipt_number' => Payment::generateReceiptNumber($year),
            'paid_at' => now(),
            'confirmed_by' => $confirmedBy?->id ?? User::factory(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);
    }

    /**
     * Estado de pagamento anulado com motivo obrigatório.
     */
    public function canceled(string $reason = 'Anulação registada para fins de teste.', ?User $annulledBy = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'receipt_number' => null,
            'paid_at' => null,
            'confirmed_by' => null,
            'status' => Payment::STATUS_CANCELED,
            'cancellation_reason' => $reason,
            'annulled_by' => $annulledBy?->id ?? User::factory(),
            'annulled_at' => now(),
        ]);
    }

    /**
     * Define a categoria financeira e descrição opcional do pagamento.
     */
    public function ofType(string $type, ?string $description = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'payment_type' => $type,
            'description' => $description,
        ]);
    }
}
