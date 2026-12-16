<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    /**
     * @return array{Course, Course}
     */
    private function seedReportData(): array
    {
        $webCourse = Course::create([
            'name' => 'Desenvolvimento Web',
            'description' => 'Fullstack',
            'duration' => 80,
            'status' => true,
            'value' => 50000.00,
        ]);

        $excelCourse = Course::create([
            'name' => 'Excel Avançado',
            'description' => 'Análise de dados',
            'duration' => 30,
            'status' => true,
            'value' => 20000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'João Paulo',
            'number_of_identify' => '003344556LA042',
            'email' => 'joao@example.com',
            'gender' => 'Masculino',
            'specialization' => 'TI',
            'phone' => '923888999',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 12,
            'capacity' => 30,
            'description' => 'Laboratório Central',
        ]);

        $webRoom = Room::create([
            'name' => 'Turma Web A',
            'course_id' => $webCourse->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 30,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '11:00',
            'days_of_week' => ['Segunda-feira', 'Quarta-feira'],
        ]);

        $excelRoom = Room::create([
            'name' => 'Turma Excel A',
            'course_id' => $excelCourse->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 30,
            'status' => 'Aberta',
            'shift' => 'Tarde',
            'start_time' => '14:00',
            'end_time' => '17:00',
            'days_of_week' => ['Terça-feira', 'Quinta-feira'],
        ]);

        // 2 inscrições em Web: 1 confirmada (paga) + 1 pendente de pagamento
        $e1 = Enrollment::create([
            'name' => 'Formando Web 1',
            'email' => 'web1@example.com',
            'phone' => '924000001',
            'number_of_identify' => '001111111LA045',
            'gender' => 'Masculino',
            'shift' => 'Manhã',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $webCourse->id,
        ]);

        $e2 = Enrollment::create([
            'name' => 'Formando Web 2',
            'email' => 'web2@example.com',
            'phone' => '924000002',
            'number_of_identify' => '002222222LA045',
            'gender' => 'Feminino',
            'shift' => 'Manhã',
            'status' => 'Pendente',
            'date' => now(),
            'course_id' => $webCourse->id,
        ]);

        $r1 = Registration::create([
            'enrollment_id' => $e1->id,
            'room_id' => $webRoom->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-20',
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);

        Registration::create([
            'enrollment_id' => $e2->id,
            'room_id' => $webRoom->id,
            'academic_year' => '2026',
            'registration_date' => '2026-11-21',
            'status' => Registration::STATUS_PENDING,
        ]);

        Payment::create([
            'invoice_number' => 'FT-2026-0001',
            'reference' => 'REC-20261120-0001',
            'enrollment_id' => $e1->id,
            'registration_id' => $r1->id,
            'amount' => 50000.00,
            'payment_method' => 'Multicaixa Express',
            'payment_date' => '2026-11-20',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        // 1 inscrição em Excel confirmada em 2027
        $e3 = Enrollment::create([
            'name' => 'Formando Excel 1',
            'email' => 'excel1@example.com',
            'phone' => '924000003',
            'number_of_identify' => '003333333LA045',
            'gender' => 'Feminino',
            'shift' => 'Tarde',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $excelCourse->id,
        ]);

        $r3 = Registration::create([
            'enrollment_id' => $e3->id,
            'room_id' => $excelRoom->id,
            'academic_year' => '2027',
            'registration_date' => '2026-11-22',
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);

        Payment::create([
            'invoice_number' => 'FT-2026-0002',
            'reference' => 'REC-20261122-0002',
            'enrollment_id' => $e3->id,
            'registration_id' => $r3->id,
            'amount' => 20000.00,
            'payment_method' => 'TPA / Cartão',
            'payment_date' => '2026-11-22',
            'paid_at' => now(),
            'status' => Payment::STATUS_CONFIRMED,
        ]);

        return [$webCourse, $excelCourse];
    }

    public function test_course_adoption_report_computes_real_enrollments_confirmations_conversion_and_revenue(): void
    {
        $this->seedReportData();

        $response = $this->get(route('report.courseAdoption'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.report.course-adoption.index');
        $response->assertViewHas('totals', function (array $totals): bool {
            return $totals['enrollments_count'] === 3
                && $totals['confirmed_registrations'] === 2
                && $totals['pending_registrations'] === 1
                && (float) $totals['confirmed_revenue'] === 70000.0;
        });
        $response->assertSee('Desenvolvimento Web');
        $response->assertSee('Excel Avançado');
    }

    public function test_course_adoption_report_filters_by_course_and_academic_year(): void
    {
        [$webCourse] = $this->seedReportData();

        $response = $this->get(route('report.courseAdoption', [
            'course_id' => $webCourse->id,
            'academic_year' => '2026',
        ]));

        $response->assertStatus(200);
        $response->assertViewHas('totals', function (array $totals): bool {
            return $totals['enrollments_count'] === 2
                && $totals['confirmed_registrations'] === 1
                && $totals['pending_registrations'] === 1
                && (float) $totals['confirmed_revenue'] === 50000.0;
        });
    }

    public function test_can_print_and_export_course_adoption_report_csv(): void
    {
        $this->seedReportData();

        $this->get(route('report.courseAdoption.print'))
            ->assertStatus(200)
            ->assertViewIs('admin.report.course-adoption.print')
            ->assertSee('Relatório de Matrículas e Adesão aos Cursos');

        $csvResponse = $this->get(route('report.courseAdoption.export'));
        $csvResponse->assertStatus(200);
        $csvContent = $csvResponse->streamedContent();

        $this->assertStringContainsString('Desenvolvimento Web', $csvContent);
        $this->assertStringContainsString('Excel Avançado', $csvContent);
        $this->assertStringContainsString('TOTAL GERAL', $csvContent);
        $this->assertStringContainsString('Homens (%)', $csvContent);
        $this->assertStringContainsString('Mulheres (%)', $csvContent);
    }

    public function test_course_adoption_report_computes_and_filters_gender_rates(): void
    {
        $this->seedReportData();

        // 1 Homem (33.3%) e 2 Mulheres (66.7%)
        $this->get(route('report.courseAdoption'))
            ->assertStatus(200)
            ->assertViewHas('genderStats', function (array $stats): bool {
                return $stats['male_count'] === 1
                    && $stats['female_count'] === 2
                    && $stats['male_percentage'] === 33.3
                    && $stats['female_percentage'] === 66.7;
            });

        // Filtro por Feminino retorna apenas 2 inscrições
        $this->get(route('report.courseAdoption', ['gender' => 'Feminino']))
            ->assertStatus(200)
            ->assertViewHas('totals', fn (array $totals): bool => $totals['enrollments_count'] === 2 && $totals['female_count'] === 2 && $totals['male_count'] === 0);
    }
}
