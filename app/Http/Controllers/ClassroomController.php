<?php

namespace App\Http\Controllers;

use App\Http\Requests\Classroom\StoreClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Models\ActivityLog;
use App\Models\Classroom;
use App\Models\Room;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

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
     * Lista as salas de aula com a contagem de turmas associadas.
     */
    public function index(): View
    {
        $query = Classroom::query();

        // Carrega a contagem de turmas associadas quando a tabela `rooms` estiver disponível
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        // Pagina as salas da mais recente para a mais antiga
        $classrooms = $query->latest()->paginate(10);

        return view('admin.classroom.list.index', compact('classrooms'));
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
