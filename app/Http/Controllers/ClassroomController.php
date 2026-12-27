<?php

namespace App\Http\Controllers;

use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Room;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Salas de Aula (`classroomController`).
 *
 * Gere os espaços físicos do centro (número, capacidade e descrição), sincroniza
 * automaticamente a lotação máxima das turmas associadas e protege contra eliminação
 * enquanto existirem turmas abertas ou em curso.
 */
class ClassroomController extends Controller
{
    /**
     * Injecta o serviço de registo de actividades de auditoria.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista as salas de aula com filtros opcionais e contagem de turmas associadas.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Carrega as salas filtradas para a tabela unificada (paginação gerida pelo DataTables).
        $classrooms = $query->get();

        return view('admin.classroom.list.index', [
            'classrooms' => $classrooms,
            'search' => $filters['search'],
            'minCapacity' => $filters['min_capacity'],
            'occupancyFilter' => $filters['occupancy'],
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 das salas de aula respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $classrooms = $query->get();

        $totals = [
            'total' => $classrooms->count(),
            'total_capacity' => (int) $classrooms->sum('capacity'),
            'with_rooms' => $classrooms->filter(static fn (Classroom $classroom): bool => (int) ($classroom->rooms_count ?? 0) > 0)->count(),
            'without_rooms' => $classrooms->filter(static fn (Classroom $classroom): bool => (int) ($classroom->rooms_count ?? 0) === 0)->count(),
        ];

        return view('admin.classroom.report.print', compact(
            'classrooms',
            'filters',
            'totals',
        ));
    }

    /**
     * Exporta o relatório de salas de aula filtradas em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $classrooms = $query->get();
        $filename = 'relatorio-salas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($classrooms): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Sala',
                'Capacidade (Lugares)',
                'Turmas Alocadas',
                'Descrição',
                'Criado Em',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($classrooms as $classroom) {
                fputcsv($handle, [
                    'Sala '.$classroom->number_of_classroom,
                    (int) $classroom->capacity,
                    (int) ($classroom->rooms_count ?? 0),
                    $sanitizeCsv($classroom->description ?: '-'),
                    $classroom->created_at ? $classroom->created_at->format('d/m/Y') : '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de salas de aula partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Classroom>, 1: array{search: string, min_capacity: int|null, occupancy: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $rawMinCapacity = $request->integer('min_capacity');
        $minCapacity = $rawMinCapacity > 0 ? $rawMinCapacity : null;
        $rawOccupancy = trim($request->string('occupancy')->toString());
        $occupancyFilter = in_array($rawOccupancy, ['with_rooms', 'without_rooms'], true) ? $rawOccupancy : '';

        $hasRoomsTable = class_exists(Room::class) && Schema::hasTable('rooms');

        $query = Classroom::query()->latest();

        if ($hasRoomsTable) {
            $query->withCount('rooms');
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('number_of_classroom', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($minCapacity !== null) {
            $query->where('capacity', '>=', $minCapacity);
        }

        if ($hasRoomsTable && $occupancyFilter === 'with_rooms') {
            $query->whereHas('rooms');
        } elseif ($hasRoomsTable && $occupancyFilter === 'without_rooms') {
            $query->whereDoesntHave('rooms');
        }

        return [$query, [
            'search' => $search,
            'min_capacity' => $minCapacity,
            'occupancy' => $occupancyFilter,
        ]];
    }

    /**
     * Exibe o formulário de cadastro de uma nova sala física.
     */
    public function create(): View
    {
        return view('admin.classroom.create.index');
    }

    /**
     * Regista uma nova sala de aula e grava o evento no histórico de actividade.
     */
    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        // Persiste a nova sala física com os dados validados
        $classroom = Classroom::create($request->validated());

        $classroomLabel = "Sala {$classroom->number_of_classroom}";

        // Regista a criação da sala no log de auditoria
        $this->activityLogger->log(
            action: 'classroom.created',
            module: ActivityLog::MODULE_CLASSROOMS,
            description: "Registou a {$classroomLabel} (capacidade: {$classroom->capacity}).",
            subject: $classroom,
            subjectLabel: $classroomLabel,
        );

        return redirect()->route('classroom.index')
            ->with('success', 'Sala cadastrada com sucesso.');
    }

    /**
     * Apresenta os detalhes da sala e as turmas associadas com os respectivos cursos e formadores.
     */
    public function show(int $id): View
    {
        // Procura a sala solicitada ou devolve 404
        $classroom = Classroom::findOrFail($id);

        // Carrega as turmas associadas com curso e formador para exibição na ficha
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->load(['rooms.course', 'rooms.teacher']);
        }

        return view('admin.classroom.details.index', compact('classroom'));
    }

    /**
     * Exibe o formulário de edição de uma sala existente.
     */
    public function edit(int $id): View
    {
        $classroom = Classroom::findOrFail($id);

        return view('admin.classroom.edit.index', compact('classroom'));
    }

    /**
     * Actualiza os dados da sala e propaga a nova capacidade às turmas vinculadas.
     */
    public function update(UpdateClassroomRequest $request, int $id): RedirectResponse
    {
        // Obtém a sala e aplica as alterações validadas
        $classroom = Classroom::findOrFail($id);
        $classroom->update($request->validated());

        // Mantém `max_capacity` das turmas sempre alinhada com a capacidade física real da sala.
        if ($classroom->wasChanged('capacity') && class_exists(Room::class) && Schema::hasTable('rooms')) {
            $classroom->rooms()->update(['max_capacity' => $classroom->capacity]);
        }

        $classroomLabel = "Sala {$classroom->number_of_classroom}";

        // Regista a actualização na trilha de auditoria
        $this->activityLogger->log(
            action: 'classroom.updated',
            module: ActivityLog::MODULE_CLASSROOMS,
            description: "Actualizou a {$classroomLabel} (capacidade: {$classroom->capacity}).",
            subject: $classroom,
            subjectLabel: $classroomLabel,
        );

        return redirect()->route('classroom.index')
            ->with('success', 'Sala actualizada com sucesso.');
    }

    /**
     * Elimina logicamente (SoftDelete) a sala caso não possua turmas activas,
     * desvinculando previamente turmas já concluídas.
     */
    public function destroy(int $id): RedirectResponse
    {
        $classroom = Classroom::findOrFail($id);

        // Impede eliminar salas com turmas abertas ou em curso e desvincula as concluídas
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            if ($classroom->rooms()->whereIn('status', ['Aberta', 'Em curso'])->exists()) {
                return redirect()->route('classroom.index')
                    ->with('error', 'Não é possível eliminar esta sala pois existem turmas abertas ou em curso associadas.');
            }

            // Preserva turmas concluídas removendo apenas a referência para a sala eliminada.
            if ($classroom->rooms()->exists()) {
                $classroom->rooms()->update(['classroom_id' => null]);
            }
        }

        // Executa a eliminação lógica e regista o evento na auditoria
        $classroomLabel = "Sala {$classroom->number_of_classroom}";
        $classroom->delete();

        $this->activityLogger->log(
            action: 'classroom.deleted',
            module: ActivityLog::MODULE_CLASSROOMS,
            description: "Eliminou a {$classroomLabel}.",
            subject: $classroom,
            subjectLabel: $classroomLabel,
        );

        return redirect()->route('classroom.index')
            ->with('success', 'Sala eliminada com sucesso.');
    }
}
