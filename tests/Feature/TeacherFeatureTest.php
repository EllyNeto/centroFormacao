<?php

namespace Tests\Feature;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherFeatureTest extends TestCase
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

    private function createTeacher(array $overrides = []): Teacher
    {
        return Teacher::create(array_merge([
            'name' => 'Maria dos Santos',
            'number_of_identify' => '000123456LA042',
            'email' => 'maria@example.com',
            'gender' => 'Feminino',
            'specialization' => 'Engenharia de Software',
            'phone' => '923000000',
            'image' => null,
        ], $overrides));
    }

    public function test_can_list_teachers(): void
    {
        $this->createTeacher(['email' => 't1@example.com', 'number_of_identify' => '000111111LA041']);
        $this->createTeacher(['email' => 't2@example.com', 'number_of_identify' => '000222222LA042']);

        $response = $this->get(route('teacher.index'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.teacher.list.index');
        $response->assertViewHas('teachers');
    }

    public function test_can_display_create_teacher_page(): void
    {
        $response = $this->get(route('teacher.create'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.teacher.create.index');
    }

    public function test_can_store_a_new_teacher_with_image(): void
    {
        Storage::fake('public');

        $data = [
            'name' => 'João Silva',
            'number_of_identify' => '000999888LA045',
            'email' => 'joao@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Redes de Computadores',
            'phone' => '924111222',
            'image' => $this->fakePng('teacher.png'),
        ];

        $response = $this->post(route('teacher.store'), $data);

        $response->assertRedirect(route('teacher.index'));
        $this->assertDatabaseHas('teachers', [
            'name' => 'João Silva',
            'number_of_identify' => '000999888LA045',
            'email' => 'joao@example.com',
        ]);

        $teacher = Teacher::where('email', 'joao@example.com')->firstOrFail();
        $this->assertNotNull($teacher->image);
        Storage::disk('public')->assertExists($teacher->image);
    }

    public function test_store_validates_required_unique_and_gender_fields(): void
    {
        $this->createTeacher([
            'number_of_identify' => '000555666LA041',
            'email' => 'existente@example.com',
        ]);

        $response = $this->post(route('teacher.store'), [
            'name' => '',
            'number_of_identify' => '000555666LA041',
            'email' => 'existente@example.com',
            'gender' => 'Outro',
            'specialization' => '',
            'phone' => '',
        ]);

        $response->assertSessionHasErrors([
            'name',
            'number_of_identify',
            'email',
            'gender',
            'specialization',
            'phone',
        ]);
    }

    public function test_can_show_teacher_details(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->get(route('teacher.show', $teacher->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.teacher.details.index');
        $response->assertViewHas('teacher');
    }

    public function test_can_display_edit_teacher_page(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->get(route('teacher.edit', $teacher->id));

        $response->assertStatus(200);
        $response->assertViewIs('admin.teacher.edit.index');
        $response->assertViewHas('teacher');
    }

    public function test_can_update_a_teacher(): void
    {
        Storage::fake('public');

        $teacher = $this->createTeacher();

        $data = [
            'name' => 'Maria dos Santos Actualizada',
            'number_of_identify' => $teacher->number_of_identify,
            'email' => $teacher->email,
            'gender' => 'Feminino',
            'specialization' => 'Ciência de Dados',
            'phone' => '925333444',
            'image' => $this->fakePng('updated.png'),
        ];

        $response = $this->put(route('teacher.update', $teacher->id), $data);

        $response->assertRedirect(route('teacher.index'));
        $this->assertDatabaseHas('teachers', [
            'id' => $teacher->id,
            'name' => 'Maria dos Santos Actualizada',
            'specialization' => 'Ciência de Dados',
            'phone' => '925333444',
        ]);

        $teacher->refresh();
        $this->assertNotNull($teacher->image);
        Storage::disk('public')->assertExists($teacher->image);
    }

    public function test_can_delete_a_teacher(): void
    {
        $teacher = $this->createTeacher();

        $response = $this->delete(route('teacher.destroy', $teacher->id));

        $response->assertRedirect(route('teacher.index'));
        $this->assertSoftDeleted('teachers', [
            'id' => $teacher->id,
        ]);
    }

    public function test_normalizes_bi_and_phone_and_handles_soft_deleted_unique_without_sql_exception(): void
    {
        $this->post(route('teacher.store'), [
            'name' => 'Pedro Normalizado',
            'number_of_identify' => ' 001234567 la 042 ',
            'email' => 'pedro@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Redes',
            'phone' => '+244 923 111 222',
        ])->assertRedirect(route('teacher.index'));

        $teacher = Teacher::where('email', 'pedro@example.com')->firstOrFail();
        $this->assertSame('001234567LA042', $teacher->number_of_identify);
        $this->assertSame('+244923111222', $teacher->phone);

        // Após SoftDelete, tentar recriar com mesmo BI/email devolve erro de validação (sem erro SQL 500)
        $teacher->delete();

        $this->post(route('teacher.store'), [
            'name' => 'Pedro Reenviado',
            'number_of_identify' => '001234567LA042',
            'email' => 'pedro@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Redes',
            'phone' => '923111222',
        ])->assertSessionHasErrors(['number_of_identify', 'email']);
    }
}
