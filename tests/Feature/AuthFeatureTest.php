<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Testes de Funcionalidade para Autenticação, Acesso Restrito e Recuperação de Palavra-passe.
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

    public function test_login_page_shows_password_recovery_without_public_signup_or_access_request(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertViewIs('auth.login')
            ->assertSee('Login')
            ->assertSee('Esqueceu a palavra-passe?')
            ->assertSee(route('password.request'))
            ->assertDontSee('Solicitar acesso')
            ->assertDontSee('Criar conta')
            ->assertDontSee('Criar Conta')
            ->assertDontSee('Register');
    }

    public function test_public_registration_and_access_request_endpoints_are_disabled(): void
    {
        $this->get('/registar')->assertStatus(404);
        $this->get('/register')->assertStatus(404);
        $this->get('/solicitar-acesso')->assertStatus(404);
        $this->post('/solicitar-acesso', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
        ])->assertStatus(404);
        $this->post('/registar', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
            'password' => 'Segura@2026',
            'password_confirmation' => 'Segura@2026',
        ])->assertStatus(404);

        $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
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

    public function test_guest_can_request_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'recuperar@academia.ao',
        ]);

        $this->get(route('password.request'))
            ->assertStatus(200)
            ->assertViewIs('auth.forgot-password')
            ->assertSee('Recuperar Palavra-passe');

        $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'recuperar@academia.ao',
            ])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_guest_can_reset_password_with_valid_token_and_login(): void
    {
        $user = User::factory()->create([
            'email' => 'redefinir@academia.ao',
            'password' => 'Antiga@2026',
        ]);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertStatus(200)
            ->assertViewIs('auth.reset-password')
            ->assertSee('Nova Palavra-passe');

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NovaSenha@2026',
            'password_confirmation' => 'NovaSenha@2026',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('NovaSenha@2026', $user->password));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'NovaSenha@2026',
        ])->assertRedirect(route('dashboard.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_rejects_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'token-invalido@academia.ao',
            'password' => 'Original@2026',
        ]);

        $this->from(route('password.reset', ['token' => 'invalido']))
            ->post(route('password.update'), [
                'token' => 'invalido',
                'email' => $user->email,
                'password' => 'NovaSenha@2026',
                'password_confirmation' => 'NovaSenha@2026',
            ])
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Original@2026', $user->fresh()->password));
    }

    public function test_authenticated_user_is_redirected_away_from_guest_auth_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('login'))->assertRedirect();
        $this->actingAs($user)->get(route('password.request'))->assertRedirect();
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
