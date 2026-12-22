<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Teste de Jornada Completa de Utilizador (End-to-End).
 *
 * Simula o uso real do sistema pela secretaria do centro de formação:
 * criação de estrutura académica, inscrições, tentativas de erro comuns,
 * pagamentos parciais e totais, emissão de facturas, confirmação automática
 * e reversão de matrículas, lista nominal oficial/CSV das turmas, relatório de adesão
 * e verificação do painel de controlo.
 */
class UserJourneyFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_complete_secretary_user_journey_from_course_setup_to_reports(): void
    {
        Storage::fake('public');

        // 1. Criar Curso, Sala, Formador e Turma através dos formulários HTTP reais.
        $this->post(route('course.store'), [
            'name' => 'Programação Laravel',
            'description' => 'Desenvolvimento web profissional',
            'duration' => 80,
            'status' => 1,
            'value' => 40000.00,
            'image' => UploadedFile::fake()->createWithContent('laravel.png', (string) base64_decode(self::TINY_PNG_BASE64)),
        ])->assertRedirect(route('course.index'));

        $course = Course::firstOrFail();

        $this->post(route('classroom.store'), [
            'number_of_classroom' => 201,
            'capacity' => 2,
            'description' => 'Laboratório de Software',
        ])->assertRedirect(route('classroom.index'));

        $classroom = Classroom::firstOrFail();

        $this->post(route('teacher.store'), [
            'name' => 'Eng. Ricardo Neto',
            'number_of_identify' => '005551112LA042',
            'email' => 'ricardo.neto@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Engenharia de Software',
            'phone' => '923444555',
        ])->assertRedirect(route('teacher.index'));

        $teacher = Teacher::firstOrFail();

        $this->post(route('room.store'), [
            'name' => 'Turma Laravel - Manhã 2026',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
        ])->assertRedirect(route('room.index'));

        $room = Room::firstOrFail();
        $this->assertSame(2, $room->max_capacity);

        // 2. Inscrever dois candidatos no curso (1 mulher, 1 homem).
        $this->post(route('enrollment.store'), [
            'name' => 'Carla Mendes',
            'number_of_identify' => '009001112LA045',
            'email' => 'carla@example.com',
            'phone' => '924111222',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        $this->post(route('enrollment.store'), [
            'name' => 'Daniel Costa',
            'number_of_identify' => '009002223LA045',
            'email' => 'daniel@example.com',
            'phone' => '924333444',
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        $carla = Enrollment::where('email', 'carla@example.com')->firstOrFail();
        $daniel = Enrollment::where('email', 'daniel@example.com')->firstOrFail();

        // 3. Tentar matricular Carla já como "Activa" sem ter pago -> deve ser bloqueado.
        $this->post(route('registration.store'), [
            'enrollment_id' => $carla->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_ACTIVE,
        ])->assertSessionHasErrors('status');

        // 4. Registar Carla e Daniel como "Pendente" (aguardando pagamento).
        $this->post(route('registration.store'), [
            'enrollment_id' => $carla->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ])->assertRedirect(route('registration.index'));

        $this->post(route('registration.store'), [
            'enrollment_id' => $daniel->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ])->assertRedirect(route('registration.index'));

        $carlaReg = Registration::where('enrollment_id', $carla->id)->firstOrFail();

        // 5. Pagamento parcial da Carla (20.000 de 40.000 Kz) -> matrícula continua Pendente.
        $this->post(route('payment.store'), [
            'enrollment_id' => $carla->id,
            'registration_id' => $carlaReg->id,
            'amount' => 20000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
            'notes' => '1.ª prestação',
        ])->assertRedirect();

        $this->assertSame(Registration::STATUS_PENDING, $carlaReg->fresh()->status);
        $this->assertSame('Pagamento Parcial', $carla->fresh()->paymentStatusLabel());

        // Tentar pagar em Dinheiro -> bloqueado (pagamentos em dinheiro não são aceites).
        $this->post(route('payment.store'), [
            'enrollment_id' => $carla->id,
            'registration_id' => $carlaReg->id,
            'amount' => 20000.00,
            'payment_method' => 'Dinheiro',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
        ])->assertSessionHasErrors('payment_method');

        // 6. Registar 2.ª prestação (20.000 Kz) -> liquida o curso e confirma automaticamente a matrícula!
        $this->post(route('payment.store'), [
            'enrollment_id' => $carla->id,
            'registration_id' => $carlaReg->id,
            'amount' => 20000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'status' => Payment::STATUS_CONFIRMED,
            'notes' => '2.ª prestação - liquidação',
        ])->assertRedirect();

        $carlaReg->refresh();
        $this->assertSame(Registration::STATUS_ACTIVE, $carlaReg->status);
        $this->assertNotNull($carlaReg->confirmed_at);
        $this->assertSame('EST-'.now()->format('Y').'-0001', $carlaReg->student_number);
        $this->assertSame('Matriculado', $carla->fresh()->status);

        $secondPayment = Payment::latest('id')->firstOrFail();

        // 7. Factura oficial A4 + Recibo oficial A4 separado (RC-...) com nº de estudante e saldo 0,00 Kz.
        $this->get(route('payment.invoice', $secondPayment->id))
            ->assertStatus(200)
            ->assertSee('Factura')
            ->assertSee($secondPayment->invoice_number)
            ->assertSee($carlaReg->student_number)
            ->assertSee('Carla Mendes')
            ->assertSee('0,00 Kz')
            ->assertSee(Payment::INTERNAL_DOCUMENT_DISCLAIMER);

        $this->get(route('payment.receipt', $secondPayment->id))
            ->assertStatus(200)
            ->assertSee('RECIBO DE PAGAMENTO')
            ->assertSee($secondPayment->receipt_number)
            ->assertSee('Vinte mil kwanzas')
            ->assertSee(Payment::INTERNAL_DOCUMENT_DISCLAIMER);

        // 8. Lista nominal oficial e CSV da turma: Carla aparece com nº de estudante e género, Daniel não (pendente).
        $this->get(route('room.printStudents', $room->id))
            ->assertStatus(200)
            ->assertSee('Lista Nominal de Formandos')
            ->assertSee('Carla Mendes')
            ->assertSee('Feminino')
            ->assertSee($carlaReg->student_number)
            ->assertDontSee('Daniel Costa');

        $this->get(route('room.printStudents', ['id' => $room->id, 'filter' => 'todos']))
            ->assertStatus(200)
            ->assertSee('Carla Mendes')
            ->assertSee('Daniel Costa');

        $csv = $this->get(route('room.exportStudents', $room->id))->streamedContent();
        $this->assertStringContainsString('Carla Mendes', $csv);
        $this->assertStringContainsString($carlaReg->student_number, $csv);
        $this->assertStringNotContainsString('Daniel Costa', $csv);

        // 9. Relatório de adesão aos cursos e Dashboard reflectem exactamente 2 inscrições, 1 confirmada, 1 pendente e 40.000 Kz.
        $this->get(route('report.courseAdoption'))
            ->assertStatus(200)
            ->assertSee('Programação Laravel')
            ->assertSee('50,0%')
            ->assertSee('40.000,00 Kz');

        $this->get(route('dashboard.index'))
            ->assertStatus(200)
            ->assertViewHas('confirmedRevenue', 40000.0)
            ->assertViewHas('activeRegistrations', 1)
            ->assertViewHas('pendingRegistrations', 1);

        // 10. Por imutabilidade contabilística, um pagamento Confirmado não pode ser revertido via update() -> matrícula mantém-se Activa.
        $this->put(route('payment.update', $secondPayment->id), [
            'amount' => 20000.00,
            'payment_method' => 'Transferência Bancária',
            'payment_date' => '2026-11-23',
            'reference' => $secondPayment->reference,
            'status' => Payment::STATUS_PENDING,
        ])
            ->assertRedirect(route('payment.show', $secondPayment->id))
            ->assertSessionHas('error')
            ->assertSessionHasErrors('status');

        $this->assertSame(Payment::STATUS_CONFIRMED, $secondPayment->fresh()->status);
        $this->assertSame(Registration::STATUS_ACTIVE, $carlaReg->fresh()->status);
        $this->assertNotNull($carlaReg->fresh()->confirmed_at);

        $this->get(route('room.printStudents', $room->id))
            ->assertStatus(200)
            ->assertSee('Carla Mendes');
    }

    public function test_user_error_protections_prevent_duplicates_and_unsafe_deletions(): void
    {
        $course = Course::create([
            'name' => 'Design Gráfico',
            'description' => 'Curso prático',
            'duration' => 50,
            'status' => true,
            'value' => 30000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Sofia Lopes',
            'number_of_identify' => '006667778LA042',
            'email' => 'sofia@example.com',
            'gender' => 'Feminino',
            'specialization' => 'Design',
            'phone' => '923666777',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 301,
            'capacity' => 10,
            'description' => 'Estúdio',
        ]);

        $room = Room::create([
            'name' => 'Turma Design T1',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 10,
            'status' => 'Aberta',
            'shift' => 'Tarde',
            'start_time' => '14:00',
            'end_time' => '17:00',
            'days_of_week' => ['Terça-feira', 'Quinta-feira'],
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Tiago Baptista',
            'email' => 'tiago@example.com',
            'phone' => '924555666',
            'number_of_identify' => '009111222LA045',
            'shift' => 'Tarde',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        // 1. Matricular Tiago pela 1.ª vez como Pendente.
        $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ])->assertRedirect(route('registration.index'));

        // 2. Tentar matricular o mesmo candidato novamente na mesma turma/ano -> bloqueado!
        $this->post(route('registration.store'), [
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-23',
            'status' => Registration::STATUS_PENDING,
        ])->assertSessionHasErrors('enrollment_id');

        // 3. Tentar eliminar a turma enquanto tem matrículas associadas -> bloqueado!
        $this->delete(route('room.destroy', $room->id))
            ->assertRedirect(route('room.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('rooms', ['id' => $room->id]);

        // 4. Tentar eliminar a inscrição enquanto tem matrícula associada -> bloqueado!
        $this->delete(route('enrollment.destroy', $enrollment->id))
            ->assertRedirect(route('enrollment.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('enrollments', ['id' => $enrollment->id]);
    }
}
