<?php

namespace Tests\Feature;

use App\Mail\EnrollmentConfirmationMail;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\IdentityDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EnrollmentFeatureTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function fakePng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::TINY_PNG_BASE64));
    }

    private function createCourse(): Course
    {
        return Course::create([
            'name' => 'Informática Aplicada',
            'description' => 'Curso prático',
            'duration' => 40,
            'status' => true,
            'value' => 20000.00,
        ]);
    }

    private function createEnrollment(array $overrides = []): Enrollment
    {
        $course = $this->createCourse();

        return Enrollment::create(array_merge([
            'name' => 'António Silva',
            'email' => 'antonio@example.com',
            'phone' => '923456789',
            'number_of_identify' => '007654321LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ], $overrides));
    }

    public function test_can_list_enrollments(): void
    {
        $this->createEnrollment();

        $response = $this->get(route('enrollment.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.enrollment.list.index');
        $response->assertViewHas('enrollments');
    }

    public function test_can_filter_enrollments_by_search_course_status_and_shift(): void
    {
        $courseA = $this->createCourse();
        $courseB = Course::create([
            'name' => 'Contabilidade',
            'description' => 'Curso de contabilidade',
            'duration' => 30,
            'status' => true,
            'value' => 15000.00,
        ]);

        $matching = Enrollment::create([
            'name' => 'Maria Filtro',
            'email' => 'maria.filtro@example.com',
            'phone' => '923000111',
            'number_of_identify' => '001111111LA045',
            'shift' => 'Tarde',
            'status' => 'Pago',
            'date' => now(),
            'course_id' => $courseA->id,
        ]);

        Enrollment::create([
            'name' => 'João Outro',
            'email' => 'joao.outro@example.com',
            'phone' => '923000222',
            'number_of_identify' => '002222222LA045',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $courseB->id,
        ]);

        // Filtro por pesquisa textual (nome do candidato)
        $response = $this->get(route('enrollment.index', ['search' => 'Maria']));
        $response->assertStatus(200);
        $response->assertViewHas('enrollments');
        $this->assertTrue($response->viewData('enrollments')->contains($matching));
        $this->assertFalse($response->viewData('enrollments')->contains(fn (Enrollment $enrollment) => $enrollment->name === 'João Outro'));

        // Filtro por curso
        $response = $this->get(route('enrollment.index', ['course_id' => $courseB->id]));
        $response->assertStatus(200);
        $this->assertFalse($response->viewData('enrollments')->contains($matching));
        $this->assertTrue($response->viewData('enrollments')->contains(fn (Enrollment $enrollment) => $enrollment->name === 'João Outro'));

        // Filtro por estado
        $response = $this->get(route('enrollment.index', ['status' => 'Pago']));
        $response->assertStatus(200);
        $this->assertTrue($response->viewData('enrollments')->contains($matching));

        // Filtro por turno
        $response = $this->get(route('enrollment.index', ['shift' => 'Tarde']));
        $response->assertStatus(200);
        $this->assertTrue($response->viewData('enrollments')->contains($matching));

        // Filtro por intervalo de datas de criação
        $response = $this->get(route('enrollment.index', [
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
        ]));
        $response->assertStatus(200);
        $this->assertTrue($response->viewData('enrollments')->contains($matching));

        // Estado desconhecido é ignorado e devolve a lista completa
        $response = $this->get(route('enrollment.index', ['status' => 'Inexistente']));
        $response->assertStatus(200);
        $this->assertCount(2, $response->viewData('enrollments'));
    }

    public function test_can_display_create_enrollment_page(): void
    {
        $this->createCourse();

        $response = $this->get(route('enrollment.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.enrollment.create.index');
        $response->assertViewHas('courses');
    }

    public function test_can_store_enrollment_with_image(): void
    {
        Storage::fake('public');
        $course = $this->createCourse();

        $response = $this->post(route('enrollment.store'), [
            'name' => 'Beatriz Costa',
            'number_of_identify' => '008888777LA041',
            'email' => 'beatriz@example.com',
            'phone' => '924000111',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'image' => $this->fakePng('candidate.png'),
        ]);

        $response->assertRedirect(route('enrollment.index'));
        $this->assertDatabaseHas('enrollments', [
            'name' => 'Beatriz Costa',
            'course_id' => $course->id,
            'status' => 'Pendente',
        ]);

        $enrollment = Enrollment::where('email', 'beatriz@example.com')->firstOrFail();
        $this->assertNotNull($enrollment->image);
        Storage::disk('public')->assertExists($enrollment->image);
    }

    public function test_can_show_enrollment_details(): void
    {
        $enrollment = $this->createEnrollment();

        $response = $this->get(route('enrollment.show', $enrollment->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.enrollment.details.index');
        $response->assertViewHas('enrollment');
    }

    public function test_can_display_edit_enrollment_page(): void
    {
        $enrollment = $this->createEnrollment();

        $response = $this->get(route('enrollment.edit', $enrollment->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.enrollment.edit.index');
        $response->assertViewHasAll(['enrollment', 'courses']);
    }

    public function test_can_update_enrollment(): void
    {
        $enrollment = $this->createEnrollment();

        $response = $this->put(route('enrollment.update', $enrollment->id), [
            'name' => 'António Silva Actualizado',
            'number_of_identify' => $enrollment->number_of_identify,
            'email' => $enrollment->email,
            'phone' => '929999999',
            'course_id' => $enrollment->course_id,
            'shift' => 'Tarde',
            'status' => 'Pago',
        ]);

        $response->assertRedirect(route('enrollment.index'));
        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'name' => 'António Silva Actualizado',
            'phone' => '929999999',
            'shift' => 'Tarde',
            'status' => 'Pago',
        ]);
    }

    public function test_can_delete_enrollment(): void
    {
        $enrollment = $this->createEnrollment();

        $response = $this->delete(route('enrollment.destroy', $enrollment->id));

        $response->assertRedirect(route('enrollment.index'));
        $this->assertSoftDeleted('enrollments', [
            'id' => $enrollment->id,
        ]);
    }

    public function test_normalizes_and_validates_bi_phone_prevents_duplicates_and_allows_legacy_update(): void
    {
        $course = $this->createCourse();

        // 1. BI e telefone inválidos são rejeitados
        $this->post(route('enrollment.store'), [
            'name' => 'Teste Inválido',
            'number_of_identify' => 'BI-INVALIDO',
            'email' => 'invalido@example.com',
            'phone' => '12345',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertSessionHasErrors(['number_of_identify', 'phone']);

        // 2. BI minúsculo com espaços e telefone com +244 e espaços são normalizados antes de gravar
        $this->post(route('enrollment.store'), [
            'name' => 'Joana Normalizada',
            'number_of_identify' => ' 007654321 la 045 ',
            'email' => 'joana@example.com',
            'phone' => '+244 923-456 789',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        $this->assertDatabaseHas('enrollments', [
            'email' => 'joana@example.com',
            'number_of_identify' => '007654321LA045',
            'phone' => '+244923456789',
            'gender' => 'Feminino',
        ]);

        // 3. Mesmo BI no mesmo curso (inscrição activa) é bloqueado
        $this->post(route('enrollment.store'), [
            'name' => 'Joana Duplicada',
            'number_of_identify' => '007654321LA045',
            'email' => 'joana2@example.com',
            'phone' => '924111222',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Tarde',
        ])->assertSessionHasErrors('number_of_identify');

        // 4. Registo legado com BI fora do padrão continua editável quando BI/telefone não mudam
        $legacy = Enrollment::create([
            'name' => 'Legado Antigo',
            'email' => 'legado@example.com',
            'phone' => '00000',
            'number_of_identify' => 'OLD-123',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $course->id,
        ]);

        $this->put(route('enrollment.update', $legacy->id), [
            'name' => 'Legado Editado',
            'number_of_identify' => 'OLD-123',
            'email' => 'legado@example.com',
            'phone' => '00000',
            'course_id' => $course->id,
            'shift' => 'Tarde',
            'status' => 'Pendente',
        ])->assertRedirect(route('enrollment.index'));

        $this->assertDatabaseHas('enrollments', [
            'id' => $legacy->id,
            'name' => 'Legado Editado',
            'shift' => 'Tarde',
        ]);
    }

    public function test_course_fee_snapshot_is_immune_to_price_changes_and_only_admin_can_change_fee_or_discount(): void
    {
        $course = $this->createCourse(); // 20.000 Kz
        $admin = User::factory()->admin()->create(['email' => 'admin-fee@academia.ao']);
        $editor = User::factory()->editor()->create(['email' => 'editor-fee@academia.ao']);

        // Inscrição regista snapshot de 20.000 Kz
        $this->actingAs($editor)->post(route('enrollment.store'), [
            'name' => 'Carlos Snapshot',
            'number_of_identify' => '001234567LA045',
            'email' => 'carlos.snap@example.com',
            'phone' => '923111222',
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        $enrollment = Enrollment::where('email', 'carlos.snap@example.com')->firstOrFail();

        // Alteração posterior do preço do curso para 35.000 Kz NÃO afecta a inscrição antiga
        $course->update(['value' => 35000.00]);
        $enrollment->refresh()->load('course');
        $this->assertSame(20000.0, $enrollment->effectiveCourseFee());
        $this->assertSame(20000.0, $enrollment->remainingBalance());

        // Editor não pode alterar desconto nem valor contratado
        $this->actingAs($editor)->put(route('enrollment.update', $enrollment->id), [
            'name' => $enrollment->name,
            'number_of_identify' => $enrollment->number_of_identify,
            'email' => $enrollment->email,
            'phone' => $enrollment->phone,
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'discount_amount' => 5000.00,
        ])->assertSessionHasErrors('discount_amount');

        // Admin não pode aplicar desconto superior ao valor contratado
        $this->actingAs($admin)->put(route('enrollment.update', $enrollment->id), [
            'name' => $enrollment->name,
            'number_of_identify' => $enrollment->number_of_identify,
            'email' => $enrollment->email,
            'phone' => $enrollment->phone,
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'course_fee' => 20000.00,
            'discount_amount' => 25000.00,
        ])->assertSessionHasErrors('discount_amount');

        // Admin aplica desconto válido de 5.000 Kz -> regista auditoria (fee_updated_by / fee_updated_at)
        $this->actingAs($admin)->put(route('enrollment.update', $enrollment->id), [
            'name' => $enrollment->name,
            'number_of_identify' => $enrollment->number_of_identify,
            'email' => $enrollment->email,
            'phone' => $enrollment->phone,
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'course_fee' => 20000.00,
            'discount_amount' => 5000.00,
            'discount_reason' => 'Bolsa parcial institucional',
        ])->assertRedirect(route('enrollment.index'));

        $enrollment->refresh();
        $this->assertSame(15000.0, $enrollment->netCourseFee());
        $this->assertSame($admin->id, $enrollment->fee_updated_by);
        $this->assertNotNull($enrollment->fee_updated_at);
    }

    public function test_admin_store_sends_enrollment_confirmation_email(): void
    {
        Mail::fake();
        $course = $this->createCourse();

        $this->post(route('enrollment.store'), [
            'name' => 'Sofia Almeida',
            'number_of_identify' => '001234999LA045',
            'email' => 'sofia.almeida@example.com',
            'phone' => '923888999',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        Mail::assertSent(EnrollmentConfirmationMail::class, function (EnrollmentConfirmationMail $mail): bool {
            return $mail->hasTo('sofia.almeida@example.com')
                && $mail->enrollment->name === 'Sofia Almeida';
        });
    }

    public function test_create_and_edit_enrollment_pages_render_document_type_selector(): void
    {
        $enrollment = $this->createEnrollment();

        $createResponse = $this->get(route('enrollment.create'));
        $createResponse->assertOk()
            ->assertSee('name="document_type"', false)
            ->assertSee('Bilhete de Identidade (BI)')
            ->assertSee('Passaporte')
            ->assertSee('Cartão de Residência')
            ->assertSee('Cédula Pessoal')
            ->assertSee('Carta de Condução');

        $editResponse = $this->get(route('enrollment.edit', $enrollment->id));
        $editResponse->assertOk()
            ->assertSee('name="document_type"', false)
            ->assertSee('Passaporte')
            ->assertSee('Carta de Condução');
    }

    public function test_can_store_and_update_enrollment_with_different_document_types(): void
    {
        $course = $this->createCourse();

        $documents = [
            IdentityDocument::TYPE_PASSPORT => ' n1234567 ',
            IdentityDocument::TYPE_RESIDENCE_CARD => 'cr00123456',
            IdentityDocument::TYPE_PERSONAL_CERTIFICATE => 'cp123456/2024',
            IdentityDocument::TYPE_DRIVER_LICENSE => 'cc12345678',
        ];

        foreach ($documents as $type => $rawNumber) {
            $expectedNumber = IdentityDocument::normalizeNumber($rawNumber);

            $this->post(route('enrollment.store'), [
                'name' => "Candidato {$type}",
                'document_type' => $type,
                'number_of_identify' => $rawNumber,
                'email' => "{$type}@example.com",
                'phone' => '923111222',
                'gender' => 'Masculino',
                'course_id' => $course->id,
                'shift' => 'Manhã',
            ])->assertRedirect(route('enrollment.index'));

            $this->assertDatabaseHas('enrollments', [
                'email' => "{$type}@example.com",
                'document_type' => $type,
                'number_of_identify' => $expectedNumber,
            ]);
        }

        $passportEnrollment = Enrollment::where('email', 'passaporte@example.com')->firstOrFail();

        $this->get(route('enrollment.show', $passportEnrollment->id))
            ->assertOk()
            ->assertSee('Passaporte')
            ->assertSee('N1234567');

        // Rejeita tipo de documento inválido
        $this->post(route('enrollment.store'), [
            'name' => 'Tipo Inválido',
            'document_type' => 'inexistente',
            'number_of_identify' => 'N9999999',
            'email' => 'tipo.invalido@example.com',
            'phone' => '923111222',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Tarde',
        ])->assertSessionHasErrors('document_type');

        // Rejeita número incompatível com o tipo escolhido (ex.: mudar para BI mantendo número de passaporte)
        $this->put(route('enrollment.update', $passportEnrollment->id), [
            'name' => $passportEnrollment->name,
            'document_type' => IdentityDocument::TYPE_BI,
            'number_of_identify' => 'N1234567',
            'email' => $passportEnrollment->email,
            'phone' => $passportEnrollment->phone,
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'status' => 'Pendente',
        ])->assertSessionHasErrors('number_of_identify');

        // Actualiza correctamente tipo e número para Carta de Condução
        $this->put(route('enrollment.update', $passportEnrollment->id), [
            'name' => $passportEnrollment->name,
            'document_type' => IdentityDocument::TYPE_DRIVER_LICENSE,
            'number_of_identify' => 'CC99887766',
            'email' => $passportEnrollment->email,
            'phone' => $passportEnrollment->phone,
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
            'status' => 'Pendente',
        ])->assertRedirect(route('enrollment.index'));

        $this->assertDatabaseHas('enrollments', [
            'id' => $passportEnrollment->id,
            'document_type' => IdentityDocument::TYPE_DRIVER_LICENSE,
            'number_of_identify' => 'CC99887766',
        ]);
    }
}
