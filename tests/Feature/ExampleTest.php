<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertStatus(200);
        $this->get(route('dashboard.index'))->assertRedirect(route('login'));

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard.index'));

        $response->assertStatus(200);
    }

    public function test_app_uses_angola_timezone_prevents_lazy_loading_and_seeds_loginable_admin(): void
    {
        $this->assertSame('Africa/Luanda', config('app.timezone'));
        $this->assertTrue(Model::preventsLazyLoading());

        $this->seed(DatabaseSeeder::class);

        $adminEmail = (string) env('ADMIN_EMAIL', 'admin@academia.ao');
        $adminPassword = (string) env('ADMIN_PASSWORD', 'Academia@2026');

        $this->post(route('login.store'), [
            'email' => $adminEmail,
            'password' => $adminPassword,
        ])->assertRedirect(route('dashboard.index'));

        $this->assertAuthenticated();
    }
}
