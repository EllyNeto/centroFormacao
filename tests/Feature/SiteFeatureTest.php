<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Mail\EnrollmentConfirmationMail;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\IdentityDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para o Site Público Institucional e Inscrição Online.
 */
class SiteFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_pages_are_accessible_without_authentication(): void
    {
        $course = Course::create([
            'name' => 'Informática na Óptica do Utilizador',
            'description' => 'Curso prático de produtividade.',
            'duration' => 40,
            'status' => true,
            'value' => 25000.00,
        ]);

        $this->get(route('site.home'))
            ->assertStatus(200)
            ->assertSee('Centro de Formação')
            ->assertDontSee('data-enrollment-form')
            ->assertDontSee('data-lookup-form')
            ->assertDontSee(route('login'))
            ->assertDontSee('Área Administrativa');
        $this->get(route('site.about'))->assertStatus(200)->assertSee('Sobre Nós');
        $this->get(route('site.courses.index'))->assertStatus(200)->assertSee($course->name);
        $this->get(route('site.teachers.index'))->assertStatus(200)->assertSee('Formadores');
        $this->get(route('site.enrollment.create'))->assertStatus(200)->assertSee('Inscrição Online');
        $this->get(route('site.consult.index'))->assertStatus(200)->assertSee('Consultar Inscrição');
        $this->get(route('site.contact.index'))->assertStatus(200)->assertSee('Fale');
    }

    public function test_visitor_can_submit_public_enrollment_and_receive_confirmation_email(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Contabilidade Geral',
            'description' => 'Princípios contabilísticos.',
            'duration' => 60,
            'status' => true,
            'value' => 35000.00,
        ]);

        $response = $this->post(route('site.enrollment.store'), [
            'name' => 'Paulo Fernandes',
            'number_of_identify' => '009876543LA045',
            'email' => 'paulo.fernandes@example.com',
            'phone' => '923555666',
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Tarde',
        ]);

        $response->assertRedirect(route('site.enrollment.confirmation'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('enrollments', [
            'name' => 'Paulo Fernandes',
            'email' => 'paulo.fernandes@example.com',
            'number_of_identify' => '009876543LA045',
            'course_id' => $course->id,
            'status' => 'Pendente',
        ]);

        Mail::assertSent(EnrollmentConfirmationMail::class, function (EnrollmentConfirmationMail $mail): bool {
            return $mail->hasTo('paulo.fernandes@example.com');
        });

        $this->get(route('site.enrollment.confirmation'))
            ->assertStatus(200)
            ->assertSee('Paulo Fernandes')
            ->assertSee('Contabilidade Geral');
    }

    public function test_visitor_can_send_contact_message_by_email(): void
    {
        Mail::fake();
        config()->set('mail.contact_address', 'secretaria@academia.ao');

        $response = $this->post(route('site.contact.send'), [
            'name' => 'Helena Baptista',
            'email' => 'helena@example.com',
            'phone' => '924777888',
            'subject' => 'Informações sobre propinas',
            'message' => 'Boa tarde, gostaria de confirmar os documentos necessários para matrícula.',
        ]);

        $response->assertRedirect(route('site.contact.index'))
            ->assertSessionHas('success');

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail): bool {
            return $mail->hasTo('secretaria@academia.ao')
                && $mail->hasReplyTo('helena@example.com');
        });
    }

    public function test_visitor_can_lookup_enrollment_status_with_code_or_identity_number(): void
    {
        $course = Course::create([
            'name' => 'Gestão de Recursos Humanos',
            'description' => 'Curso prático de gestão.',
            'duration' => 50,
            'status' => true,
            'value' => 40000.00,
        ]);

        $enrollment = Enrollment::create([
            'name' => 'Domingos Mateus',
            'email' => 'domingos@example.com',
            'phone' => '923444555',
            'number_of_identify' => '001234567LA045',
            'gender' => 'Masculino',
            'course_id' => $course->id,
            'shift' => 'Noite',
            'status' => 'Pendente',
            'date' => now(),
            'course_fee' => $course->value,
            'discount_amount' => 0,
        ]);

        // Consulta pelo código oficial da inscrição
        $this->postJson(route('site.enrollment.lookup'), [
            'query' => $enrollment->formattedCode(),
        ])
            ->assertStatus(200)
            ->assertJsonPath('enrollment.code', $enrollment->formattedCode())
            ->assertJsonPath('enrollment.name', 'Domingos Mateus')
            ->assertJsonPath('enrollment.course_name', 'Gestão de Recursos Humanos')
            ->assertJsonPath('enrollment.status', 'Pendente');

        // Consulta pelo número do BI
        $this->postJson(route('site.enrollment.lookup'), [
            'query' => '001234567LA045',
        ])
            ->assertStatus(200)
            ->assertJsonPath('enrollments.0.code', $enrollment->formattedCode())
            ->assertJsonPath('enrollments.0.name', 'Domingos Mateus');

        // BI inexistente devolve 404
        $this->postJson(route('site.enrollment.lookup'), [
            'query' => '009999999LA045',
        ])->assertStatus(404);

        // Consulta via formulário tradicional redirecciona com alerta de sucesso e resultados
        $this->post(route('site.enrollment.lookup'), [
            'query' => $enrollment->formattedCode(),
        ])
            ->assertRedirect(route('site.consult.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('consult_results');

        // Consulta inexistente via formulário redirecciona com alerta de erro
        $this->post(route('site.enrollment.lookup'), [
            'query' => '009999999LA045',
        ])
            ->assertRedirect(route('site.consult.index'))
            ->assertSessionHas('error');

        // Formato inválido devolve 422
        $this->postJson(route('site.enrollment.lookup'), [
            'query' => 'TEXTO-INVALIDO',
        ])->assertStatus(422);
    }

    public function test_visitor_sending_contact_from_landing_page_redirects_back_to_contact_section(): void
    {
        Mail::fake();
        config()->set('mail.contact_address', 'secretaria@academia.ao');

        $response = $this->post(route('site.contact.send'), [
            'source' => 'home',
            'name' => 'Carla Mendes',
            'email' => 'carla@example.com',
            'phone' => '923111222',
            'subject' => 'Horário de turmas',
            'message' => 'Gostaria de saber a data de início da próxima turma nocturna.',
        ]);

        $response->assertRedirect(route('site.home').'#contactos')
            ->assertSessionHas('contact_success');
    }

    public function test_public_course_catalog_renders_and_filters_courses_by_area(): void
    {
        $techCourse = Course::create([
            'name' => 'Programação Web com Laravel',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Desenvolvimento de aplicações web.',
            'duration' => 80,
            'status' => true,
            'value' => 50000.00,
        ]);

        $adminCourse = Course::create([
            'name' => 'Contabilidade e Finanças',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Gestão financeira empresarial.',
            'duration' => 60,
            'status' => true,
            'value' => 45000.00,
        ]);

        $otherCourse = Course::create([
            'name' => 'Inglês para Negócios',
            'area' => Course::AREA_OTHER,
            'description' => 'Comunicação em língua inglesa.',
            'duration' => 40,
            'status' => true,
            'value' => 30000.00,
        ]);

        // Página inicial apresenta os botões de filtro por área e os atributos data-area nos cartões
        $this->get(route('site.home'))
            ->assertStatus(200)
            ->assertSee('data-area-filter="all"', false)
            ->assertSee('data-area-filter="tecnologia"', false)
            ->assertSee('data-area-filter="administracao"', false)
            ->assertSee('data-area-filter="diversos"', false)
            ->assertSee('data-area="tecnologia"', false)
            ->assertSee('data-area="administracao"', false)
            ->assertSee('data-area="diversos"', false);

        // Catálogo público filtra correctamente por cada área via query string
        $this->get(route('site.courses.index', ['area' => Course::AREA_TECHNOLOGY]))
            ->assertStatus(200)
            ->assertSee($techCourse->name)
            ->assertDontSee($adminCourse->name)
            ->assertDontSee($otherCourse->name);

        $this->get(route('site.courses.index', ['area' => Course::AREA_ADMINISTRATION]))
            ->assertStatus(200)
            ->assertSee($adminCourse->name)
            ->assertDontSee($techCourse->name)
            ->assertDontSee($otherCourse->name);

        $this->get(route('site.courses.index', ['area' => Course::AREA_OTHER]))
            ->assertStatus(200)
            ->assertSee($otherCourse->name)
            ->assertDontSee($techCourse->name)
            ->assertDontSee($adminCourse->name);
    }

    public function test_visitor_can_submit_public_enrollment_with_selected_document_type_and_lookup_by_it(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Cibersegurança Aplicada',
            'description' => 'Segurança de redes e sistemas.',
            'duration' => 30,
            'status' => true,
            'value' => 45000.00,
        ]);

        $this->get(route('site.enrollment.create'))
            ->assertOk()
            ->assertSee('name="document_type"', false)
            ->assertSee('Bilhete de Identidade (BI)')
            ->assertSee('Passaporte')
            ->assertSee('Cartão de Residência')
            ->assertSee('Cédula Pessoal')
            ->assertSee('Carta de Condução');

        $this->post(route('site.enrollment.store'), [
            'name' => 'Mariana Passaporte',
            'document_type' => IdentityDocument::TYPE_PASSPORT,
            'number_of_identify' => ' n7654321 ',
            'email' => 'mariana.passaporte@example.com',
            'phone' => '923666777',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('site.enrollment.confirmation'));

        $this->assertDatabaseHas('enrollments', [
            'name' => 'Mariana Passaporte',
            'document_type' => IdentityDocument::TYPE_PASSPORT,
            'number_of_identify' => 'N7654321',
        ]);

        $this->get(route('site.enrollment.confirmation'))
            ->assertOk()
            ->assertSee('Passaporte')
            ->assertSee('N7654321');

        // Consulta pública aceita o número de passaporte submetido
        $this->postJson(route('site.enrollment.lookup'), [
            'query' => 'N7654321',
        ])
            ->assertOk()
            ->assertJsonPath('enrollments.0.name', 'Mariana Passaporte');

        // Rejeita tipo inválido na inscrição pública
        $this->post(route('site.enrollment.store'), [
            'name' => 'Mariana Inválida',
            'document_type' => 'invalido',
            'number_of_identify' => 'N7654322',
            'email' => 'mariana.invalida@example.com',
            'phone' => '923666888',
            'gender' => 'Feminino',
            'course_id' => $course->id,
            'shift' => 'Tarde',
        ])->assertSessionHasErrors('document_type');
    }
}
