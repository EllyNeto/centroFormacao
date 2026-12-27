<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para Pesquisa de Finalistas, Impressão de Certificado
 * com QR Code de Comprovação e Aba da Assinatura Digital do Director.
 */
class GraduateCertificateFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Cria um cenário consistente de curso, sala, formador, turma e matrícula.
     *
     * @return array{registration: Registration, enrollment: Enrollment, room: Room, course: Course}
     */
    private function createStudentScenario(
        string $roomStatus = 'Concluída',
        string $registrationStatus = Registration::STATUS_ACTIVE,
        string $studentName = 'Ana Paula Manuel',
        string $documentNumber = '008100101LA041',
        string $studentNumber = 'EST-2026-0001',
    ): array {
        $course = Course::factory()->create([
            'name' => 'Informática na Óptica do Utilizador',
            'duration' => 4,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 25000.00,
        ]);

        $classroom = Classroom::factory()->create([
            'capacity' => 20,
        ]);

        $teacher = Teacher::factory()->create([
            'name' => 'Filomena Teresa Mateus',
        ]);

        $room = Room::factory()->create([
            'name' => 'Informática Básica — Manhã 2026',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'status' => $roomStatus,
            'start_date' => '2026-02-01',
            'end_date' => '2026-03-01',
        ]);

        $enrollment = Enrollment::factory()->create([
            'name' => $studentName,
            'number_of_identify' => $documentNumber,
            'course_id' => $course->id,
            'status' => 'Matriculado',
        ]);

        $registration = Registration::factory()->create([
            'enrollment_id' => $enrollment->id,
            'room_id' => $room->id,
            'student_number' => $studentNumber,
            'academic_year' => '2026',
            'status' => $registrationStatus,
            'confirmed_at' => now()->subMonths(2),
        ]);

        return compact('registration', 'enrollment', 'room', 'course');
    }

    public function test_public_graduates_search_page_renders_and_finds_only_completed_graduates(): void
    {
        $graduate = $this->createStudentScenario(
            roomStatus: 'Concluída',
            registrationStatus: Registration::STATUS_ACTIVE,
            studentName: 'Ana Paula Manuel',
            documentNumber: '008100101LA041',
            studentNumber: 'EST-2026-0001',
        );

        $this->createStudentScenario(
            roomStatus: 'Em curso',
            registrationStatus: Registration::STATUS_ACTIVE,
            studentName: 'Daniela Cristina Francisco',
            documentNumber: '008100104LA044',
            studentNumber: 'EST-2026-0002',
        );

        $this->get(route('site.graduates.index'))
            ->assertOk()
            ->assertSee('Pesquisa de Finalistas');

        // Pesquisa AJAX por nome retorna o finalista com links de impressão e verificação
        $response = $this->postJson(route('site.graduates.lookup'), [
            'query' => 'Ana Paula',
        ]);

        $response->assertOk()
            ->assertJsonPath('graduates.0.name', 'Ana Paula Manuel')
            ->assertJsonPath('graduates.0.certificate_code', $graduate['registration']->certificateCode())
            ->assertJsonPath('graduates.0.student_number', 'EST-2026-0001');

        // Pesquisa por código do certificado também encontra o finalista
        $this->postJson(route('site.graduates.lookup'), [
            'query' => $graduate['registration']->certificateCode(),
        ])
            ->assertOk()
            ->assertJsonCount(1, 'graduates')
            ->assertJsonPath('graduates.0.name', 'Ana Paula Manuel');

        // Formando em turma ainda em curso NÃO aparece como finalista
        $this->postJson(route('site.graduates.lookup'), [
            'query' => 'Daniela Cristina',
        ])
            ->assertStatus(404);
    }

    public function test_public_graduates_lookup_validates_minimum_query_length(): void
    {
        $this->postJson(route('site.graduates.lookup'), [
            'query' => 'ab',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['query'])
            ->assertJsonPath('errors.query.0', 'Informe pelo menos 3 caracteres para pesquisar finalistas.');
    }

    public function test_graduate_can_print_certificate_with_qr_code_and_director_digital_signature_tab(): void
    {
        config()->set('certificate.director_name', 'Mateus Sebastião');
        config()->set('certificate.director_title', 'Director-Geral');

        $scenario = $this->createStudentScenario();
        $registration = $scenario['registration'];
        $code = $registration->certificateCode();
        $hash = $registration->certificateVerificationHash();

        $printUrl = route('site.certificates.print', ['code' => $code, 'hash' => $hash]);
        $verifyUrl = route('site.certificates.verify', ['code' => $code, 'hash' => $hash]);

        $this->get($printUrl)
            ->assertOk()
            ->assertSee('Ana Paula Manuel')
            ->assertSee('Informática na Óptica do Utilizador')
            ->assertSee($code)
            ->assertSee('data-certificate-qr', false)
            ->assertSee('<svg xmlns="http://www.w3.org/2000/svg"', false)
            ->assertSee($verifyUrl, false)
            ->assertSee('data-director-signature-tab', false)
            ->assertSee('Assinatura Digital do Director')
            ->assertSee('Mateus Sebastião')
            ->assertSee('Director-Geral')
            ->assertSee('Assinado Digitalmente');
    }

    public function test_public_certificate_print_rejects_invalid_or_missing_hash(): void
    {
        $scenario = $this->createStudentScenario();
        $code = $scenario['registration']->certificateCode();

        $this->get(route('site.certificates.print', ['code' => $code]))
            ->assertForbidden();

        $this->get(route('site.certificates.print', ['code' => $code, 'hash' => 'DEADBEEF00000000']))
            ->assertForbidden();
    }

    public function test_qr_code_verification_endpoint_confirms_authentic_certificate_and_flags_invalid_ones(): void
    {
        $scenario = $this->createStudentScenario();
        $registration = $scenario['registration'];
        $code = $registration->certificateCode();
        $hash = $registration->certificateVerificationHash();

        // URL oficial do QR Code comprova autenticidade
        $this->get(route('site.certificates.verify', ['code' => $code, 'hash' => $hash]))
            ->assertOk()
            ->assertSee('Certificado Autêntico e Válido')
            ->assertSee('Ana Paula Manuel')
            ->assertSee($code)
            ->assertSee($registration->formattedCertificateHash());

        // Hash adulterado é rejeitado claramente como não verificado
        $this->get(route('site.certificates.verify', ['code' => $code, 'hash' => '0000000000000000']))
            ->assertOk()
            ->assertSee('Certificado Não Verificado')
            ->assertDontSee('Certificado Autêntico e Válido');

        // Código inexistente também é assinalado como não verificado
        $this->get(route('site.certificates.verify', ['code' => 'CERT-2026-999999', 'hash' => $hash]))
            ->assertOk()
            ->assertSee('Certificado Não Verificado');
    }

    public function test_admin_can_search_graduates_and_print_certificate_and_viewer_has_read_access(): void
    {
        $viewer = User::factory()->viewer()->create();
        $graduate = $this->createStudentScenario(
            roomStatus: 'Concluída',
            studentName: 'Bruno Miguel Tchissingui',
            documentNumber: '008100102BG042',
            studentNumber: 'EST-2026-0010',
        );
        $ongoing = $this->createStudentScenario(
            roomStatus: 'Em curso',
            studentName: 'Formando Em Curso',
            documentNumber: '008100199LA049',
            studentNumber: 'EST-2026-0099',
        );

        // Utilizador não autenticado é redireccionado para o login
        $this->get(route('graduate.index'))->assertRedirect(route('login'));

        // Utilizador autenticado (incluindo viewer) pesquisa finalistas e vê apenas turmas concluídas
        $this->actingAs($viewer)
            ->get(route('graduate.index', ['search' => 'Bruno']))
            ->assertOk()
            ->assertSee('Bruno Miguel Tchissingui')
            ->assertSee($graduate['registration']->certificateCode())
            ->assertDontSee('Formando Em Curso');

        // Impressão do certificado pelo painel administrativo
        $this->actingAs($viewer)
            ->get(route('graduate.certificate', $graduate['registration']->id))
            ->assertOk()
            ->assertSee('Bruno Miguel Tchissingui')
            ->assertSee('Assinatura Digital do Director')
            ->assertSee('data-certificate-qr', false);

        // Formando cuja turma ainda não foi concluída não gera certificado (404)
        $this->actingAs($viewer)
            ->get(route('graduate.certificate', $ongoing['registration']->id))
            ->assertNotFound();

        // Ficha individual do formando mostra botão de certificado apenas para finalistas
        $this->actingAs($viewer)
            ->get(route('student.show', $graduate['registration']->id))
            ->assertOk()
            ->assertSee('Imprimir Certificado');

        $this->actingAs($viewer)
            ->get(route('student.show', $ongoing['registration']->id))
            ->assertOk()
            ->assertDontSee('Imprimir Certificado');
    }
}
