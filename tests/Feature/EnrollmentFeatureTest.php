<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            'course_id' => $course->id,
            'shift' => 'Manhã',
        ])->assertRedirect(route('enrollment.index'));

        $this->assertDatabaseHas('enrollments', [
            'email' => 'joana@example.com',
            'number_of_identify' => '007654321LA045',
            'phone' => '+244923456789',
        ]);

        // 3. Mesmo BI no mesmo curso (inscrição activa) é bloqueado
        $this->post(route('enrollment.store'), [
            'name' => 'Joana Duplicada',
            'number_of_identify' => '007654321LA045',
            'email' => 'joana2@example.com',
            'phone' => '924111222',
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
}
