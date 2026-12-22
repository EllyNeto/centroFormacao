<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Models\User;
use App\Services\PaymentEnrollmentSyncService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder de dados fictícios realistas (contexto angolano) usando `HasFactory`.
 *
 * Cobre todas as entidades e regras de negócio: utilizadores por perfil,
 * cursos activos/inactivos, salas físicas, formadores, turmas sem conflito de horário,
 * inscrições, matrículas com código único (`MAT-AAAA-NNNNNN`) nos estados `Activo` e `Desactivado`,
 * descontos/bolsas, pagamentos totais, parcelados, pendentes (pró-forma), anulados,
 * taxas adicionais e registos de auditoria (`activity_logs`) distribuídos pelos últimos 6 meses
 * para alimentar o Dashboard, a aba Formandos, os relatórios e os logs.
 */
class DemoDataSeeder extends Seeder
{
    private int $referenceSequence = 1001;

    /**
     * Executa o povoamento idempotente dos dados fictícios de teste recorrendo às Factories.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $syncService = app(PaymentEnrollmentSyncService::class);

        DB::transaction(function () use ($syncService): void {
            $users = $this->seedUsers();
            $courses = $this->seedCourses();
            $classrooms = $this->seedClassrooms();
            $teachers = $this->seedTeachers();
            $rooms = $this->seedRooms($courses, $teachers, $classrooms);

            $this->seedAcademicAndFinancialJourney($users, $courses, $rooms, $syncService);
            $this->seedActivityLogs($users, $courses, $rooms);
        });
    }

    /**
     * Garante utilizadores de teste para os três perfis do sistema usando `UserFactory`.
     *
     * @return array{admin: User, editor: User, viewer: User}
     */
    private function seedUsers(): array
    {
        $adminEmail = (string) env('ADMIN_EMAIL', 'admin@academia.ao');
        $admin = User::where('email', $adminEmail)->firstOrFail();

        $editor = User::where('email', 'secretaria@academia.ao')->first()
            ?? User::factory()->editor()->create([
                'name' => 'Helena Joaquim (Secretaria)',
                'email' => 'secretaria@academia.ao',
                'password' => 'Password@2026',
            ]);

        $viewer = User::where('email', 'direccao@academia.ao')->first()
            ?? User::factory()->viewer()->create([
                'name' => 'Mateus Sebastião (Direcção)',
                'email' => 'direccao@academia.ao',
                'password' => 'Password@2026',
            ]);

        return [
            'admin' => $admin,
            'editor' => $editor,
            'viewer' => $viewer,
        ];
    }

    /**
     * Cria catálogo de cursos (6 activos e 1 inactivo) usando `CourseFactory`.
     *
     * @return array<string, Course>
     */
    private function seedCourses(): array
    {
        $definitions = [
            'laravel' => [
                'name' => 'Desenvolvimento Web Full-Stack (Laravel)',
                'description' => 'Construção de aplicações web modernas com PHP 8, Laravel, MySQL, APIs REST e boas práticas de engenharia.',
                'duration' => 3,
                'duration_unit' => Course::DURATION_UNIT_MONTHS,
                'status' => true,
                'value' => 65000.00,
            ],
            'cisco' => [
                'name' => 'Administração de Redes Cisco (CCNA)',
                'description' => 'Configuração de routers e switches, endereçamento IPv4/IPv6, VLANs, segurança de perímetro e diagnóstico de redes.',
                'duration' => 2,
                'duration_unit' => Course::DURATION_UNIT_MONTHS,
                'status' => true,
                'value' => 75000.00,
            ],
            'excel_bi' => [
                'name' => 'Excel Avançado e Power BI',
                'description' => 'Modelação de dados, Power Query, fórmulas avançadas, dashboards executivos e relatórios interactivos.',
                'duration' => 15,
                'duration_unit' => Course::DURATION_UNIT_DAYS,
                'status' => true,
                'value' => 45000.00,
            ],
            'design' => [
                'name' => 'Design Gráfico e UX/UI',
                'description' => 'Identidade visual, tipografia, prototipagem de interfaces no Figma e design centrado no utilizador.',
                'duration' => 20,
                'duration_unit' => Course::DURATION_UNIT_DAYS,
                'status' => true,
                'value' => 55000.00,
            ],
            'cyber' => [
                'name' => 'Cibersegurança e Protecção de Dados',
                'description' => 'Fundamentos de segurança ofensiva e defensiva, auditoria de sistemas Linux, hardening e resposta a incidentes.',
                'duration' => 3,
                'duration_unit' => Course::DURATION_UNIT_MONTHS,
                'status' => true,
                'value' => 85000.00,
            ],
            'office' => [
                'name' => 'Informática na Óptica do Utilizador',
                'description' => 'Domínio essencial de Windows, processador de texto, folhas de cálculo, apresentações e correio electrónico profissional.',
                'duration' => 10,
                'duration_unit' => Course::DURATION_UNIT_DAYS,
                'status' => true,
                'value' => 25000.00,
            ],
            'hardware' => [
                'name' => 'Manutenção de Computadores e Hardware',
                'description' => 'Montagem, diagnóstico de avarias, manutenção preventiva e instalação de sistemas operativos (edição suspensa).',
                'duration' => 15,
                'duration_unit' => Course::DURATION_UNIT_DAYS,
                'status' => false,
                'value' => 40000.00,
            ],
        ];

        $courses = [];
        foreach ($definitions as $key => $attributes) {
            $existing = Course::withTrashed()->where('name', $attributes['name'])->first();
            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $existing->update([
                    'duration' => $attributes['duration'],
                    'duration_unit' => $attributes['duration_unit'],
                ]);
                $courses[$key] = $existing;
            } else {
                $factory = $attributes['status'] ? Course::factory()->active() : Course::factory()->inactive();
                $courses[$key] = $factory->create($attributes);
            }
        }

        return $courses;
    }

    /**
     * Cria salas físicas com números distintos usando `ClassroomFactory`.
     *
     * @return array<string, Classroom>
     */
    private function seedClassrooms(): array
    {
        $definitions = [
            '101' => [
                'number_of_classroom' => 101,
                'capacity' => 20,
                'description' => 'Laboratório de Programação A — 20 estações de trabalho e projector HD.',
            ],
            '102' => [
                'number_of_classroom' => 102,
                'capacity' => 16,
                'description' => 'Laboratório de Redes e Infra-estrutura — bastidor Cisco e bancadas práticas.',
            ],
            '103' => [
                'number_of_classroom' => 103,
                'capacity' => 25,
                'description' => 'Sala de Informática Geral e Escritório — equipada para análise de dados.',
            ],
            '104' => [
                'number_of_classroom' => 104,
                'capacity' => 18,
                'description' => 'Laboratório de Design e Multimédia — monitores calibrados de alta resolução.',
            ],
            '201' => [
                'number_of_classroom' => 201,
                'capacity' => 15,
                'description' => 'Laboratório de Cibersegurança — rede isolada para simulações práticas.',
            ],
            '202' => [
                'number_of_classroom' => 202,
                'capacity' => 30,
                'description' => 'Auditório e Sala de Formação Teórica — climatizada com sistema de áudio.',
            ],
        ];

        $classrooms = [];
        foreach ($definitions as $key => $attributes) {
            $existing = Classroom::withTrashed()
                ->where('number_of_classroom', $attributes['number_of_classroom'])
                ->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $classrooms[$key] = $existing;
            } else {
                $classrooms[$key] = Classroom::factory()->create($attributes);
            }
        }

        return $classrooms;
    }

    /**
     * Cria formadores com nomes, BIs e contactos angolanos válidos usando `TeacherFactory`.
     *
     * @return array<string, Teacher>
     */
    private function seedTeachers(): array
    {
        $definitions = [
            'antonio' => [
                'name' => ' António Manuel Domingos',
                'number_of_identify' => '004512389LA041',
                'email' => 'antonio.domingos@academia.ao',
                'gender' => 'Masculino',
                'specialization' => 'Engenharia de Software e PHP/Laravel',
                'phone' => '923410101',
            ],
            'beatriz' => [
                'name' => 'ª Beatriz Fernandes Lopes',
                'number_of_identify' => '005623491LA042',
                'email' => 'beatriz.lopes@academia.ao',
                'gender' => 'Feminino',
                'specialization' => 'Redes de Computadores e Segurança Cisco',
                'phone' => '924520202',
            ],
            'carlos' => [
                'name' => 'Dr. Carlos Alberto Kiala',
                'number_of_identify' => '003489120BG038',
                'email' => 'carlos.kiala@academia.ao',
                'gender' => 'Masculino',
                'specialization' => 'Análise de Dados e Business Intelligence',
                'phone' => '931630303',
            ],
            'domingas' => [
                'name' => '.ª Domingas Esperança Paulo',
                'number_of_identify' => '006734512LA045',
                'email' => 'domingas.paulo@academia.ao',
                'gender' => 'Feminino',
                'specialization' => 'Design Digital e Experiência do Utilizador',
                'phone' => '922740404',
            ],
            'eduardo' => [
                'name' => ' Eduardo Sebastião Ngola',
                'number_of_identify' => '004198765HO039',
                'email' => 'eduardo.ngola@academia.ao',
                'gender' => 'Masculino',
                'specialization' => 'Cibersegurança e Administração Linux',
                'phone' => '941850505',
            ],
            'filomena' => [
                'name' => '.ª Filomena Teresa Mateus',
                'number_of_identify' => '005812034LA044',
                'email' => 'filomena.mateus@academia.ao',
                'gender' => 'Feminino',
                'specialization' => 'Produtividade e Sistemas de Escritório',
                'phone' => '926960606',
            ],
        ];

        $teachers = [];
        foreach ($definitions as $key => $attributes) {
            $existing = Teacher::withTrashed()
                ->where('number_of_identify', $attributes['number_of_identify'])
                ->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $teachers[$key] = $existing;
            } else {
                $teachers[$key] = Teacher::factory()->create($attributes);
            }
        }

        return $teachers;
    }

    /**
     * Cria turmas nos três estados e nos três turnos usando `RoomFactory`, sem conflitos de horário.
     *
     * @param  array<string, Course>  $courses
     * @param  array<string, Teacher>  $teachers
     * @param  array<string, Classroom>  $classrooms
     * @return array<string, Room>
     */
    private function seedRooms(array $courses, array $teachers, array $classrooms): array
    {
        $year = now()->year;

        $definitions = [
            'laravel_m' => [
                'state' => 'ongoing',
                'attributes' => [
                    'name' => "Laravel Full-Stack — Manhã {$year}/A",
                    'course_id' => $courses['laravel']->id,
                    'teacher_id' => $teachers['antonio']->id,
                    'classroom_id' => $classrooms['101']->id,
                    'max_capacity' => $classrooms['101']->capacity,
                    'shift' => 'Manhã',
                    'start_time' => '08:00',
                    'end_time' => '11:00',
                    'start_date' => now()->copy()->subMonths(2)->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonths(2)->endOfMonth()->toDateString(),
                    'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
                ],
            ],
            'laravel_p' => [
                'state' => 'open',
                'attributes' => [
                    'name' => "Laravel Full-Stack — Noite {$year}/B",
                    'course_id' => $courses['laravel']->id,
                    'teacher_id' => $teachers['antonio']->id,
                    'classroom_id' => $classrooms['101']->id,
                    'max_capacity' => $classrooms['101']->capacity,
                    'shift' => 'Noite',
                    'start_time' => '18:00',
                    'end_time' => '20:30',
                    'start_date' => now()->copy()->addMonth()->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonths(4)->endOfMonth()->toDateString(),
                    'days_of_week' => ['Terça-feira', 'Quinta-feira'],
                ],
            ],
            'cisco_m' => [
                'state' => 'ongoing',
                'attributes' => [
                    'name' => "Redes Cisco CCNA — Manhã {$year}",
                    'course_id' => $courses['cisco']->id,
                    'teacher_id' => $teachers['beatriz']->id,
                    'classroom_id' => $classrooms['102']->id,
                    'max_capacity' => $classrooms['102']->capacity,
                    'shift' => 'Manhã',
                    'start_time' => '08:30',
                    'end_time' => '11:30',
                    'start_date' => now()->copy()->subMonth()->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonths(2)->endOfMonth()->toDateString(),
                    'days_of_week' => ['Terça-feira', 'Quinta-feira', 'Sábado'],
                ],
            ],
            'excel_t' => [
                'state' => 'ongoing',
                'attributes' => [
                    'name' => "Excel & Power BI — Tarde {$year}",
                    'course_id' => $courses['excel_bi']->id,
                    'teacher_id' => $teachers['carlos']->id,
                    'classroom_id' => $classrooms['103']->id,
                    'max_capacity' => $classrooms['103']->capacity,
                    'shift' => 'Tarde',
                    'start_time' => '14:00',
                    'end_time' => '17:00',
                    'start_date' => now()->copy()->subMonth()->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonth()->endOfMonth()->toDateString(),
                    'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
                ],
            ],
            'design_t' => [
                'state' => 'open',
                'attributes' => [
                    'name' => "Design Gráfico e UX/UI — Tarde {$year}",
                    'course_id' => $courses['design']->id,
                    'teacher_id' => $teachers['domingas']->id,
                    'classroom_id' => $classrooms['104']->id,
                    'max_capacity' => $classrooms['104']->capacity,
                    'shift' => 'Tarde',
                    'start_time' => '14:00',
                    'end_time' => '16:30',
                    'start_date' => now()->copy()->addMonth()->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonths(3)->endOfMonth()->toDateString(),
                    'days_of_week' => ['Terça-feira', 'Quinta-feira'],
                ],
            ],
            'cyber_p' => [
                'state' => 'ongoing',
                'attributes' => [
                    'name' => "Cibersegurança — Noite {$year}",
                    'course_id' => $courses['cyber']->id,
                    'teacher_id' => $teachers['eduardo']->id,
                    'classroom_id' => $classrooms['201']->id,
                    'max_capacity' => $classrooms['201']->capacity,
                    'shift' => 'Noite',
                    'start_time' => '18:00',
                    'end_time' => '21:00',
                    'start_date' => now()->copy()->subMonths(2)->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonth()->endOfMonth()->toDateString(),
                    'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
                ],
            ],
            'office_done' => [
                'state' => 'completed',
                'attributes' => [
                    'name' => "Informática Básica — Manhã {$year} (Edição 1)",
                    'course_id' => $courses['office']->id,
                    'teacher_id' => $teachers['filomena']->id,
                    'classroom_id' => $classrooms['103']->id,
                    'max_capacity' => $classrooms['103']->capacity,
                    'shift' => 'Manhã',
                    'start_time' => '08:00',
                    'end_time' => '10:30',
                    'days_of_week' => ['Segunda-feira', 'Quarta-feira', 'Sexta-feira'],
                ],
            ],
            'office_open' => [
                'state' => 'open',
                'attributes' => [
                    'name' => "Informática Básica — Manhã {$year} (Edição 2)",
                    'course_id' => $courses['office']->id,
                    'teacher_id' => $teachers['filomena']->id,
                    'classroom_id' => $classrooms['202']->id,
                    'max_capacity' => $classrooms['202']->capacity,
                    'shift' => 'Manhã',
                    'start_time' => '09:00',
                    'end_time' => '11:30',
                    'start_date' => now()->copy()->addMonth()->startOfMonth()->toDateString(),
                    'end_date' => now()->copy()->addMonths(2)->endOfMonth()->toDateString(),
                    'days_of_week' => ['Terça-feira', 'Quinta-feira', 'Sábado'],
                ],
            ],
        ];

        $rooms = [];
        foreach ($definitions as $key => $item) {
            $attributes = $item['attributes'];
            $existing = Room::withTrashed()->where('name', $attributes['name'])->first();
            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }
                $rooms[$key] = $existing;
            } else {
                $factory = match ($item['state']) {
                    'ongoing' => Room::factory()->ongoing(),
                    'completed' => Room::factory()->completed(),
                    default => Room::factory()->open(),
                };
                $rooms[$key] = $factory->create($attributes);
            }
        }

        return $rooms;
    }

    /**
     * Cria inscrições, matrículas e pagamentos usando as respectivas Factories.
     *
     * @param  array{admin: User, editor: User, viewer: User}  $users
     * @param  array<string, Course>  $courses
     * @param  array<string, Room>  $rooms
     */
    private function seedAcademicAndFinancialJourney(
        array $users,
        array $courses,
        array $rooms,
        PaymentEnrollmentSyncService $syncService,
    ): void {
        $admin = $users['admin'];
        $editor = $users['editor'];
        $academicYear = (string) now()->year;

        /** @var list<array<string, mixed>> $scenarios */
        $scenarios = [
            // --- MÊS -5: Turma concluída de Informática Básica + certificados ---
            [
                'name' => 'Ana Paula Manuel',
                'bi' => '008100101LA041',
                'email' => 'ana.manuel@exemplo.ao',
                'phone' => '923101001',
                'gender' => 'Feminino',
                'course' => 'office',
                'shift' => 'Manhã',
                'room' => 'office_done',
                'months_ago' => 5,
                'day' => 4,
                'final_registration_status' => Registration::STATUS_COMPLETED,
                'notes' => 'Concluiu com aproveitamento excelente (18 valores).',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 25000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                    ['type' => Payment::TYPE_CERTIFICATE, 'amount' => 5000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'description' => 'Emissão de Certificado Oficial', 'months_ago' => 3, 'day' => 20, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Bruno Miguel Tchissingui',
                'bi' => '008100102BG042',
                'email' => 'bruno.tchissingui@exemplo.ao',
                'phone' => '924101002',
                'gender' => 'Masculino',
                'course' => 'office',
                'shift' => 'Manhã',
                'room' => 'office_done',
                'months_ago' => 5,
                'day' => 8,
                'final_registration_status' => Registration::STATUS_COMPLETED,
                'notes' => 'Formando aprovado; prosseguiu para curso de Desenvolvimento Web.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 25000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 2],
                    ['type' => Payment::TYPE_CERTIFICATE, 'amount' => 5000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'description' => 'Emissão de Certificado Oficial', 'months_ago' => 3, 'day' => 22, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Catarina José Alfredo',
                'bi' => '008100103LA043',
                'email' => 'catarina.alfredo@exemplo.ao',
                'phone' => '931101003',
                'gender' => 'Feminino',
                'course' => 'office',
                'shift' => 'Manhã',
                'room' => 'office_done',
                'months_ago' => 5,
                'day' => 14,
                'final_registration_status' => Registration::STATUS_COMPLETED,
                'notes' => 'Concluiu com distinção.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 25000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 1],
                ],
            ],

            // --- MÊS -4: Laravel, Cisco e Cibersegurança (com parcelamento, bolsa e taxas adicionais) ---
            [
                'name' => 'Daniela Cristina Francisco',
                'bi' => '008100104LA044',
                'email' => 'daniela.francisco@exemplo.ao',
                'phone' => '922101004',
                'gender' => 'Feminino',
                'course' => 'laravel',
                'shift' => 'Manhã',
                'room' => 'laravel_m',
                'months_ago' => 4,
                'day' => 6,
                'notes' => 'Pagamento efectuado em duas prestações.',
                'payments' => [
                    ['type' => Payment::TYPE_ENROLLMENT_FEE, 'amount' => 3500.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'description' => 'Taxa administrativa de inscrição', 'print_count' => 1],
                    ['type' => Payment::TYPE_TUITION, 'amount' => 35000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'notes' => '1.ª prestação (54%)', 'print_count' => 1],
                    ['type' => Payment::TYPE_TUITION, 'amount' => 30000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'notes' => '2.ª prestação (liquidação total)', 'months_ago' => 3, 'day' => 10, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Emanuel Nzola Pedro',
                'bi' => '008100105LA045',
                'email' => 'emanuel.pedro@exemplo.ao',
                'phone' => '941101005',
                'gender' => 'Masculino',
                'course' => 'cisco',
                'shift' => 'Manhã',
                'room' => 'cisco_m',
                'months_ago' => 4,
                'day' => 11,
                'discount_amount' => 15000.00,
                'discount_reason' => 'Bolsa institucional INFOSI (20%)',
                'notes' => 'Beneficiário de bolsa parcial aprovada pela direcção.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 60000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                    ['type' => Payment::TYPE_MATERIAL, 'amount' => 7500.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'description' => 'Manual Oficial Cisco CCNA', 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Fátima Lurdes Bastos',
                'bi' => '008100106HO041',
                'email' => 'fatima.bastos@exemplo.ao',
                'phone' => '925101006',
                'gender' => 'Feminino',
                'course' => 'cyber',
                'shift' => 'Noite',
                'room' => 'cyber_p',
                'months_ago' => 4,
                'day' => 18,
                'notes' => 'Formação patrocinada pela entidade empregadora.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 85000.00, 'method' => 'Depósito Bancário', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 2],
                ],
            ],

            // --- MÊS -3: Estudante recorrente (mesmo BI do Bruno!), Excel BI, Laravel e Matrícula Trancada ---
            [
                'name' => 'Bruno Miguel Tchissingui',
                'bi' => '008100102BG042',
                'email' => 'bruno.tchissingui@exemplo.ao',
                'phone' => '924101002',
                'gender' => 'Masculino',
                'course' => 'laravel',
                'shift' => 'Manhã',
                'room' => 'laravel_m',
                'months_ago' => 3,
                'day' => 5,
                'discount_amount' => 6500.00,
                'discount_reason' => 'Desconto ex-formando (10%)',
                'notes' => 'Mantém o número oficial de estudante atribuído no curso anterior.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 58500.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Gabriel Augusto Simão',
                'bi' => '008100107LA042',
                'email' => 'gabriel.simao@exemplo.ao',
                'phone' => '923101007',
                'gender' => 'Masculino',
                'course' => 'excel_bi',
                'shift' => 'Tarde',
                'room' => 'excel_t',
                'months_ago' => 3,
                'day' => 12,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Helena Rosa Campos',
                'bi' => '008100108LA043',
                'email' => 'helena.campos@exemplo.ao',
                'phone' => '926101008',
                'gender' => 'Feminino',
                'course' => 'excel_bi',
                'shift' => 'Tarde',
                'room' => 'excel_t',
                'months_ago' => 3,
                'day' => 19,
                'final_registration_status' => Registration::STATUS_LOCKED,
                'notes' => 'Matrícula trancada temporariamente a pedido da formanda por motivo de viagem.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Isaac Ventura Cristóvão',
                'bi' => '008100109BE044',
                'email' => 'isaac.cristovao@exemplo.ao',
                'phone' => '932101009',
                'gender' => 'Masculino',
                'course' => 'cyber',
                'shift' => 'Noite',
                'room' => 'cyber_p',
                'months_ago' => 3,
                'day' => 23,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'notes' => '1.ª prestação'],
                    ['type' => Payment::TYPE_TUITION, 'amount' => 40000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'notes' => '2.ª prestação (liquidação total)', 'months_ago' => 2, 'day' => 15, 'print_count' => 1],
                ],
            ],

            // --- MÊS -2: Activos variados, taxa "Outro / Valor Adicional" e pagamento anulado ---
            [
                'name' => 'Joana Isabel Muxima',
                'bi' => '008100110LA045',
                'email' => 'joana.muxima@exemplo.ao',
                'phone' => '924101010',
                'gender' => 'Feminino',
                'course' => 'laravel',
                'shift' => 'Manhã',
                'room' => 'laravel_m',
                'months_ago' => 2,
                'day' => 4,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 65000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                    ['type' => Payment::TYPE_OTHER, 'amount' => 4000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'description' => 'Cartão de Identificação e Acesso ao Laboratório', 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Kelson Mateus Gouveia',
                'bi' => '008100111LA041',
                'email' => 'kelson.gouveia@exemplo.ao',
                'phone' => '921101011',
                'gender' => 'Masculino',
                'course' => 'cisco',
                'shift' => 'Manhã',
                'room' => 'cisco_m',
                'months_ago' => 2,
                'day' => 9,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 75000.00, 'method' => 'Depósito Bancário', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Luísa Margarida Tavares',
                'bi' => '008100112LA042',
                'email' => 'luisa.tavares@exemplo.ao',
                'phone' => '929101012',
                'gender' => 'Feminino',
                'course' => 'design',
                'shift' => 'Tarde',
                'room' => 'design_t',
                'months_ago' => 2,
                'day' => 15,
                'discount_amount' => 10000.00,
                'discount_reason' => 'Protocolo universitário (desconto estudante)',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Mário Jorge Nhanga',
                'bi' => '008100113HO043',
                'email' => 'mario.nhanga@exemplo.ao',
                'phone' => '942101013',
                'gender' => 'Masculino',
                'course' => 'excel_bi',
                'shift' => 'Tarde',
                'room' => 'excel_t',
                'months_ago' => 2,
                'day' => 21,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 0],
                ],
            ],
            [
                'name' => 'Nádia Patrícia Quissanga',
                'bi' => '008100114LA044',
                'email' => 'nadia.quissanga@exemplo.ao',
                'phone' => '927101014',
                'gender' => 'Feminino',
                'course' => 'cyber',
                'shift' => 'Noite',
                'room' => 'cyber_p',
                'months_ago' => 2,
                'day' => 24,
                'final_enrollment_status' => 'Cancelado',
                'final_registration_status' => Registration::STATUS_CANCELED,
                'notes' => 'Desistência comunicada antes do início das aulas.',
                'payments' => [
                    [
                        'type' => Payment::TYPE_TUITION,
                        'amount' => 85000.00,
                        'method' => 'Transferência Bancária',
                        'status' => Payment::STATUS_CANCELED,
                        'annulled_by' => $admin,
                        'cancellation_reason' => 'Desistência formal do candidato antes da liquidação bancária.',
                    ],
                ],
            ],

            // --- MÊS -1: Confirmados, Pagamentos Parciais (Matrícula Pendente) e Pago sem Matrícula ---
            [
                'name' => 'Osvaldo Henrique Dala',
                'bi' => '008100115LA045',
                'email' => 'osvaldo.dala@exemplo.ao',
                'phone' => '923101015',
                'gender' => 'Masculino',
                'course' => 'laravel',
                'shift' => 'Noite',
                'room' => 'laravel_p',
                'months_ago' => 1,
                'day' => 3,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 65000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Patrícia Susana Almeida',
                'bi' => '008100116LA041',
                'email' => 'patricia.almeida@exemplo.ao',
                'phone' => '928101016',
                'gender' => 'Feminino',
                'course' => 'cisco',
                'shift' => 'Manhã',
                'room' => 'cisco_m',
                'months_ago' => 1,
                'day' => 8,
                'notes' => 'Pagou a 1.ª metade da propina; aguarda 2.ª prestação para confirmação.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 37500.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'notes' => '1.ª prestação (50%)', 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Quim Roberto Sessa',
                'bi' => '008100117BG042',
                'email' => 'quim.sessa@exemplo.ao',
                'phone' => '934101017',
                'gender' => 'Masculino',
                'course' => 'design',
                'shift' => 'Tarde',
                'room' => 'design_t',
                'months_ago' => 1,
                'day' => 13,
                'notes' => 'Pagamento parcial confirmado; saldo restante de 25 000 Kz.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 30000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'notes' => 'Entrada inicial', 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Rosa Maria Cândido',
                'bi' => '008100118LA043',
                'email' => 'rosa.candido@exemplo.ao',
                'phone' => '922101018',
                'gender' => 'Feminino',
                'course' => 'office',
                'shift' => 'Manhã',
                'room' => 'office_open',
                'months_ago' => 1,
                'day' => 17,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 25000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Samuel Bernardo Correia',
                'bi' => '008100119LA044',
                'email' => 'samuel.correia@exemplo.ao',
                'phone' => '943101019',
                'gender' => 'Masculino',
                'course' => 'laravel',
                'shift' => 'Noite',
                'room' => null,
                'months_ago' => 1,
                'day' => 22,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 65000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],

            // --- MÊS ACTUAL (0): Activo, Parcial, Pró-Formas Pendentes, Pago sem turma, Por Pagar e Lista de Espera ---
            [
                'name' => 'Tatiana Sofia Mendes',
                'bi' => '008100120LA045',
                'email' => 'tatiana.mendes@exemplo.ao',
                'phone' => '924101020',
                'gender' => 'Feminino',
                'course' => 'excel_bi',
                'shift' => 'Tarde',
                'room' => 'excel_t',
                'months_ago' => 0,
                'day' => 1,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 45000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Ulisses João Baptista',
                'bi' => '008100121LA041',
                'email' => 'ulisses.baptista@exemplo.ao',
                'phone' => '925101021',
                'gender' => 'Masculino',
                'course' => 'cyber',
                'shift' => 'Noite',
                'room' => 'cyber_p',
                'months_ago' => 0,
                'day' => 2,
                'notes' => 'Pagou 40 000 Kz; falta liquidar 45 000 Kz para activar matrícula.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 40000.00, 'method' => 'Depósito Bancário', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $admin, 'notes' => '1.ª prestação parcial', 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Vanessa Carla Monteiro',
                'bi' => '008100122LA042',
                'email' => 'vanessa.monteiro@exemplo.ao',
                'phone' => '926101022',
                'gender' => 'Feminino',
                'course' => 'laravel',
                'shift' => 'Noite',
                'room' => 'laravel_p',
                'months_ago' => 0,
                'day' => 3,
                'notes' => 'Factura pró-forma emitida; aguarda validação do talão de transferência.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 65000.00, 'method' => 'Transferência Bancária', 'status' => Payment::STATUS_PENDING, 'notes' => 'Comprovativo submetido, por validar na tesouraria.'],
                ],
            ],
            [
                'name' => 'Wilson António Ndala',
                'bi' => '008100123LA043',
                'email' => 'wilson.ndala@exemplo.ao',
                'phone' => '931101023',
                'gender' => 'Masculino',
                'course' => 'design',
                'shift' => 'Tarde',
                'room' => 'design_t',
                'months_ago' => 0,
                'day' => 4,
                'notes' => 'Aguardando confirmação do pagamento via Multicaixa Express.',
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 55000.00, 'method' => 'Multicaixa Express', 'status' => Payment::STATUS_PENDING, 'notes' => 'Referência gerada para liquidação.'],
                ],
            ],
            [
                'name' => 'Yara Beatriz Lourenço',
                'bi' => '008100124LA044',
                'email' => 'yara.lourenco@exemplo.ao',
                'phone' => '927101024',
                'gender' => 'Feminino',
                'course' => 'office',
                'shift' => 'Manhã',
                'room' => null,
                'months_ago' => 0,
                'day' => 5,
                'payments' => [
                    ['type' => Payment::TYPE_TUITION, 'amount' => 25000.00, 'method' => 'TPA / Cartão', 'status' => Payment::STATUS_CONFIRMED, 'confirmed_by' => $editor, 'print_count' => 1],
                ],
            ],
            [
                'name' => 'Zacarias Pedro Kanga',
                'bi' => '008100125HO045',
                'email' => 'zacarias.kanga@exemplo.ao',
                'phone' => '944101025',
                'gender' => 'Masculino',
                'course' => 'cisco',
                'shift' => 'Manhã',
                'room' => null,
                'months_ago' => 0,
                'day' => 6,
                'payments' => [],
            ],
            [
                'name' => 'Edna Cláudia Sebastião',
                'bi' => '008100126LA041',
                'email' => 'edna.sebastiao@exemplo.ao',
                'phone' => '923101026',
                'gender' => 'Feminino',
                'course' => 'laravel',
                'shift' => 'Manhã',
                'room' => null,
                'months_ago' => 0,
                'day' => 7,
                'final_enrollment_status' => 'Lista de Espera',
                'payments' => [],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $course = $courses[$scenario['course']];

            // Idempotência: ignora caso esta inscrição de demonstração já exista na base de dados.
            $alreadyExists = Enrollment::withTrashed()
                ->where('number_of_identify', $scenario['bi'])
                ->where('course_id', $course->id)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $enrollmentDate = $this->dateInMonthsAgo((int) $scenario['months_ago'], (int) $scenario['day']);
            $discountAmount = (float) ($scenario['discount_amount'] ?? 0.00);
            $hasDiscount = $discountAmount > 0.0;

            $enrollmentFactory = Enrollment::factory()->for($course);
            if ($hasDiscount) {
                $enrollmentFactory = $enrollmentFactory->withDiscount(
                    $discountAmount,
                    (string) $scenario['discount_reason'],
                    $admin
                );
            }

            $enrollment = $enrollmentFactory->create([
                'name' => $scenario['name'],
                'email' => $scenario['email'],
                'phone' => $scenario['phone'],
                'number_of_identify' => $scenario['bi'],
                'gender' => $scenario['gender'],
                'shift' => $scenario['shift'],
                'status' => 'Pendente',
                'date' => $enrollmentDate,
                'course_fee' => $course->value,
                'fee_updated_at' => $hasDiscount ? $enrollmentDate : null,
                'created_at' => $enrollmentDate,
                'updated_at' => $enrollmentDate,
            ]);

            $registration = null;
            if (! empty($scenario['room'])) {
                $room = $rooms[$scenario['room']];
                $registration = Registration::factory()
                    ->disabled()
                    ->for($enrollment)
                    ->for($room)
                    ->create([
                        'academic_year' => $academicYear,
                        'registration_date' => $enrollmentDate->toDateString(),
                        'notes' => $scenario['notes'] ?? null,
                        'created_at' => $enrollmentDate,
                        'updated_at' => $enrollmentDate,
                    ]);
            }

            foreach ($scenario['payments'] as $paymentSpec) {
                $payMonthsAgo = (int) ($paymentSpec['months_ago'] ?? $scenario['months_ago']);
                $payDay = (int) ($paymentSpec['day'] ?? $scenario['day']);
                $paymentDate = $this->dateInMonthsAgo($payMonthsAgo, $payDay);
                if ($paymentDate->lt($enrollmentDate)) {
                    $paymentDate = $enrollmentDate->copy();
                }

                $status = (string) $paymentSpec['status'];
                $paymentYear = (int) $paymentDate->format('Y');

                $paymentFactory = Payment::factory()
                    ->for($enrollment)
                    ->ofType((string) $paymentSpec['type'], $paymentSpec['description'] ?? null);

                if ($registration !== null) {
                    $paymentFactory = $paymentFactory->for($registration);
                }

                $paymentFactory = match ($status) {
                    Payment::STATUS_CONFIRMED => $paymentFactory->confirmed($paymentSpec['confirmed_by'] ?? $admin),
                    Payment::STATUS_CANCELED => $paymentFactory->canceled(
                        (string) ($paymentSpec['cancellation_reason'] ?? 'Anulação registada.'),
                        $paymentSpec['annulled_by'] ?? $admin
                    ),
                    default => $paymentFactory->pending(),
                };

                $paymentFactory->create([
                    'invoice_number' => Payment::generateInvoiceNumber($paymentYear),
                    'receipt_number' => $status === Payment::STATUS_CONFIRMED
                        ? Payment::generateReceiptNumber($paymentYear)
                        : null,
                    'reference' => $this->generateUniqueReference($paymentDate),
                    'amount' => $paymentSpec['amount'],
                    'payment_method' => $paymentSpec['method'],
                    'payment_date' => $paymentDate->toDateString(),
                    'paid_at' => $status === Payment::STATUS_CONFIRMED ? $paymentDate : null,
                    'notes' => $paymentSpec['notes'] ?? null,
                    'annulled_at' => $status === Payment::STATUS_CANCELED ? $paymentDate->copy()->addHours(2) : null,
                    'receipt_print_count' => (int) ($paymentSpec['print_count'] ?? 0),
                    'created_at' => $paymentDate,
                    'updated_at' => $paymentDate,
                ]);
            }

            // Sincroniza estados oficiais (gera n de estudante EST-AAAA-NNNN, confirma matrícula e actualiza inscrição).
            $syncService->syncAfterPaymentChange($enrollment, $registration);

            // Aplica estados finais específicos do cenário (`Activo` ou `Desactivado`).
            if ($registration !== null && isset($scenario['final_registration_status'])) {
                $registration->refresh();
                $isActiveFinal = $scenario['final_registration_status'] === Registration::STATUS_ACTIVE;
                $registration->update([
                    'status' => $scenario['final_registration_status'],
                    'confirmed_at' => $isActiveFinal
                        ? ($registration->confirmed_at ?? $enrollmentDate)
                        : null,
                ]);
            }

            if (isset($scenario['final_enrollment_status'])) {
                $enrollment->update(['status' => $scenario['final_enrollment_status']]);
            }
        }
    }

    /**
     * Popula registos de auditoria iniciais (`activity_logs`) usando `ActivityLogFactory` de forma idempotente.
     *
     * @param  array{admin: User, editor: User, viewer: User}  $users
     * @param  array<string, Course>  $courses
     * @param  array<string, Room>  $rooms
     */
    private function seedActivityLogs(array $users, array $courses, array $rooms): void
    {
        if (ActivityLog::query()->exists()) {
            return;
        }

        $admin = $users['admin'];
        $editor = $users['editor'];
        $viewer = $users['viewer'];

        $sampleCourse = $courses['laravel'] ?? Course::query()->first();
        $sampleRoom = $rooms['laravel_m'] ?? Room::query()->first();
        $sampleEnrollment = Enrollment::query()->latest('id')->first();
        $sampleRegistration = Registration::query()->where('status', Registration::STATUS_ACTIVE)->latest('id')->first();
        $samplePayment = Payment::query()->where('status', Payment::STATUS_CONFIRMED)->latest('id')->first();

        ActivityLog::factory()->authLogin($admin)->create([
            'ip_address' => '192.168.1.10',
            'created_at' => now()->subDays(4)->setTime(8, 15),
        ]);

        ActivityLog::factory()->byUser($admin)->forAction(
            action: 'user.created',
            module: ActivityLog::MODULE_USERS,
            description: "Registou a conta de utilizador {$editor->name} com o nível Editor.",
            subject: $editor,
            subjectLabel: $editor->email,
            properties: ['role' => $editor->role],
        )->create([
            'ip_address' => '192.168.1.10',
            'created_at' => now()->subDays(3)->setTime(9, 10),
        ]);

        if ($sampleCourse !== null) {
            ActivityLog::factory()->byUser($admin)->forAction(
                action: 'course.created',
                module: ActivityLog::MODULE_COURSES,
                description: "Registou o curso {$sampleCourse->name}.",
                subject: $sampleCourse,
                subjectLabel: $sampleCourse->name,
                properties: ['value' => (float) $sampleCourse->value],
            )->create([
                'ip_address' => '192.168.1.10',
                'created_at' => now()->subDays(2)->setTime(10, 20),
            ]);
        }

        if ($sampleRoom !== null) {
            ActivityLog::factory()->byUser($editor)->forAction(
                action: 'room.created',
                module: ActivityLog::MODULE_ROOMS,
                description: "Criou a turma {$sampleRoom->name} no turno {$sampleRoom->shift}.",
                subject: $sampleRoom,
                subjectLabel: $sampleRoom->name,
                properties: ['shift' => $sampleRoom->shift],
            )->create([
                'ip_address' => '192.168.1.14',
                'created_at' => now()->subDays(2)->setTime(14, 5),
            ]);
        }

        if ($sampleEnrollment !== null) {
            ActivityLog::factory()->byUser($editor)->forAction(
                action: 'enrollment.created',
                module: ActivityLog::MODULE_ENROLLMENTS,
                description: "Registou a inscrição de {$sampleEnrollment->name}.",
                subject: $sampleEnrollment,
                subjectLabel: $sampleEnrollment->formattedCode(),
                properties: ['shift' => $sampleEnrollment->shift],
            )->create([
                'ip_address' => '192.168.1.14',
                'created_at' => now()->subDay()->setTime(11, 30),
            ]);
        }

        if ($sampleRegistration !== null) {
            ActivityLog::factory()->byUser($editor)->forAction(
                action: 'registration.confirmed',
                module: ActivityLog::MODULE_REGISTRATIONS,
                description: "Confirmou a matrícula {$sampleRegistration->formattedCode()} com número de estudante {$sampleRegistration->student_number}.",
                subject: $sampleRegistration,
                subjectLabel: $sampleRegistration->formattedCode(),
                properties: ['student_number' => $sampleRegistration->student_number],
            )->create([
                'ip_address' => '192.168.1.14',
                'created_at' => now()->subHours(5),
            ]);
        }

        if ($samplePayment !== null) {
            ActivityLog::factory()->byUser($admin)->forAction(
                action: 'payment.confirmed',
                module: ActivityLog::MODULE_PAYMENTS,
                description: "Confirmou o pagamento {$samplePayment->invoice_number} no valor de ".number_format((float) $samplePayment->amount, 2, ',', '.').' Kz.',
                subject: $samplePayment,
                subjectLabel: $samplePayment->invoice_number,
                properties: ['receipt_number' => $samplePayment->receipt_number],
            )->create([
                'ip_address' => '192.168.1.10',
                'created_at' => now()->subHours(2),
            ]);
        }

        ActivityLog::factory()->authLogin($viewer)->create([
            'ip_address' => '192.168.1.22',
            'created_at' => now()->subMinutes(25),
        ]);
    }

    /**
     * Calcula uma data realista num mês passado (0 a 5 meses atrás) garantindo que nunca ultrapassa o momento actual.
     */
    private function dateInMonthsAgo(int $monthsAgo, int $dayOffset = 10): Carbon
    {
        $now = now();

        if ($monthsAgo <= 0) {
            $maxDayOffset = max(0, $now->day - 1);
            $safeOffset = min(max(0, $dayOffset - 1), $maxDayOffset);
            $candidate = $now->copy()->startOfMonth()->addDays($safeOffset)->setTime(9, 15);

            return $candidate->gt($now) ? $now->copy()->subMinutes(10) : $candidate;
        }

        $safeOffset = min(max(0, $dayOffset - 1), 24);

        return $now->copy()
            ->startOfMonth()
            ->subMonths($monthsAgo)
            ->addDays($safeOffset)
            ->setTime(9 + ($dayOffset % 8), 30);
    }

    /**
     * Gera uma referência de pagamento única compatível com a data contabilística do lançamento.
     */
    private function generateUniqueReference(Carbon $date): string
    {
        $prefix = 'REC-'.$date->format('Ymd').'-';

        do {
            $candidate = $prefix.str_pad((string) $this->referenceSequence, 4, '0', STR_PAD_LEFT);
            $this->referenceSequence++;
        } while (Payment::withTrashed()->where('reference', $candidate)->lockForUpdate()->exists());

        return $candidate;
    }
}
