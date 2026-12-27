<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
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

class ModuleFiltersAndLocalReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Administrador Principal',
            'email' => 'admin.relatorios@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($this->admin);
    }

    public function test_courses_filters_local_report_and_csv_export(): void
    {
        $techActive = Course::create([
            'name' => 'Desenvolvimento Web Avançado',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Curso prático de Laravel e PHP.',
            'duration' => 8,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 45000.00,
        ]);

        $adminInactive = Course::create([
            'name' => 'Contabilidade Empresarial',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Gestão contabilística completa.',
            'duration' => 3,
            'duration_unit' => Course::DURATION_UNIT_MONTHS,
            'status' => false,
            'value' => 60000.00,
        ]);

        // Listagem com filtros combinados e botão de relatório
        $this->get(route('course.index', [
            'search' => 'Laravel',
            'area' => Course::AREA_TECHNOLOGY,
            'status' => '1',
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
        ]))
            ->assertOk()
            ->assertViewIs('admin.course.list.index')
            ->assertSee($techActive->name)
            ->assertDontSee($adminInactive->name)
            ->assertSee(route('course.report'), false);

        // Relatório A4 respeita os filtros aplicados
        $this->get(route('course.report', ['area' => Course::AREA_ADMINISTRATION, 'status' => '0']))
            ->assertOk()
            ->assertViewIs('admin.course.report.print')
            ->assertSee($adminInactive->name)
            ->assertDontSee($techActive->name);

        // Exportação CSV respeita filtros e inclui BOM UTF-8
        $csvResponse = $this->get(route('course.report.export', ['area' => Course::AREA_TECHNOLOGY]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString($techActive->name, $csvContent);
        $this->assertStringNotContainsString($adminInactive->name, $csvContent);
    }

    public function test_classrooms_filters_local_report_and_csv_export(): void
    {
        $course = Course::create([
            'name' => 'Redes Cisco',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Infra-estrutura de redes.',
            'duration' => 6,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 40000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Carlos Formador',
            'number_of_identify' => '001234567LA041',
            'email' => 'carlos.sala@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Redes',
            'phone' => '923100200',
        ]);

        $occupiedClassroom = Classroom::create([
            'number_of_classroom' => 101,
            'capacity' => 35,
            'description' => 'Laboratório principal de informática',
        ]);

        $freeClassroom = Classroom::create([
            'number_of_classroom' => 205,
            'capacity' => 15,
            'description' => 'Sala pequena de reuniões',
        ]);

        Room::create([
            'name' => 'Turma Redes Manhã',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $occupiedClassroom->id,
            'max_capacity' => 35,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        // Listagem com filtro de capacidade mínima e alocação
        $this->get(route('classroom.index', [
            'search' => 'Laboratório',
            'min_capacity' => 25,
            'occupancy' => 'with_rooms',
        ]))
            ->assertOk()
            ->assertViewIs('admin.classroom.list.index')
            ->assertSee('Sala 101')
            ->assertDontSee('Sala 205')
            ->assertSee(route('classroom.report'), false);

        // Relatório A4 apenas salas sem turmas
        $this->get(route('classroom.report', ['occupancy' => 'without_rooms']))
            ->assertOk()
            ->assertViewIs('admin.classroom.report.print')
            ->assertSee('Sala 205')
            ->assertDontSee('Sala 101');

        // Exportação CSV filtrada
        $csvResponse = $this->get(route('classroom.report.export', ['min_capacity' => 30]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Sala 101', $csvContent);
        $this->assertStringNotContainsString('Sala 205', $csvContent);
    }

    public function test_teachers_filters_local_report_and_csv_export(): void
    {
        $course = Course::create([
            'name' => 'Excel Avançado',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Análise de dados.',
            'duration' => 4,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 25000.00,
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 301,
            'capacity' => 20,
            'description' => 'Sala de formação',
        ]);

        $femaleAllocated = Teacher::create([
            'name' => 'Ana Maria Docente',
            'number_of_identify' => '004455667LA042',
            'email' => 'ana.docente@example.com',
            'gender' => 'Feminino',
            'specialization' => 'Análise de Dados',
            'specialization_2' => 'Excel',
            'phone' => '924111222',
        ]);

        $maleFree = Teacher::create([
            'name' => 'João Paulo Docente',
            'number_of_identify' => '009988776LA043',
            'email' => 'joao.docente@example.com',
            'gender' => 'Masculino',
            'specialization' => 'Contabilidade',
            'phone' => '925333444',
        ]);

        Room::create([
            'name' => 'Turma Excel Tarde',
            'course_id' => $course->id,
            'teacher_id' => $femaleAllocated->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 20,
            'status' => 'Em curso',
            'shift' => 'Tarde',
            'start_time' => '14:00',
            'end_time' => '16:00',
            'days_of_week' => ['Terça-feira'],
        ]);

        // Listagem com filtro por especialização secundária, género e alocação
        $this->get(route('teacher.index', [
            'search' => 'Ana',
            'specialization' => 'Excel',
            'gender' => 'Feminino',
            'allocation' => 'with_rooms',
        ]))
            ->assertOk()
            ->assertViewIs('admin.teacher.list.index')
            ->assertSee($femaleAllocated->name)
            ->assertDontSee($maleFree->name)
            ->assertSee(route('teacher.report'), false);

        // Relatório A4 apenas formadores sem turmas
        $this->get(route('teacher.report', ['allocation' => 'without_rooms']))
            ->assertOk()
            ->assertViewIs('admin.teacher.report.print')
            ->assertSee($maleFree->name)
            ->assertDontSee($femaleAllocated->name);

        // Exportação CSV filtrada por género
        $csvResponse = $this->get(route('teacher.report.export', ['gender' => 'Feminino']));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString($femaleAllocated->name, $csvContent);
        $this->assertStringNotContainsString($maleFree->name, $csvContent);
    }

    public function test_rooms_filters_local_report_and_csv_export(): void
    {
        $courseA = Course::create([
            'name' => 'Programação PHP',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Backend com PHP.',
            'duration' => 8,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 50000.00,
        ]);

        $courseB = Course::create([
            'name' => 'Gestão de Projectos',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Planeamento e controlo.',
            'duration' => 2,
            'duration_unit' => Course::DURATION_UNIT_MONTHS,
            'status' => true,
            'value' => 55000.00,
        ]);

        $teacherA = Teacher::create([
            'name' => 'Formador Alpha',
            'number_of_identify' => '007711223LA041',
            'email' => 'alpha@example.com',
            'gender' => 'Masculino',
            'specialization' => 'PHP',
            'phone' => '923500600',
        ]);

        $teacherB = Teacher::create([
            'name' => 'Formador Beta',
            'number_of_identify' => '008811223LA041',
            'email' => 'beta@example.com',
            'gender' => 'Feminino',
            'specialization' => 'Gestão',
            'phone' => '923500601',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 105,
            'capacity' => 25,
            'description' => 'Sala Polivalente',
        ]);

        $roomA = Room::create([
            'name' => 'Turma PHP 2026-A',
            'course_id' => $courseA->id,
            'teacher_id' => $teacherA->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 25,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        $roomB = Room::create([
            'name' => 'Turma Gestão 2026-B',
            'course_id' => $courseB->id,
            'teacher_id' => $teacherB->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 25,
            'status' => 'Concluída',
            'shift' => 'Noite',
            'start_time' => '18:00',
            'end_time' => '20:00',
            'days_of_week' => ['Quarta-feira'],
        ]);

        // Listagem com novos filtros de pesquisa e formador
        $this->get(route('room.index', [
            'search' => 'PHP',
            'teacher_id' => $teacherA->id,
            'shift' => 'Manhã',
            'status' => 'Aberta',
        ]))
            ->assertOk()
            ->assertViewIs('admin.room.list.index')
            ->assertSee($roomA->name)
            ->assertDontSee($roomB->name)
            ->assertSee(route('room.report'), false);

        // Relatório A4 geral de turmas filtrado
        $this->get(route('room.report', ['status' => 'Concluída']))
            ->assertOk()
            ->assertViewIs('admin.room.report.print')
            ->assertSee($roomB->name)
            ->assertDontSee($roomA->name);

        // Exportação CSV filtrada por curso
        $csvResponse = $this->get(route('room.report.export', ['course_id' => $courseA->id]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString($roomA->name, $csvContent);
        $this->assertStringNotContainsString($roomB->name, $csvContent);
    }

    public function test_students_local_report_and_csv_export_respect_filters_and_viewer_access(): void
    {
        $courseA = Course::create([
            'name' => 'Cibersegurança',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Segurança de redes.',
            'duration' => 6,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 70000.00,
        ]);

        $courseB = Course::create([
            'name' => 'Secretariado Executivo',
            'area' => Course::AREA_ADMINISTRATION,
            'description' => 'Atendimento e gestão.',
            'duration' => 4,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 30000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Docente Geral',
            'number_of_identify' => '003322110LA045',
            'email' => 'docente.geral@example.com',
            'gender' => 'Masculino',
            'specialization' => 'TI',
            'phone' => '923700800',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 110,
            'capacity' => 30,
            'description' => 'Sala Principal',
        ]);

        $roomA = Room::create([
            'name' => 'Turma Ciber 1',
            'course_id' => $courseA->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 30,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        $roomB = Room::create([
            'name' => 'Turma Sec 1',
            'course_id' => $courseB->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 30,
            'status' => 'Aberta',
            'shift' => 'Tarde',
            'start_time' => '14:00',
            'end_time' => '16:00',
            'days_of_week' => ['Terça-feira'],
        ]);

        $enrollmentA = Enrollment::create([
            'name' => 'Formando Ciber',
            'email' => 'ciber.formando@example.com',
            'phone' => '924900100',
            'number_of_identify' => '005511223LA045',
            'gender' => 'Masculino',
            'shift' => 'Manhã',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $courseA->id,
        ]);

        $enrollmentB = Enrollment::create([
            'name' => 'Formanda Secretariado',
            'email' => 'sec.formanda@example.com',
            'phone' => '924900101',
            'number_of_identify' => '005511224LA045',
            'gender' => 'Feminino',
            'shift' => 'Tarde',
            'status' => 'Matriculado',
            'date' => now(),
            'course_id' => $courseB->id,
        ]);

        Registration::create([
            'enrollment_id' => $enrollmentA->id,
            'room_id' => $roomA->id,
            'student_number' => 'EST-2026-0001',
            'academic_year' => '2026',
            'registration_date' => '2026-02-10',
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);

        Registration::create([
            'enrollment_id' => $enrollmentB->id,
            'room_id' => $roomB->id,
            'student_number' => 'EST-2025-0002',
            'academic_year' => '2025',
            'registration_date' => '2025-05-10',
            'status' => Registration::STATUS_ACTIVE,
            'confirmed_at' => now(),
        ]);

        // Visualizador pode aceder à listagem e relatórios de formandos
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $this->actingAs($viewer);

        $this->get(route('student.index'))
            ->assertOk()
            ->assertSee(route('student.report'), false);

        $this->get(route('student.report', ['course_id' => $courseA->id, 'academic_year' => '2026']))
            ->assertOk()
            ->assertViewIs('admin.student.report.print')
            ->assertSee('Formando Ciber')
            ->assertDontSee('Formanda Secretariado');

        $csvResponse = $this->get(route('student.report.export', ['room_id' => $roomB->id]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Formanda Secretariado', $csvContent);
        $this->assertStringNotContainsString('Formando Ciber', $csvContent);
    }

    public function test_users_filters_local_report_and_csv_export_are_admin_only(): void
    {
        $editor = User::factory()->create([
            'name' => 'Maria Editora',
            'email' => 'maria.editora@example.com',
            'role' => User::ROLE_EDITOR,
        ]);

        $viewer = User::factory()->create([
            'name' => 'Pedro Visualizador',
            'email' => 'pedro.viewer@example.com',
            'role' => User::ROLE_VIEWER,
        ]);

        // Listagem com filtro por pesquisa e nível de acesso
        $this->get(route('user.index', ['search' => 'Maria', 'role' => User::ROLE_EDITOR]))
            ->assertOk()
            ->assertViewIs('admin.user.list.index')
            ->assertSee($editor->name)
            ->assertDontSee($viewer->name)
            ->assertSee(route('user.report'), false);

        // Relatório A4 filtrado por nível
        $this->get(route('user.report', ['role' => User::ROLE_VIEWER]))
            ->assertOk()
            ->assertViewIs('admin.user.report.print')
            ->assertSee($viewer->name)
            ->assertDontSee($editor->name);

        // Exportação CSV filtrada sem expor hashes de palavra-passe
        $csvResponse = $this->get(route('user.report.export', ['role' => User::ROLE_EDITOR]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Maria Editora', $csvContent);
        $this->assertStringNotContainsString('Pedro Visualizador', $csvContent);
        $this->assertStringNotContainsString($editor->password, $csvContent);

        // Não-administradores recebem 403 nos relatórios de utilizadores
        $this->actingAs($editor)
            ->get(route('user.report'))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('user.report.export'))
            ->assertForbidden();
    }

    public function test_activity_logs_local_report_and_csv_export_are_admin_only(): void
    {
        ActivityLog::create([
            'user_id' => $this->admin->id,
            'user_name' => $this->admin->name,
            'user_role' => User::ROLE_ADMIN,
            'action' => 'auth.login',
            'module' => ActivityLog::MODULE_AUTH,
            'description' => 'Iniciou sessão no painel administrativo.',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $this->admin->id,
            'user_name' => $this->admin->name,
            'user_role' => User::ROLE_ADMIN,
            'action' => 'course.created',
            'module' => ActivityLog::MODULE_COURSES,
            'subject_label' => 'Curso Auditoria',
            'description' => 'Registou o curso Curso Auditoria.',
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $this->get(route('activity-log.index'))
            ->assertOk()
            ->assertSee(route('activity-log.report'), false);

        $this->get(route('activity-log.report', ['module' => ActivityLog::MODULE_COURSES]))
            ->assertOk()
            ->assertViewIs('admin.activity-log.report.print')
            ->assertSee('Registou o curso Curso Auditoria.')
            ->assertDontSee('Iniciou sessão no painel administrativo.');

        $csvResponse = $this->get(route('activity-log.report.export', ['module' => ActivityLog::MODULE_AUTH]));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('Iniciou sessão no painel administrativo.', $csvContent);
        $this->assertStringNotContainsString('Registou o curso Curso Auditoria.', $csvContent);

        // Não-administradores recebem 403 nos relatórios de logs
        $editor = User::factory()->create(['role' => User::ROLE_EDITOR]);
        $this->actingAs($editor)
            ->get(route('activity-log.report'))
            ->assertForbidden();

        $this->actingAs($editor)
            ->get(route('activity-log.report.export'))
            ->assertForbidden();
    }

    public function test_csv_exports_sanitize_spreadsheet_formula_injection(): void
    {
        Course::create([
            'name' => '=HYPERLINK("http://evil.example","Clique")',
            'area' => Course::AREA_OTHER,
            'description' => 'Teste de segurança CSV.',
            'duration' => 2,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 10000.00,
        ]);

        $csvResponse = $this->get(route('course.report.export'));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csvContent);
    }

    public function test_all_admin_module_listings_render_the_unified_course_table_model(): void
    {
        $routes = [
            'course.index',
            'classroom.index',
            'teacher.index',
            'room.index',
            'enrollment.index',
            'registration.index',
            'student.index',
            'payment.index',
            'user.index',
            'activity-log.index',
        ];

        foreach ($routes as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('id="example4"', false)
                ->assertSee('class="display table table-hover style-1 custom-table cf-mobile-cards"', false)
                ->assertSee('vendor/datatables/css/jquery.dataTables.min.css', false)
                ->assertSee('js/plugins-init/datatables.init.js', false)
                ->assertDontSee('class="pagination"', false);
        }
    }

    public function test_modules_with_more_than_ten_records_keep_unified_datatables_without_server_pagination_footer(): void
    {
        $course = Course::create([
            'name' => 'Curso Grande Volume',
            'area' => Course::AREA_TECHNOLOGY,
            'description' => 'Teste com mais de 10 registos.',
            'duration' => 6,
            'duration_unit' => Course::DURATION_UNIT_WEEKS,
            'status' => true,
            'value' => 30000.00,
        ]);

        $teacher = Teacher::create([
            'name' => 'Formador Volume',
            'number_of_identify' => '001122334LA049',
            'email' => 'formador.volume@example.com',
            'gender' => 'Masculino',
            'specialization' => 'TI',
            'phone' => '923800100',
        ]);

        $classroom = Classroom::create([
            'number_of_classroom' => 404,
            'capacity' => 50,
            'description' => 'Auditório',
        ]);

        $room = Room::create([
            'name' => 'Turma Volume',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $classroom->id,
            'max_capacity' => 50,
            'status' => 'Aberta',
            'shift' => 'Manhã',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'days_of_week' => ['Segunda-feira'],
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $enrollment = Enrollment::create([
                'name' => "Candidato Volume {$i}",
                'email' => "volume{$i}@example.com",
                'phone' => '9240001'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'number_of_identify' => '008800'.str_pad((string) $i, 3, '0', STR_PAD_LEFT).'LA045',
                'gender' => 'Masculino',
                'shift' => 'Manhã',
                'status' => 'Matriculado',
                'date' => now(),
                'course_id' => $course->id,
            ]);

            $registration = Registration::create([
                'enrollment_id' => $enrollment->id,
                'room_id' => $room->id,
                'student_number' => 'EST-2026-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'academic_year' => '2026',
                'registration_date' => '2026-03-01',
                'status' => Registration::STATUS_ACTIVE,
                'confirmed_at' => now(),
            ]);

            Payment::create([
                'enrollment_id' => $enrollment->id,
                'registration_id' => $registration->id,
                'invoice_number' => 'FAC-2026-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'reference' => 'REF-VOL-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'amount' => 30000.00,
                'payment_method' => Payment::METHODS[0],
                'payment_type' => Payment::TYPE_TUITION,
                'payment_date' => '2026-03-01',
                'status' => Payment::STATUS_CONFIRMED,
            ]);
        }

        foreach (['enrollment.index', 'registration.index', 'student.index', 'payment.index'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('id="example4"', false)
                ->assertSee('Candidato Volume 1')
                ->assertSee('Candidato Volume 12')
                ->assertDontSee('class="pagination"', false);
        }
    }
}
