<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Room;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Cursos (`courseController`).
 *
 * Gere o catálogo formativo do centro (listagem, criação, edição,
 * visualização de detalhes com turmas associadas e eliminação segura).
 */
class CourseController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista todos os cursos ordenados pelos mais recentes com paginação.
     */
    public function index(): View
    {
        $courses = Course::latest()->paginate(10);

        return view('admin.course.list.index', compact('courses'));
    }

    /**
     * Exibe o formulário de criação de um novo curso.
     */
    public function create(): View
    {
        return view('admin.course.create.index');
    }

    /**
     * Guarda um novo curso validado e regista a acção no histórico de actividade.
     */
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        $course = Course::create($request->validated());

        $this->activityLogger->log(
            action: 'course.created',
            module: ActivityLog::MODULE_COURSES,
            description: "Registou o curso \"{$course->name}\".",
            subject: $course,
            subjectLabel: $course->name,
        );

        return redirect()->route('course.index')
            ->with('success', 'Curso cadastrado com sucesso.');
    }

    /**
     * Exibe o formulário de edição de um curso existente.
     */
    public function edit(int $id): View
    {
        $course = Course::findOrFail($id);

        return view('admin.course.edit.index', compact('course'));
    }

    /**
     * Actualiza os dados do curso especificado e regista a alteração na auditoria.
     */
    public function update(UpdateCourseRequest $request, int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);
        $course->update($request->validated());

        $this->activityLogger->log(
            action: 'course.updated',
            module: ActivityLog::MODULE_COURSES,
            description: "Actualizou o curso \"{$course->name}\".",
            subject: $course,
            subjectLabel: $course->name,
        );

        return redirect()->route('course.index')
            ->with('success', 'Curso actualizado com sucesso.');
    }

    /**
     * Apresenta os detalhes do curso e as respectivas turmas, formadores e salas associadas.
     */
    public function show(int $id): View
    {
        $course = Course::findOrFail($id);

        // Protege o carregamento caso a tabela `rooms` ainda não exista em testes isolados.
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $course->load(['rooms.teacher', 'rooms.classroom']);
        }

        return view('admin.course.details.index', compact('course'));
    }

    /**
     * Elimina logicamente (SoftDelete) o curso, bloqueando a remoção se houver turmas ou inscrições vinculadas.
     */
    public function destroy(int $id): RedirectResponse
    {
        $course = Course::findOrFail($id);

        // Impede eliminar cursos em uso para preservar a integridade académica e financeira.
        if ($course->rooms()->exists() || $course->enrollments()->exists()) {
            return redirect()->route('course.index')
                ->with('error', 'Não é possível eliminar este curso pois existem turmas ou inscrições associadas.');
        }

        $courseName = $course->name;
        $course->delete();

        $this->activityLogger->log(
            action: 'course.deleted',
            module: ActivityLog::MODULE_COURSES,
            description: "Eliminou o curso \"{$courseName}\".",
            subject: $course,
            subjectLabel: $courseName,
        );

        return redirect()->route('course.index')
            ->with('success', 'Curso eliminado com sucesso.');
    }
}
