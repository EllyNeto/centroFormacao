<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Mail\EnrollmentConfirmationMail;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para o Site Público Institucional e Pré-Inscrição Online.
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
            ->assertDontSee(route('login'))
            ->assertDontSee('Área Administrativa');
        $this->get(route('site.about'))->assertStatus(200)->assertSee('Sobre Nós');
        $this->get(route('site.courses.index'))->assertStatus(200)->assertSee($course->name);
        $this->get(route('site.courses.show', $course))->assertStatus(200)->assertSee($course->name);
        $this->get(route('site.teachers.index'))->assertStatus(200)->assertSee('Formadores');
        $this->get(route('site.enrollment.create'))->assertStatus(200)->assertSee('Pré-Inscrição Online');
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

        $response->assertRedirect(route('site.enrollment.confirmation'));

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
}
