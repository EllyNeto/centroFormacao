<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para Validação de Formulários com Alertas do Laravel.
 *
 * Garante que todos os formulários desactivam a validação nativa do HTML5 (`novalidate`)
 * e apresentam mensagens de erro em Português através do componente de alertas do Laravel.
 */
class FormValidationAlertsFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Lista de formulários de criação do painel administrativo com a respectiva rota GET,
     * rota POST de submissão e mensagem esperada em Português quando submetidos vazios.
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function adminCreateFormProvider(): array
    {
        return [
            'sala' => ['classroom.create', 'classroom.store', 'number_of_classroom', 'Informe o número da sala.'],
            'curso' => ['course.create', 'course.store', 'name', 'Informe o nome do curso.'],
            'formador' => ['teacher.create', 'teacher.store', 'name', 'Informe o nome completo do formador.'],
            'turma' => ['room.create', 'room.store', 'name', 'Informe o nome da turma.'],
            'inscricao' => ['enrollment.create', 'enrollment.store', 'name', 'Informe o nome completo do candidato.'],
            'matricula' => ['registration.create', 'registration.store', 'enrollment_id', 'Seleccione a inscrição do candidato.'],
            'pagamento' => ['payment.create', 'payment.store', 'enrollment_id', 'Seleccione a inscrição do candidato.'],
            'utilizador' => ['user.create', 'user.store', 'name', 'Informe o nome completo do utilizador.'],
        ];
    }

    #[DataProvider('adminCreateFormProvider')]
    public function test_admin_forms_disable_html5_validation_and_render_laravel_error_alerts_when_empty(
        string $formRoute,
        string $submitRoute,
        string $expectedErrorField,
        string $expectedMessage,
    ): void {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // 1. Verifica que o formulário desactiva os balões nativos do HTML5 com `novalidate`.
        $this->actingAs($admin)
            ->get(route($formRoute))
            ->assertStatus(200)
            ->assertSee('novalidate', false);

        // 2. Submete o formulário vazio e segue o redireccionamento para validar o alerta do Laravel.
        $response = $this->actingAs($admin)
            ->from(route($formRoute))
            ->followingRedirects()
            ->post(route($submitRoute), []);

        $response->assertStatus(200)
            ->assertSee('cf-laravel-alert--error', false)
            ->assertSee($expectedMessage);

        // 3. Garante que o erro foi registado especificamente na chave do campo esperado.
        $this->actingAs($admin)
            ->from(route($formRoute))
            ->post(route($submitRoute), [])
            ->assertRedirect(route($formRoute))
            ->assertSessionHasErrors([$expectedErrorField => $expectedMessage]);
    }

    public function test_login_form_disables_html5_validation_and_shows_laravel_errors_when_empty(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('novalidate', false);

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), [])
            ->assertStatus(200)
            ->assertSee('Informe o endereço de email.')
            ->assertSee('Informe a sua palavra-passe.');
    }

    public function test_alerts_blade_component_renders_all_informational_variants(): void
    {
        $types = [
            'note' => 'cf-laravel-alert--note',
            'info' => 'cf-laravel-alert--info',
            'warning' => 'cf-laravel-alert--warning',
            'error' => 'cf-laravel-alert--error',
            'alert' => 'cf-laravel-alert--alert',
            'success' => 'cf-laravel-alert--success',
        ];

        foreach ($types as $type => $expectedClass) {
            $html = Blade::render(
                '<x-alerts :type="$type" :message="$message" />',
                ['type' => $type, 'message' => "Mensagem de teste ({$type})."]
            );

            $this->assertStringContainsString($expectedClass, $html);
            $this->assertStringContainsString("Mensagem de teste ({$type}).", $html);
        }
    }
}
