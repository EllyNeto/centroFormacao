<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Room;
use App\Services\ActivityLogger;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Cursos (`CourseController`).
 *
 * Responsável pelo catálogo formativo do centro de formação: listagem, criação,
 * edição, visualização de detalhes com turmas associadas e eliminação segura
 * (bloqueada se existirem turmas ou inscrições vinculadas).
 *
 * @see Course Modelo de dados do curso.
 * @see ActivityLogger Para registo de auditoria de acções.
 * @see Room Modelo de dados da turma (verificação de dependências).
 */
class CourseController extends Controller
{
    /**
     * Construtor. Injecta os serviços de auditoria e de upload de imagens.
     *
     * @param  ActivityLogger  $activityLogger  Serviço de registo de actividades.
     * @param  ImageUploadService  $imageUploadService  Serviço de armazenamento de imagens.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly ImageUploadService $imageUploadService,
    ) {}

    /**
     * Lista todos os cursos ordenados pelos mais recentes com paginação.
     *
     * @return View View com a lista paginada de cursos.
     */
    public function index(): View
    {
        // Busca todos os cursos ordenados por data de criação (mais recentes primeiro).
        $courses = Course::latest()->paginate(10);

        return view('admin.course.list.index', compact('courses'));
    }

    /**
     * Exibe o formulário de criação de um novo curso.
     *
     * @return View View do formulário de cadastro de curso.
     */
    public function create(): View
    {
        return view('admin.course.create.index');
    }

    /**
     * Guarda um novo curso validado e regista a acção no histórico de actividade.
     *
     * @param  StoreCourseRequest  $request  Pedido com dados validados.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function store(StoreCourseRequest $request): RedirectResponse
    {
        // Processa o upload da imagem ilustrativa do curso na pasta `courses` do disco público.
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: null,
            directory: 'courses',
        );

        // Cria o curso com os dados validados do formulário.
        $course = Course::create($validated);

        // Regista a acção de criação no log de auditoria.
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
     *
     * @param  int  $id  Identificador único do curso.
     * @return View View do formulário de edição preenchido.
     */
    public function edit(int $id): View
    {
        // Busca o curso pelo ID ou retorna erro 404 se não existir.
        $course = Course::findOrFail($id);

        return view('admin.course.edit.index', compact('course'));
    }

    /**
     * Actualiza os dados do curso especificado e regista a alteração na auditoria.
     *
     * @param  UpdateCourseRequest  $request  Pedido com dados validados.
     * @param  int  $id  Identificador único do curso.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function update(UpdateCourseRequest $request, int $id): RedirectResponse
    {
        // Busca o curso pelo ID ou retorna erro 404 se não existir.
        $course = Course::findOrFail($id);

        // Processa eventual substituição da imagem ilustrativa, preservando a actual se não for enviada nova.
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: $course->image,
            directory: 'courses',
        );

        // Actualiza os dados do curso com os valores validados.
        $course->update($validated);

        // Regista a acção de actualização no log de auditoria.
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
     *
     * Carrega as relações rooms com teacher e classroom para exibir informações
     * completas das turmas do curso.
     *
     * @param  int  $id  Identificador único do curso.
     * @return View View com os detalhes do curso.
     */
    public function show(int $id): View
    {
        // Busca o curso pelo ID ou retorna erro 404 se não existir.
        $course = Course::findOrFail($id);

        // Carrega relações apenas se a tabela rooms existir (evita erros em testes isolados).
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $course->load(['rooms.teacher', 'rooms.classroom']);
        }

        return view('admin.course.details.index', compact('course'));
    }

    /**
     * Elimina logicamente (SoftDelete) o curso, bloqueando a remoção se houver turmas ou inscrições vinculadas.
     *
     * @param  int  $id  Identificador único do curso.
     * @return RedirectResponse Redirecciona para a listagem com resultado da operação.
     */
    public function destroy(int $id): RedirectResponse
    {
        // Busca o curso pelo ID ou retorna erro 404 se não existir.
        $course = Course::findOrFail($id);

        // Impede eliminar cursos em uso para preservar a integridade académica e financeira.
        if ($course->rooms()->exists() || $course->enrollments()->exists()) {
            return redirect()->route('course.index')
                ->with('error', 'Não é possível eliminar este curso pois existem turmas ou inscrições associadas.');
        }

        $courseName = $course->name;

        // Elimina logicamente o curso (soft delete).
        $course->delete();

        // Regista a acção de eliminação no log de auditoria.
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
