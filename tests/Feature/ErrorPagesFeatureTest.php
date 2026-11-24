<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_page_renders_academia_error_layout(): void
    {
        $response = $this->get('/rota-inexistente-academia');

        $response->assertNotFound();
        $response->assertSee('Erro 404');
        $response->assertSee('Página não encontrada');
        $response->assertSee('Academia');
    }

    public function test_403_page_renders_academia_error_layout_with_current_role(): void
    {
        $viewer = User::factory()->viewer()->create();

        $response = $this->actingAs($viewer)->get(route('user.index'));

        $response->assertForbidden();
        $response->assertSee('Erro 403');
        $response->assertSee('Acesso restrito');
        $response->assertSee('Visualizador');
    }

    public function test_all_custom_error_views_compile_without_errors(): void
    {
        foreach (['401', '403', '404', '419', '429', '500', '503'] as $code) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString("Erro {$code}", $html);
            $this->assertStringContainsString('cf-error-card', $html);
            $this->assertStringContainsString('Academia', $html);
        }
    }
}
