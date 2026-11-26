<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Turmas e Listas Nominais (`roomController`).
 *
 * Unifica o CRUD das turmas com o controlo operacional das listas de formandos:
 * filtros por curso/turno/estado, contagem de confirmados vs. pendentes,
 * pauta nominal A4 para impressão/PDF e exportação directa em CSV.
 */
class roomController extends Controller
{
    /**
     * Lista as turmas com filtros combinados e contagens de formandos confirmados e pendentes.
     */
    public function index(Request $request): View
    {
        $courseFilter = $request->integer('course_id') ?: null;
        $statusFilter = $request->string('status')->toString();
        $shiftFilter = $request->string('shift')->toString();

        // Carrega contagens separadas para exibir ocupação confirmada e pendências sem N+1.
        $query = Room::with(['course', 'teacher', 'classroom'])
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
                'confirmedRegistrations',
                'pendingRegistrations',
            ])
            ->latest();

        if ($courseFilter !== null) {
            $query->where('course_id', $courseFilter);
        }

        if ($statusFilter !== '' && in_array($statusFilter, ['Aberta', 'Em curso', 'Concluída'], true)) {
            $query->where('status', $statusFilter);
        }

        if ($shiftFilter !== '' && in_array($shiftFilter, ['Manhã', 'Tarde', 'Pós-Laboral'], true)) {
            $query->where('shift', $shiftFilter);
        }

        $rooms = $query->paginate(10)->withQueryString();
        $courses = Course::orderBy('name')->get(['id', 'name']);

        // Resumo global de formandos confirmados vs. pendentes de pagamento nas turmas.
        $totalConfirmedStudents = Registration::whereIn('status', [
            Registration::STATUS_ACTIVE,
            Registration::STATUS_COMPLETED,
        ])->count();
        $totalPendingStudents = Registration::where('status', Registration::STATUS_PENDING)->count();

        return view('admin.room.list.index', compact(
            'rooms',
            'courses',
            'courseFilter',
            'statusFilter',
            'shiftFilter',
            'totalConfirmedStudents',
            'totalPendingStudents',
        ));
    }

    /**
     * Exibe o formulário de criação de nova turma.
     */
    public function create(): View
    {
        $courses = Course::where('status', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $classrooms = Classroom::orderBy('number_of_classroom')->get();

        return view('admin.room.create.index', compact('courses', 'teachers', 'classrooms'));
    }

    /**
     * Guarda uma nova turma herdando automaticamente a capacidade máxima da sala física atribuída.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => [
                'string',
                Rule::in([
                    'Segunda-feira',
                    'Terça-feira',
                    'Quarta-feira',
                    'Quinta-feira',
                    'Sexta-feira',
                    'Sábado',
                ]),
            ],
        ]);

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

        Room::create($validated);

        return redirect()->route('room.index')
            ->with('success', 'Turma criada com sucesso.');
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
     * Renderiza a Pauta / Lista Nominal da turma formatada em A4 para impressão ou Guardar em PDF.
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
                'BI / Identificação',
                'Telefone',
                'Email',
                'Ano Lectivo',
                'Estado Matrícula',
                'Estado Pagamento',
                'Confirmada Em',
            ], ';');

            foreach ($registrations as $index => $registration) {
                fputcsv($output, [
                    $index + 1,
                    $registration->student_number ?? '-',
                    $registration->formattedCode(),
                    $registration->enrollment?->name ?? 'N/A',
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
    public function update(Request $request, int $id): RedirectResponse
    {
        $room = Room::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'teacher_id' => ['required', 'integer', 'exists:teachers,id'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'status' => ['required', Rule::in(['Aberta', 'Em curso', 'Concluída'])],
            'shift' => ['required', Rule::in(['Manhã', 'Tarde', 'Pós-Laboral'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => [
                'string',
                Rule::in([
                    'Segunda-feira',
                    'Terça-feira',
                    'Quarta-feira',
                    'Quinta-feira',
                    'Sexta-feira',
                    'Sábado',
                ]),
            ],
        ]);

        if ($validated['status'] !== 'Concluída') {
            $conflict = $this->findScheduleConflict($validated, $room->id);
            if ($conflict !== null) {
                return back()
                    ->withInput()
                    ->withErrors([$conflict['field'] => $conflict['message']]);
            }
        }

        $classroom = Classroom::findOrFail($validated['classroom_id']);
        $validated['max_capacity'] = $classroom->capacity;

        $room->update($validated);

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
        $classroomId = (int) $validated['classroom_id'];
        $teacherId = (int) $validated['teacher_id'];
        $days = array_values((array) ($validated['days_of_week'] ?? []));
        $startTime = substr((string) $validated['start_time'], 0, 5);
        $endTime = substr((string) $validated['end_time'], 0, 5);
        $startDate = ! empty($validated['start_date']) ? (string) $validated['start_date'] : null;
        $endDate = ! empty($validated['end_date']) ? (string) $validated['end_date'] : null;

        $candidates = Room::query()
            ->where('status', '!=', 'Concluída')
            ->when($ignoreRoomId !== null, fn ($query) => $query->where('id', '!=', $ignoreRoomId))
            ->where(function ($query) use ($classroomId, $teacherId): void {
                $query->where('classroom_id', $classroomId)
                    ->orWhere('teacher_id', $teacherId);
            })
            ->get(['id', 'name', 'classroom_id', 'teacher_id', 'days_of_week', 'start_time', 'end_time', 'start_date', 'end_date']);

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

        if ($room->registrations()->exists()) {
            return redirect()->route('room.index')
                ->with('error', 'Não é possível eliminar esta turma pois existem matrículas associadas.');
        }

        $room->delete();

        return redirect()->route('room.index')
            ->with('success', 'Turma eliminada com sucesso.');
    }

    /**
     * Carrega a turma com todas as relações necessárias para detalhes, pauta e exportação.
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
