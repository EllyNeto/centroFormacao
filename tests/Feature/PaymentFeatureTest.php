<?php

namespace Tests\Feature;

use App\Mail\PaymentConfirmedMail;
use App\Mail\RegistrationConfirmedMail;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array{Course, Room, Enrollment, Registration}
     */
    private function createAcademicFlow(): array
    {
        $course = Course::create([
            'name' => 'Contabilidade Informatizada',
            'description' => 'Curso prático de contabilidade',
            'duration' => 60,
            'status' => true,
            'value' => 45000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Helena Sousa',
            'number_of_identify' => '001122334LA042',
            'email' => 'helena@example.com',
            'gender' => 'Feminino',
            'specialization' => 'Contabilidade',
            'phone' => '923111222',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 105,
            'capacity' => 25,
            'description' => 'Sala 105',
        ]);

        $room = Room::create([
            'name' => 'Turma Contabilidade T1',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 25,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Mateus Domingos',
            'email' => 'mateus@example.com',
            'phone' => '924100200',
            'number_of_identify' => '008111222LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        $registration = Registration::create([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ]);

        return [$course, $room, $enrollment, $registration];
    }

    public function test_can_list_payments_with_metrics_and_filters(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        Payment::create([
            'invoice_number' => 'FT-2026-0001',
            'reference' => 'REC-20261123-1001',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        $response = $this->get(route('payment.index', ['status' => Payment::STATUS_CONFIRMED]));

        $response->assertStatus(200);
        $response->assertViewIs('admin.payment.list.index');
        $response->assertViewHas('totalConfirmedAmount', 45000.0);
        $response->assertSee('FT-2026-0001');
    }

    public function test_can_store_confirmed_payment_generate_invoice_and_auto_confirm_pending_registration(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $response = $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
            'notes' => 'Transferência validada',
        ]);

        $payment = Payment::firstOrFail();

        $response->assertRedirect(route('payment.show', $payment->id));
        $this->assertStringStartsWith('FT-2026-', $payment->invoice_number);
        $this->assertNotNull($payment->paid_at);

        $registration->refresh();
        $enrollment->refresh();

        $this->assertSame(Registration::STATUS_ACTIVE, $registration->status);
        $this->assertNotNull($registration->confirmed_at);
        $this->assertSame('EST-'.now()->format('Y').'-0001', $registration->student_number);
        $this->assertSame('Matriculado', $enrollment->status);
    }

    public function test_pending_payment_keeps_registration_pending_until_confirmed_then_auto_confirms(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Depósito Bancário',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ]);

        $payment = Payment::firstOrFail();
        $registration->refresh();

        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
        $this->assertSame(Registration::STATUS_PENDING, $registration->status);
        $this->assertNull($registration->confirmed_at);
        $this->assertNull($registration->student_number);

        $confirmResponse = $this->post(route('payment.confirm', $payment->id));

        $confirmResponse->assertRedirect(route('payment.show', $payment->id));

        $payment->refresh();
        $registration->refresh();
        $enrollment->refresh();

        $this->assertSame(Payment::STATUS_CONFIRMED, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->status);
        $this->assertNotNull($registration->confirmed_at);
        $this->assertNotNull($registration->student_number);
        $this->assertSame('Matriculado', $enrollment->status);
    }

    public function test_student_number_is_independent_of_unpaid_enrollment_ids(): void
    {
        [$course, $room, $unpaidEnrollment, $unpaidRegistration] = $this->createAcademicFlow();

        // Cria um 2.º candidato (inscrição ID 2) que vai pagar enquanto o candidato 1 não paga.
        $paidEnrollment = Enrollment::create([
            'name' => 'Cláudia Vaz',
            'email' => 'claudia@example.com',
            'phone' => '924999888',
            'number_of_identify' => '009998877LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        $paidRegistration = Registration::create([
            'enrollment_id' => $paidEnrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ]);

        $this->post(route('payment.store'), [
            'enrollment_id' => $paidEnrollment->id,
            'registration_id' => $paidRegistration->id,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertRedirect();

        // Candidato 1 (não pagou) não tem número de estudante; Candidato 2 (inscrição #2) recebe EST-AAAA-0001!
        $this->assertNull($unpaidRegistration->fresh()->student_number);
        $this->assertSame(2, $paidEnrollment->id);
        $this->assertSame('EST-'.now()->format('Y').'-0001', $paidRegistration->fresh()->student_number);
    }

    public function test_confirmed_payment_cannot_be_changed_via_update_but_can_be_annulled_with_reason(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0020',
            'receipt_number' => 'RC-2026-0020',
            'reference' => 'REC-20261123-2020',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        // Via update() directo é sempre bloqueado
        $this->put(route('payment.update', $payment->id), [
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'reference' => 'REC-20261123-2020',
            'status' => Payment::STATUS_CANCELED,
        ])->assertSessionHasErrors('status');

        // Anulação sem motivo é rejeitada
        $this->post(route('payment.annul', $payment->id), [
            'cancellation_reason' => 'abc',
        ])->assertSessionHasErrors('cancellation_reason');

        // Anulação auditada com motivo válido marca Anulado, grava annulled_by e exibe ANULADO no recibo
        $this->post(route('payment.annul', $payment->id), [
            'cancellation_reason' => 'Estorno bancário confirmado pela tesouraria',
        ])->assertRedirect(route('payment.show', $payment->id));

        $payment->refresh();
        $this->assertSame(Payment::STATUS_CANCELED, $payment->status);
        $this->assertNotNull($payment->annulled_by);
        $this->assertNotNull($payment->annulled_at);
        $this->assertSame('RC-2026-0020', $payment->receipt_number);

        $this->get(route('payment.receipt', $payment->id))
            ->assertStatus(200)
            ->assertSee('RECIBO ANULADO')
            ->assertSee('Estorno bancário confirmado pela tesouraria');
    }

    public function test_store_automatically_records_credit_when_amount_exceeds_remaining_balance(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $response = $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 60000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        $payment = Payment::firstOrFail();

        $response->assertRedirect(route('payment.show', $payment->id));
        $enrollment->refresh()->load(['course', 'payments']);
        $this->assertTrue($enrollment->hasConfirmedPayment());
        $this->assertSame(0.0, $enrollment->remainingBalance());
        $this->assertSame(15000.0, $enrollment->creditBalance());
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->fresh()->status);
    }

    public function test_can_display_official_printable_invoice(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0099',
            'reference' => 'REC-20261123-9999',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        $response = $this->get(route('payment.invoice', $payment->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.payment.invoice.index');
        $response->assertSee('Factura');
        $response->assertSee('FT-2026-0099');
        $response->assertSee('Mateus Domingos');
        $response->assertSee('45.000,00 Kz');
        $response->assertSee(Payment::INTERNAL_DOCUMENT_DISCLAIMER);
    }

    public function test_cannot_delete_confirmed_payment_directly_but_can_delete_pending(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $confirmed = Payment::create([
            'invoice_number' => 'FT-2026-0010',
            'reference' => 'REC-20261123-1010',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 20000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        $this->delete(route('payment.destroy', $confirmed->id))
            ->assertRedirect(route('payment.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('payments', ['id' => $confirmed->id]);

        $pending = Payment::create([
            'invoice_number' => 'FT-2026-0011',
            'reference' => 'REC-20261123-1011',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 25000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->delete(route('payment.destroy', $pending->id))
            ->assertRedirect(route('payment.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('payments', ['id' => $pending->id]);
    }

    public function test_can_display_create_show_edit_and_update_payment_views(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $this->get(route('payment.create', [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
        ]))
            ->assertStatus(200)
            ->assertViewIs('admin.payment.create.index')
            ->assertViewHas('enrollmentsData')
            ->assertSee($enrollment->name)
            ->assertSee('candidate_search')
            ->assertSee('paymentEnrollmentsData')
            ->assertDontSee('Conta Corrente e Saldos')
            ->assertDontSee('confirm_overpayment');

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0050',
            'reference' => 'REC-20261123-5050',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Depósito Bancário',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->get(route('payment.show', $payment->id))
            ->assertStatus(200)
            ->assertViewIs('admin.payment.details.index')
            ->assertSee('FT-2026-0050');

        $this->get(route('payment.edit', $payment->id))
            ->assertStatus(200)
            ->assertViewIs('admin.payment.edit.index')
            ->assertSee('FT-2026-0050');

        $this->put(route('payment.update', $payment->id), [
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'reference' => 'REC-20261123-5050',
            'status' => Payment::STATUS_CONFIRMED,
            'notes' => 'Actualizado e confirmado',
        ])->assertRedirect(route('payment.show', $payment->id));

        $this->assertSame(Payment::STATUS_CONFIRMED, $payment->fresh()->status);
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->fresh()->status);
    }

    public function test_confirmed_payment_is_immutable_on_edit_and_update(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0077',
            'reference' => 'REC-20261123-7777',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
            'notes' => 'Original',
        ]);

        $this->get(route('payment.show', $payment->id))
            ->assertStatus(200)
            ->assertDontSee(route('payment.edit', $payment->id));

        $this->get(route('payment.edit', $payment->id))
            ->assertRedirect(route('payment.show', $payment->id))
            ->assertSessionHas('error');

        $this->put(route('payment.update', $payment->id), [
            'amount' => 1000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-24',
            'reference' => 'REC-20261124-9999',
            'status' => Payment::STATUS_PENDING,
            'notes' => 'Alteração forjada',
        ])
            ->assertRedirect(route('payment.show', $payment->id))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('status');

        $payment->refresh();
        $this->assertSame('45000.00', (string) $payment->amount);
        $this->assertSame('Transferência Bancária', $payment->payment_method);
        $this->assertSame('2026-11-23', $payment->payment_date->format('Y-m-d'));
        $this->assertSame('REC-20261123-7777', $payment->reference);
        $this->assertSame(Payment::STATUS_CONFIRMED, $payment->status);
        $this->assertSame('Original', $payment->notes);
    }

    public function test_partial_payments_with_cents_precision_settle_course_without_float_drift(): void
    {
        [$course, , $enrollment, $registration] = $this->createAcademicFlow();
        $course->update(['value' => 100.30]);

        foreach ([33.10, 33.10, 34.10] as $index => $installment) {
            $this->post(route('payment.store'), [
                'enrollment_id' => $enrollment->id,
                'registration_id' => $registration->id,
                'amount' => $installment,
                'payment_method' => 'Multicaixa Express',
                'payment_date' => '2026-11-23',
                'status' => Payment::STATUS_CONFIRMED,
                'reference' => 'REC-20261123-300'.($index + 1),
            ])->assertRedirect();
        }

        $enrollment->refresh()->load(['course', 'payments']);
        $this->assertSame(10030, $enrollment->confirmedPaymentsCents());
        $this->assertSame(0, $enrollment->remainingBalanceCents());
        $this->assertSame(0.0, $enrollment->remainingBalance());
        $this->assertTrue($enrollment->hasConfirmedPayment());
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->fresh()->status);
    }

    public function test_invoice_numbering_remains_unique_after_soft_deleting_pending_payment(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 15000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ])->assertRedirect();

        $firstPayment = Payment::firstOrFail();
        $firstInvoice = $firstPayment->invoice_number;

        $this->delete(route('payment.destroy', $firstPayment->id))->assertRedirect();

        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 15000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ])->assertRedirect();

        $secondPayment = Payment::latest('id')->firstOrFail();
        $this->assertNotSame($firstInvoice, $secondPayment->invoice_number);
        $this->assertSame('FT-2026-0002', $secondPayment->invoice_number);
    }

    public function test_overpayment_automatically_records_credit_balance_without_confirmation(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        // Sem confirm_overpayment -> liquida propina e regista automaticamente 10.000 Kz de Saldo a Favor (crédito)
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 55000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertRedirect();

        $enrollment->refresh()->load(['course', 'payments']);
        $this->assertTrue($enrollment->hasConfirmedPayment());
        $this->assertSame(0.0, $enrollment->remainingBalance());
        $this->assertSame(10000.0, $enrollment->creditBalance());
        $this->assertSame('Pago (Crédito)', $enrollment->paymentStatusLabel());
        $this->assertSame(Registration::STATUS_ACTIVE, $registration->fresh()->status);
    }

    public function test_extra_fee_never_confirms_registration_and_can_be_charged_after_tuition_is_paid(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        // Outro / Valor Adicional sem descrição é rejeitado
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'payment_type' => Payment::TYPE_OTHER,
            'amount' => 5000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertSessionHasErrors('description');

        // Taxa extra confirmada (mesmo de 45.000 Kz) NUNCA liquida a propina nem confirma matrícula!
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_MATERIAL,
            'description' => 'Kit de manuais técnicos',
            'amount' => 45000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertRedirect();

        $enrollment->refresh()->load(['course', 'payments']);
        $this->assertFalse($enrollment->hasConfirmedPayment());
        $this->assertSame(45000.0, $enrollment->remainingBalance());
        $this->assertSame(45000.0, $enrollment->confirmedExtraPaymentsTotal());
        $this->assertSame(Registration::STATUS_PENDING, $registration->fresh()->status);

        // Pagar a propina agora confirma a matrícula
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertRedirect();

        $this->assertSame(Registration::STATUS_ACTIVE, $registration->fresh()->status);

        // Mesmo após propina liquidada, permite cobrar Certificado
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'payment_type' => Payment::TYPE_CERTIFICATE,
            'description' => 'Emissão de certificado oficial',
            'amount' => 7500.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-24',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertRedirect();

        $enrollment->refresh()->load(['course', 'payments']);
        $this->assertSame(52500.0, $enrollment->confirmedExtraPaymentsTotal());
        $this->assertSame(0.0, $enrollment->remainingBalance());
    }

    public function test_receipt_is_blocked_when_pending_and_shows_original_then_second_copy_when_confirmed(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 45000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ])->assertRedirect();

        $payment = Payment::firstOrFail();
        $this->assertNull($payment->receipt_number);

        // Recibo bloqueado enquanto Pendente
        $this->get(route('payment.receipt', $payment->id))
            ->assertRedirect(route('payment.show', $payment->id))
            ->assertSessionHas('error');

        // Confirmar gera recibo RC-AAAA-NNNN e confirmed_by
        $this->post(route('payment.confirm', $payment->id))->assertRedirect();
        $payment->refresh();
        $this->assertStringStartsWith('RC-', (string) $payment->receipt_number);
        $this->assertNotNull($payment->confirmed_by);

        // 1.ª emissão: ORIGINAL + valor por extenso + aviso interno
        $this->get(route('payment.receipt', $payment->id))
            ->assertStatus(200)
            ->assertViewIs('admin.payment.receipt.index')
            ->assertSee($payment->receipt_number)
            ->assertSee('ORIGINAL')
            ->assertSee('Quarenta e cinco mil kwanzas')
            ->assertSee(Payment::INTERNAL_DOCUMENT_DISCLAIMER);

        // 2.ª emissão: 2.ª VIA
        $this->get(route('payment.receipt', $payment->id))
            ->assertStatus(200)
            ->assertSee('2.ª VIA');
    }

    public function test_cash_payment_method_is_rejected_on_store_and_update(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $this->assertNotContains('Dinheiro', Payment::METHODS);

        $this->get(route('payment.create'))
            ->assertStatus(200)
            ->assertDontSee('value="Dinheiro"', false);

        // Criação em Dinheiro é rejeitada
        $this->post(route('payment.store'), [
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 45000.00,
            'payment_method' => 'Dinheiro',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('payments', 0);

        // Edição de pagamento pendente para Dinheiro também é rejeitada
        $pending = Payment::create([
            'invoice_number' => 'FT-2026-0400',
            'reference' => 'REC-20261123-4400',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 20000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->put(route('payment.update', $pending->id), [
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 20000.00,
            'payment_method' => 'Dinheiro',
            'payment_date' => '2026-11-23',
            'reference' => 'REC-20261123-4400',
            'status' => Payment::STATUS_PENDING,
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame('Transferência Bancária', $pending->fresh()->payment_method);
    }

    public function test_can_print_and_export_payment_report_with_filters(): void
    {
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        Payment::create([
            'invoice_number' => 'FT-2026-0501',
            'receipt_number' => 'RC-2026-0501',
            'reference' => 'REC-20261123-5501',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_TUITION,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        Payment::create([
            'invoice_number' => 'FT-2026-0502',
            'reference' => 'REC-20261124-5502',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'payment_type' => Payment::TYPE_CERTIFICATE,
            'description' => 'Emissão de certificado',
            'amount' => 7500.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-24',
            'status' => Payment::STATUS_PENDING,
        ]);

        // Listagem expõe botão de relatório
        $this->get(route('payment.index'))
            ->assertStatus(200)
            ->assertSee(route('payment.report'));

        // Relatório A4 filtrado por estado Confirmado
        $reportResponse = $this->get(route('payment.report', ['status' => Payment::STATUS_CONFIRMED]));
        $reportResponse->assertStatus(200);
        $reportResponse->assertViewIs('admin.payment.report.print');
        $reportResponse->assertSee('Relatório Geral de Pagamentos');
        $reportResponse->assertSee('FT-2026-0501');
        $reportResponse->assertSee('RC-2026-0501');
        $reportResponse->assertSee('45.000,00 Kz');
        $reportResponse->assertDontSee('FT-2026-0502');

        // Exportação CSV respeitando os mesmos filtros
        $csvResponse = $this->get(route('payment.report.export', ['status' => Payment::STATUS_CONFIRMED]));
        $csvResponse->assertStatus(200);
        $csvResponse->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('FT-2026-0501', $content);
        $this->assertStringNotContainsString('FT-2026-0502', $content);
    }

    public function test_confirming_payment_sends_both_payment_and_auto_confirmed_registration_emails(): void
    {
        Mail::fake();
        [, , $enrollment, $registration] = $this->createAcademicFlow();

        $payment = Payment::create([
            'invoice_number' => 'FT-2026-0801',
            'reference' => 'REC-20261124-0801',
            'enrollment_id' => $enrollment->id,
            'registration_id' => $registration->id,
            'amount' => 45000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-24',
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->post(route('payment.confirm', $payment->id))
            ->assertRedirect(route('payment.show', $payment->id));

        Mail::assertSent(PaymentConfirmedMail::class, fn (PaymentConfirmedMail $mail): bool => $mail->hasTo($enrollment->email));
        Mail::assertSent(RegistrationConfirmedMail::class, fn (RegistrationConfirmedMail $mail): bool => $mail->hasTo($enrollment->email));
    }
}
