<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para Autenticação, Acesso Restrito e Solicitação de Acesso ao Administrador.
 */
class AuthFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_protected_routes(): void
    {
        $this->get(route('dashboard.index'))->assertRedirect(route('login'));
        $this->get(route('course.index'))->assertRedirect(route('login'));
        $this->get(route('payment.index'))->assertRedirect(route('login'));
    }

    public function test_login_page_shows_link_to_request_access_without_public_signup(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertViewIs('auth.login')
            ->assertSee('Bem-vindo de volta')
            ->assertSee('Solicitar acesso ao administrador')
            ->assertSee(route('access-request.create'))
            ->assertDontSee('Criar conta')
            ->assertDontSee('Criar Conta');
    }

    public function test_public_registration_endpoints_are_disabled(): void
    {
        $this->get('/registar')->assertStatus(404);
        $this->get('/register')->assertStatus(404);
        $this->post('/registar', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
            'password' => 'Segura@2026',
            'password_confirmation' => 'Segura@2026',
        ])->assertStatus(404);

        $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
    }

    public function test_guest_can_view_and_submit_access_request_with_email(): void
    {
        $this->get(route('access-request.create'))
            ->assertStatus(200)
            ->assertViewIs('auth.request-access')
            ->assertSee('Solicitar acesso');

        $response = $this->post(route('access-request.store'), [
            'name' => 'Ana Paula Silva',
            'email' => 'Ana.Paula@Academia.ao',
            'department_or_role' => 'Secretaria',
            'message' => 'Necessito de acesso para gerir inscrições e matrículas.',
        ]);

        $response->assertRedirect(route('access-request.create'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('access_requests', [
            'name' => 'Ana Paula Silva',
            'email' => 'ana.paula@academia.ao',
            'department_or_role' => 'Secretaria',
            'status' => AccessRequest::STATUS_PENDING,
        ]);
    }

    public function test_access_request_rejects_duplicate_pending_email_and_existing_user_email(): void
    {
        User::factory()->create(['email' => 'activo@academia.ao']);
        AccessRequest::create([
            'name' => 'Pedro João',
            'email' => 'pendente@academia.ao',
            'status' => AccessRequest::STATUS_PENDING,
        ]);

        $this->post(route('access-request.store'), [
            'name' => 'Utilizador Activo',
            'email' => 'activo@academia.ao',
        ])->assertSessionHasErrors('email');

        $this->post(route('access-request.store'), [
            'name' => 'Pedro Repetido',
            'email' => 'pendente@academia.ao',
        ])->assertSessionHasErrors('email');
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'secretaria@academia.ao',
            'password' => 'Academia@2026',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'secretaria@academia.ao',
            'password' => 'Academia@2026',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('dashboard.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'secretaria@academia.ao',
            'password' => 'Academia@2026',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'secretaria@academia.ao',
            'password' => 'PalavraErrada',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_guest_auth_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect();
        $this->actingAs($user)->get(route('access-request.create'))->assertRedirect();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get(route('dashboard.index'))->assertRedirect(route('login'));
    }
}
