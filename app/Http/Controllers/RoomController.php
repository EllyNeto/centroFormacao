<?php

namespace App\Http\Controllers;

use App\Http\Requests\Room\StoreRoomRequest;
use App\Http\Requests\Room\UpdateRoomRequest;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Turmas e Listas Nominais (`roomController`).
 *
 * Unifica o CRUD das turmas com o controlo operacional das listas de formandos:
 * filtros por curso/turno/estado, contagem de confirmados vs. pendentes,
 * lista nominal A4 para impressão/PDF e exportação directa em CSV.
 */
class RoomController extends Controller
{
    /**
     * Injecta o serviço de registo de actividades de auditoria.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista as turmas com filtros combinados e contagens de formandos confirmados e pendentes.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $rooms = $query->get();
        $courses = Course::orderBy('name')->get(['id', 'name']);
        $teachers = Teacher::orderBy('name')->get(['id', 'name']);

        // Resumo global de formandos confirmados vs. pendentes de pagamento nas turmas.
        $totalConfirmedStudents = Registration::whereIn('status', [
            Registration::STATUS_ACTIVE,
            Registration::STATUS_COMPLETED,
        ])->count();
        $totalPendingStudents = Registration::where('status', Registration::STATUS_PENDING)->count();

        return view('admin.room.list.index', [
            'rooms' => $rooms,
            'courses' => $courses,
            'teachers' => $teachers,
            'search' => $filters['search'],
            'courseFilter' => $filters['course_id'],
            'teacherFilter' => $filters['teacher_id'],
            'statusFilter' => $filters['status'],
            'shiftFilter' => $filters['shift'],
            'totalConfirmedStudents' => $totalConfirmedStudents,
            'totalPendingStudents' => $totalPendingStudents,
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 das turmas respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $rooms = $query->get();

        $selectedCourseName = $filters['course_id'] !== null
            ? (Course::where('id', $filters['course_id'])->value('name') ?? 'N/A')
            : 'Todos';

        $selectedTeacherName = $filters['teacher_id'] !== null
            ? (Teacher::where('id', $filters['teacher_id'])->value('name') ?? 'N/A')
            : 'Todos';

        $totals = [
            'total' => $rooms->count(),
            'active_rooms' => $rooms->whereIn('status', ['Aberta', 'Em curso'])->count(),
            'confirmed_students' => (int) $rooms->sum('confirmed_registrations_count'),
            'total_capacity' => (int) $rooms->sum('max_capacity'),
        ];

        $statusStats = collect(['Aberta', 'Em curso', 'Concluída'])->map(static fn (string $status): array => [
            'status' => $status,
            'count' => $rooms->where('status', $status)->count(),
        ]);

        $shiftStats = collect(['Manhã', 'Tarde', 'Noite'])->map(static fn (string $shift): array => [
            'shift' => $shift,
            'count' => $rooms->where('shift', $shift)->count(),
        ]);

        return view('admin.room.report.print', compact(
            'rooms',
            'filters',
            'selectedCourseName',
            'selectedTeacherName',
            'totals',
            'statusStats',
            'shiftStats',
        ));
    }

    /**
     * Exporta o relatório geral de turmas filtradas em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $rooms = $query->get();
        $filename = 'relatorio-turmas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($rooms): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Turma',
                'Curso',
                'Formador',
                'Sala',
                'Turno',
                'Horário',
                'Confirmados',
                'Pendentes',
                'Capacidade',
                'Estado',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($rooms as $room) {
                $schedule = ($room->start_time && $room->end_time)
                    ? substr((string) $room->start_time, 0, 5).' - '.substr((string) $room->end_time, 0, 5)
                    : '-';

                fputcsv($handle, [
                    $sanitizeCsv($room->name),
                    $sanitizeCsv($room->course->name ?? 'N/A'),
                    $sanitizeCsv($room->teacher->name ?? 'Não atribuído'),
                    $room->classroom ? 'Sala '.$room->classroom->number_of_classroom : 'N/D',
                    $sanitizeCsv($room->shift),
                    $schedule,
                    (int) ($room->confirmed_registrations_count ?? 0),
                    (int) ($room->pending_registrations_count ?? 0),
                    (int) $room->max_capacity,
                    $sanitizeCsv($room->status),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de turmas partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Room>, 1: array{search: string, course_id: int|null, teacher_id: int|null, status: string, shift: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $courseFilter = $request->integer('course_id') ?: null;
        $teacherFilter = $request->integer('teacher_id') ?: null;
        $rawStatus = trim($request->string('status')->toString());
        $statusFilter = in_array($rawStatus, ['Aberta', 'Em curso', 'Concluída'], true) ? $rawStatus : '';
        $rawShift = trim($request->string('shift')->toString());
        $shiftFilter = in_array($rawShift, ['Manhã', 'Tarde', 'Noite'], true) ? $rawShift : '';

        // Carrega contagens separadas para exibir ocupação confirmada e pendências sem N+1.
        $query = Room::with(['course', 'teacher', 'classroom'])
            ->withCount([
                'registrations' => fn ($q) => $q->where('status', '!=', Registration::STATUS_CANCELED),
                'confirmedRegistrations',
                'pendingRegistrations',
            ])
            ->latest();

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where('name', 'like', $like);
        }

        if ($courseFilter !== null) {
            $query->where('course_id', $courseFilter);
        }

        if ($teacherFilter !== null) {
            $query->where('teacher_id', $teacherFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($shiftFilter !== '') {
            $query->where('shift', $shiftFilter);
        }

        return [$query, [
            'search' => $search,
            'course_id' => $courseFilter,
            'teacher_id' => $teacherFilter,
            'status' => $statusFilter,
            'shift' => $shiftFilter,
        ]];
    }

    /**
     * Exibe o formulário de criação de nova turma.
     */
    public function create(): View
    {
        // Carrega apenas cursos activos, além dos formadores e salas disponíveis
        $courses = Course::where('status', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $classrooms = Classroom::orderBy('number_of_classroom')->get();

        return view('admin.room.create.index', compact('courses', 'teachers', 'classrooms'));
    }

    /**
     * Guarda uma nova turma herdando automaticamente a capacidade máxima da sala física atribuída.
     */
    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Verifica conflitos de horário na sala física ou na agenda do formador
        $conflict = $this->findScheduleConflict($validated);
        if ($conflict !== null) {
            return back()
                ->withInput()
                ->withErrors([$conflict['field'] => $conflict['message']]);
        }

        // A lotação máxima da turma acompanha sempre a capacidade física da sala escolhida.
        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $validated['max_capacity'] = $classroom->capacity;
        $validated['status'] = 'Aberta';

        // Cria a turma e regista a acção na auditoria
        $room = Room::create($validated);

        $this->activityLogger->log(
            action: 'room.created',
            module: ActivityLog::MODULE_ROOMS,
            description: "Registou a turma \"{$room->name}\" (turno {$room->shift}).",
            subject: $room,
            subjectLabel: $room->name,
        );

        return redirect()->route('room.index')
            ->with('success', 'Turma cadastrada com sucesso.');
    }

    /**
     * Apresenta os detalhes da turma, lotação, horário e lista completa de matrículas alocadas.
     */
    public function show(int $id): View
    {
        $room = $this->findRoomWithRelations($id);

        return view('admin.room.details.index', compact('room'));
    }

    /**
     * Renderiza a Lista Nominal da turma formatada em A4 para impressão ou Guardar em PDF.
     *
     * Por defeito (`filter=confirmados`), lista apenas formandos com matrícula confirmada
     * (pagamento validado). O parâmetro `?filter=todos` permite incluir também os pendentes.
     */
    public function printStudents(Request $request, int $id): View
    {
        $room = $this->findRoomWithRelations($id);
        $filter = $request->string('filter')->toString() === 'todos' ? 'todos' : 'confirmados';

        // Ordena alfabeticamente pelo nome completo do formando e ignora matrículas canceladas.
        $allRegistrations = $room->registrations
            ->where('status', '!=', Registration::STATUS_CANCELED)
            ->sortBy(fn (Registration $registration): string => strtolower((string) ($registration->enrollment?->name ?? '')))
            ->values();

        // Contabiliza confirmados vs. pendentes e aplica o filtro escolhido para impressão
        $confirmedCount = $allRegistrations->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count();
        $pendingCount = $allRegistrations->filter(fn (Registration $registration): bool => $registration->isPending())->count();

        $filteredRegistrations = $filter === 'todos'
            ? $allRegistrations
            : $allRegistrations->filter(fn (Registration $registration): bool => $registration->isConfirmed())->values();

        return view('admin.room.details.listOfStudents', compact(
            'room',
            'filteredRegistrations',
            'filter',
            'confirmedCount',
            'pendingCount',
        ));
    }

    /**
     * Exporta a lista nominal da turma em formato CSV directamente via streaming HTTP.
     *
     * Escreve o BOM UTF-8 (`\xEF\xBB\xBF`) e usa ponto-e-vírgula (`;`) como separador
     * para garantir compatibilidade directa com o Microsoft Excel em português (acentuação e colunas).
     */
    public function exportStudents(Request $request, int $id): StreamedResponse
    {
        $room = $this->findRoomWithRelations($id);
        $filter = $request->string('filter')->toString() === 'todos' ? 'todos' : 'confirmados';

        $registrations = $room->registrations
            ->where('status', '!=', Registration::STATUS_CANCELED)
            ->when(
                $filter === 'confirmados',
                fn ($collection) => $collection->filter(fn (Registration $registration): bool => $registration->isConfirmed())
            )
            ->sortBy(fn (Registration $registration): string => strtolower((string) ($registration->enrollment?->name ?? '')))
            ->values();

        // Higieniza o nome da turma para gerar um nome de ficheiro seguro.
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', $room->name) ?: 'turma-'.$room->id;
        $filename = 'lista-turma-'.strtolower($safeName).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($registrations, $room): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // BOM UTF-8 para preservação de acentos ao abrir no Excel.
            fwrite($output, "\xEF\xBB\xBF");

            // Cabeçalho descritivo da turma e nomes das colunas.
            fputcsv($output, ['Turma', $room->name, 'Curso', $room->course?->name ?? 'N/A', 'Turno', $room->shift], ';');
            fputcsv($output, [], ';');
            fputcsv($output, [
                'Nº',
                'Nº Estudante',
                'Código Matrícula',
                'Nome Completo',
                'Género',
                'BI / Identificação',
                'Telefone',
                'Email',
                'Ano Lectivo',
                'Estado Matrícula',
                'Estado Pagamento',
                'Confirmada Em',
            ], ';');

            // Escreve uma linha CSV para cada formando incluído na lista filtrada
            foreach ($registrations as $index => $registration) {
                fputcsv($output, [
                    $index + 1,
                    $registration->student_number ?? '-',
                    $registration->formattedCode(),
                    $registration->enrollment?->name ?? 'N/A',
                    $registration->enrollment?->gender ?? 'Não especificado',
                    $registration->enrollment?->number_of_identify ?? '-',
                    $registration->enrollment?->phone ?? '-',
                    $registration->enrollment?->email ?? '-',
                    $registration->academic_year,
                    $registration->status,
                    $registration->enrollment?->paymentStatusLabel() ?? 'Por Pagar',
                    $registration->confirmed_at ? $registration->confirmed_at->format('d/m/Y H:i') : '-',
                ], ';');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exibe o formulário de edição de uma turma existente.
     */
    public function edit(int $id): View
    {
        $room = Room::findOrFail($id);
        $courses = Course::where('status', true)
            ->orWhere('id', $room->course_id)
            ->orderBy('name')
            ->get();
        $teachers = Teacher::orderBy('name')->get();
        $classrooms = Classroom::orderBy('number_of_classroom')->get();

        return view('admin.room.edit.index', compact('room', 'courses', 'teachers', 'classrooms'));
    }

    /**
     * Actualiza os dados da turma e sincroniza `max_capacity` com a sala física seleccionada.
     */
    public function update(UpdateRoomRequest $request, int $id): RedirectResponse
    {
        $room = Room::findOrFail($id);
        $validated = $request->validated();

        // Verifica conflitos de sala/formador quando a turma permanece activa (não concluída)
        if ($validated['status'] !== 'Concluída') {
            $conflict = $this->findScheduleConflict($validated, $room->id);
            if ($conflict !== null) {
                return back()
                    ->withInput()
                    ->withErrors([$conflict['field'] => $conflict['message']]);
            }
        }

        // Sincroniza a capacidade da turma com a sala física seleccionada e actualiza o registo
        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $validated['max_capacity'] = $classroom->capacity;

        $room->update($validated);

        // Regista a actualização na auditoria
        $this->activityLogger->log(
            action: 'room.updated',
            module: ActivityLog::MODULE_ROOMS,
            description: "Actualizou a turma \"{$room->name}\" (estado: {$room->status}).",
            subject: $room,
            subjectLabel: $room->name,
        );

        return redirect()->route('room.index')
            ->with('success', 'Turma actualizada com sucesso.');
    }

    /**
     * Verifica conflitos de horário na mesma sala física ou com o mesmo formador.
     *
     * Regras:
     * - Ignora turmas com estado `Concluída` e a própria turma (em edição);
     * - Exige intersecção de dias da semana, sobreposição estrita de horário
     *   (adjacência como 08:00–10:00 e 10:00–12:00 não conflita) e sobreposição
     *   do intervalo de datas `[start_date, end_date]` quando definido.
     *
     * @param  array<string, mixed>  $validated
     * @return array{field: string, message: string}|null
     */
    private function findScheduleConflict(array $validated, ?int $ignoreRoomId = null): ?array
    {
        // Normaliza os parâmetros de sala, formador, dias da semana, horas e intervalo de datas
        $classroomId = (int) $validated['classroom_id'];
        $teacherId = (int) $validated['teacher_id'];
        $days = array_values((array) ($validated['days_of_week'] ?? []));
        $startTime = substr((string) $validated['start_time'], 0, 5);
        $endTime = substr((string) $validated['end_time'], 0, 5);
        $startDate = ! empty($validated['start_date']) ? (string) $validated['start_date'] : null;
        $endDate = ! empty($validated['end_date']) ? (string) $validated['end_date'] : null;

        // Procura apenas turmas activas que partilhem a mesma sala física ou o mesmo formador
        $candidates = Room::query()
            ->where('status', '!=', 'Concluída')
            ->when($ignoreRoomId !== null, fn ($query) => $query->where('id', '!=', $ignoreRoomId))
            ->where(function ($query) use ($classroomId, $teacherId): void {
                $query->where('classroom_id', $classroomId)
                    ->orWhere('teacher_id', $teacherId);
            })
            ->get(['id', 'name', 'classroom_id', 'teacher_id', 'days_of_week', 'start_time', 'end_time', 'start_date', 'end_date']);

        // Avalia intersecção de dias, sobreposição horária e cruzamento de datas em cada candidata
        foreach ($candidates as $other) {
            $otherDays = is_array($other->days_of_week) ? $other->days_of_week : [];
            if (empty(array_intersect($days, $otherDays))) {
                continue;
            }

            $otherStart = substr((string) $other->start_time, 0, 5);
            $otherEnd = substr((string) $other->end_time, 0, 5);

            // Sobreposição estrita de horas (adjacência não conflita).
            if (! ($startTime < $otherEnd && $endTime > $otherStart)) {
                continue;
            }

            $otherStartDate = $other->start_date?->format('Y-m-d');
            $otherEndDate = $other->end_date?->format('Y-m-d');

            // Se ambos os períodos têm datas definidas e não se cruzam, não há conflito.
            if ($startDate !== null && $otherEndDate !== null && $startDate > $otherEndDate) {
                continue;
            }
            if ($endDate !== null && $otherStartDate !== null && $endDate < $otherStartDate) {
                continue;
            }

            // Devolve o conflito indicando se ocorreu por sala física ocupada ou por formador ocupado
            if ((int) $other->classroom_id === $classroomId) {
                return [
                    'field' => 'classroom_id',
                    'message' => "Conflito de horário: a sala seleccionada já está ocupada pela turma \"{$other->name}\" ({$otherStart}–{$otherEnd}).",
                ];
            }

            return [
                'field' => 'teacher_id',
                'message' => "Conflito de horário: o formador seleccionado já está alocado à turma \"{$other->name}\" ({$otherStart}–{$otherEnd}).",
            ];
        }

        return null;
    }

    /**
     * Elimina logicamente (SoftDelete) a turma especificada.
     */
    public function destroy(int $id): RedirectResponse
    {
        $room = Room::findOrFail($id);

        // Bloqueia eliminação caso existam matrículas associadas à turma
        if ($room->registrations()->exists()) {
            return redirect()->route('room.index')
                ->with('error', 'Não é possível eliminar esta turma pois existem matrículas associadas.');
        }

        // Executa a eliminação lógica e regista na auditoria
        $roomName = $room->name;
        $room->delete();

        $this->activityLogger->log(
            action: 'room.deleted',
            module: ActivityLog::MODULE_ROOMS,
            description: "Eliminou a turma \"{$roomName}\".",
            subject: $room,
            subjectLabel: $roomName,
        );

        return redirect()->route('room.index')
            ->with('success', 'Turma eliminada com sucesso.');
    }

    /**
     * Carrega a turma com todas as relações necessárias para detalhes, lista nominal e exportação.
     */
    private function findRoomWithRelations(int $id): Room
    {
        $room = Room::with([
            'course',
            'teacher',
            'classroom',
            'registrations.enrollment.course',
            'registrations.enrollment.payments',
            'registrations.payments',
        ])->withCount([
            'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
        ])->findOrFail($id);

        // Mantém a relação `students` vazia em memória por compatibilidade com `occupiedSeats()`.
        $room->setRelation('students', collect());

        return $room;
    }
}
