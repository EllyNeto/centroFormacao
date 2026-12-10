<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\Teacher;
use App\Services\ActivityLogger;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Formadores (`TeacherController`).
 *
 * Responsável pelo ciclo de vida completo dos formadores do centro de formação:
 * listagem paginada, criação, edição, visualização de detalhes e eliminação
 * protegida (soft delete). Inclui gestão de fotografias de perfil através do
 * serviço dedicado `ImageUploadService`.
 *
 * @see \App\Services\ImageUploadService Para tratamento de upload de imagens.
 * @see \App\Models\Teacher Modelo de dados do formador.
 * @see \App\Services\ActivityLogger Para registo de auditoria de acções.
 */
class TeacherController extends Controller
{
    /** @var ImageUploadService Serviço de upload e gestão de imagens de formadores. */
    private ImageUploadService $imageUploadService;

    /**
     * Construtor. Injeta as dependências necessárias para operações de auditoria
     * e upload de imagens.
     *
     * @param  ActivityLogger  $activityLogger  Serviço de registo de actividades no sistema.
     * @param  ImageUploadService  $imageUploadService  Serviço de upload de imagens.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        ImageUploadService $imageUploadService,
    ) {
        $this->imageUploadService = $imageUploadService;
    }

    /**
     * Lista todos os formadores registados com contagem de turmas associadas.
     *
     * A contagem de turmas só é carregada quando a tabela `rooms` existe na base
     * de dados, evitando erros em ambientes de teste ou instalações iniciais.
     *
     * @return \Illuminate\View\View View com a lista paginada de formadores.
     */
    public function index(): View
    {
        $query = Teacher::query();

        // Carrega a contagem de turmas apenas quando a tabela `rooms` está disponível.
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        $teachers = $query->latest()->paginate(10);

        return view('admin.teacher.list.index', compact('teachers'));
    }

    /**
     * Exibe o formulário de criação de um novo formador.
     *
     * @return \Illuminate\View\View View do formulário de cadastro.
     */
    public function create(): View
    {
        return view('admin.teacher.create.index');
    }

    /**
     * Regista um novo formador no sistema.
     *
     * Processa o upload opcional de fotografia através do `ImageUploadService`,
     * cria o registo no banco de dados e regista a acção no log de auditoria.
     *
     * @param  \App\Http\Requests\Teacher\StoreTeacherRequest  $request  Requête com dados validados.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com mensagem de sucesso.
     */
    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: null,
            directory: 'teachers'
        );

        $teacher = Teacher::create($validated);

        $this->activityLogger->log(
            action: 'teacher.created',
            module: ActivityLog::MODULE_TEACHERS,
            description: "Registou o formador \"{$teacher->name}\".",
            subject: $teacher,
            subjectLabel: $teacher->name,
        );

        return redirect()->route('teacher.index')
            ->with('success', 'Formador cadastrado com sucesso.');
    }

    /**
     * Apresenta os detalhes de um formador específico e as suas turmas associadas.
     *
     * Carrega as relações `rooms.course` e `rooms.classroom` para exibir os
     * cursos e salas físicas onde o formador lecciona.
     *
     * @param  int  $id  Identificador único do formador.
     * @return \Illuminate\View\View View com os detalhes do formador.
     */
    public function show(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $teacher->load(['rooms.course', 'rooms.classroom']);
        }

        return view('admin.teacher.details.index', compact('teacher'));
    }

    /**
     * Exibe o formulário de edição de um formador existente.
     *
     * @param  int  $id  Identificador único do formador.
     * @return \Illuminate\View\View View do formulário de edição preenchido.
     */
    public function edit(int $id): View
    {
        $teacher = Teacher::findOrFail($id);

        return view('admin.teacher.edit.index', compact('teacher'));
    }

    /**
     * Actualiza os dados de um formador existente.
     *
     * Substitui a fotografia anterior quando um novo ficheiro é enviado, através
     * do `ImageUploadService`. Regista a alteração no log de auditoria.
     *
     * @param  \App\Http\Requests\Teacher\UpdateTeacherRequest  $request  Requête com dados validados.
     * @param  int  $id  Identificador único do formador.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com mensagem de sucesso.
     */
    public function update(UpdateTeacherRequest $request, int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: $teacher->image,
            directory: 'teachers'
        );

        $teacher->update($validated);

        $this->activityLogger->log(
            action: 'teacher.updated',
            module: ActivityLog::MODULE_TEACHERS,
            description: "Actualizou o formador \"{$teacher->name}\".",
            subject: $teacher,
            subjectLabel: $teacher->name,
        );

        return redirect()->route('teacher.index')
            ->with('success', 'Formador actualizado com sucesso.');
    }

    /**
     * Elimina logicamente (SoftDelete) um formador.
     *
     * Bloqueia a eliminação se o formador estiver alocado a pelo menos uma turma,
     * preservando a integridade dos dados académicos.
     *
     * @param  int  $id  Identificador único do formador.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com resultado da operação.
     */
    public function destroy(int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        if (class_exists(Room::class) && Schema::hasTable('rooms') && $teacher->rooms()->exists()) {
            return redirect()->route('teacher.index')
                ->with('error', 'Não é possível eliminar este formador pois existem turmas associadas.');
        }

        $teacherName = $teacher->name;
        $teacher->delete();

        $this->activityLogger->log(
            action: 'teacher.deleted',
            module: ActivityLog::MODULE_TEACHERS,
            description: "Eliminou o formador \"{$teacherName}\".",
            subject: $teacher,
            subjectLabel: $teacherName,
        );

        return redirect()->route('teacher.index')
            ->with('success', 'Formador eliminado com sucesso.');
    }
}
