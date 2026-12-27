<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\StoreTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Models\ActivityLog;
use App\Models\Room;
use App\Models\Teacher;
use App\Services\ActivityLogger;
use App\Services\EmailNotificationService;
use App\Services\ImageUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Formadores (`TeacherController`).
 *
 * Responsável pelo ciclo de vida completo dos formadores do centro de formação:
 * listagem paginada, criação, edição, visualização de detalhes e eliminação
 * protegida (soft delete). Inclui gestão de fotografias de perfil através do
 * serviço dedicado `ImageUploadService`.
 *
 * @see ImageUploadService Para tratamento de upload de imagens.
 * @see Teacher Modelo de dados do formador.
 * @see ActivityLogger Para registo de auditoria de acções.
 */
class TeacherController extends Controller
{
    /** @var ImageUploadService Serviço de upload e gestão de imagens de formadores. */
    private ImageUploadService $imageUploadService;

    /**
     * Construtor. Injecta as dependências necessárias para operações de auditoria
     * e upload de imagens.
     *
     * @param  ActivityLogger  $activityLogger  Serviço de registo de actividades no sistema.
     * @param  ImageUploadService  $imageUploadService  Serviço de upload de imagens.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        ImageUploadService $imageUploadService,
        private readonly EmailNotificationService $emailService,
    ) {
        $this->imageUploadService = $imageUploadService;
    }

    /**
     * Lista todos os formadores registados com filtros opcionais e contagem de turmas associadas.
     *
     * A contagem de turmas só é carregada quando a tabela `rooms` existe na base
     * de dados, evitando erros em ambientes de teste ou instalações iniciais.
     *
     * @param  Request  $request  Pedido HTTP com parâmetros de filtro.
     * @return View View com a lista paginada e filtrada de formadores.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Carrega os formadores filtrados para a tabela unificada (paginação gerida pelo DataTables).
        $teachers = $query->get();

        // Carrega especializações distintas disponíveis para o selector de filtro.
        $specializations = Teacher::query()
            ->get(['specialization', 'specialization_2', 'specialization_3'])
            ->flatMap(static fn (Teacher $teacher): array => $teacher->specializations())
            ->unique()
            ->sort()
            ->values();

        return view('admin.teacher.list.index', [
            'teachers' => $teachers,
            'specializations' => $specializations,
            'search' => $filters['search'],
            'genderFilter' => $filters['gender'],
            'specializationFilter' => $filters['specialization'],
            'allocationFilter' => $filters['allocation'],
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 dos formadores respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $teachers = $query->get();

        $totals = [
            'total' => $teachers->count(),
            'male' => $teachers->where('gender', 'Masculino')->count(),
            'female' => $teachers->where('gender', 'Feminino')->count(),
            'with_rooms' => $teachers->filter(static fn (Teacher $teacher): bool => (int) ($teacher->rooms_count ?? 0) > 0)->count(),
        ];

        $genderStats = collect(['Masculino', 'Feminino'])->map(static fn (string $gender): array => [
            'gender' => $gender,
            'count' => $teachers->where('gender', $gender)->count(),
        ]);

        return view('admin.teacher.report.print', compact(
            'teachers',
            'filters',
            'totals',
            'genderStats',
        ));
    }

    /**
     * Exporta o relatório de formadores filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $teachers = $query->get();
        $filename = 'relatorio-formadores-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($teachers): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Formador',
                'Tipo de Documento',
                'Nº Documento',
                'Género',
                'Telefone',
                'Email',
                'Especializações',
                'Turmas Alocadas',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($teachers as $teacher) {
                fputcsv($handle, [
                    $sanitizeCsv($teacher->name),
                    $sanitizeCsv($teacher->documentTypeLabel(true)),
                    $sanitizeCsv($teacher->number_of_identify),
                    $sanitizeCsv($teacher->gender ?: '-'),
                    $sanitizeCsv($teacher->phone ?: '-'),
                    $sanitizeCsv($teacher->email ?: '-'),
                    $sanitizeCsv(implode(', ', $teacher->specializations()) ?: '-'),
                    (int) ($teacher->rooms_count ?? 0),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de formadores partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Teacher>, 1: array{search: string, gender: string, specialization: string, allocation: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $rawGender = trim($request->string('gender')->toString());
        $genderFilter = in_array($rawGender, ['Masculino', 'Feminino'], true) ? $rawGender : '';
        $specializationFilter = trim($request->string('specialization')->toString());
        $rawAllocation = trim($request->string('allocation')->toString());
        $allocationFilter = in_array($rawAllocation, ['with_rooms', 'without_rooms'], true) ? $rawAllocation : '';

        $hasRoomsTable = class_exists(Room::class) && Schema::hasTable('rooms');

        $query = Teacher::query()->latest();

        if ($hasRoomsTable) {
            $query->withCount('rooms');
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('number_of_identify', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('specialization', 'like', $like)
                    ->orWhere('specialization_2', 'like', $like)
                    ->orWhere('specialization_3', 'like', $like);
            });
        }

        if ($genderFilter !== '') {
            $query->where('gender', $genderFilter);
        }

        if ($specializationFilter !== '') {
            $query->where(function ($subQuery) use ($specializationFilter): void {
                $subQuery->where('specialization', $specializationFilter)
                    ->orWhere('specialization_2', $specializationFilter)
                    ->orWhere('specialization_3', $specializationFilter);
            });
        }

        if ($hasRoomsTable && $allocationFilter === 'with_rooms') {
            $query->whereHas('rooms');
        } elseif ($hasRoomsTable && $allocationFilter === 'without_rooms') {
            $query->whereDoesntHave('rooms');
        }

        return [$query, [
            'search' => $search,
            'gender' => $genderFilter,
            'specialization' => $specializationFilter,
            'allocation' => $allocationFilter,
        ]];
    }

    /**
     * Exibe o formulário de criação de um novo formador.
     *
     * @return View View do formulário de cadastro.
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
     * @param  StoreTeacherRequest  $request  Pedido com dados validados.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function store(StoreTeacherRequest $request): RedirectResponse
    {
        // Processa o upload da fotografia de perfil (se enviada) na pasta `teachers`
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: null,
            directory: 'teachers'
        );

        // Cria o registo do formador e guarda o evento na auditoria
        $teacher = Teacher::create($validated);

        $this->activityLogger->log(
            action: 'teacher.created',
            module: ActivityLog::MODULE_TEACHERS,
            description: "Registou o formador \"{$teacher->name}\".",
            subject: $teacher,
            subjectLabel: $teacher->name,
        );

        // Envia o email de confirmação de cadastro ao formador.
        $this->emailService->sendTeacherRegistered($teacher);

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
     * @return View View com os detalhes do formador.
     */
    public function show(int $id): View
    {
        // Procura o formador ou devolve 404
        $teacher = Teacher::findOrFail($id);

        // Carrega as turmas leccionadas com curso e sala física associados
        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $teacher->load(['rooms.course', 'rooms.classroom']);
        }

        return view('admin.teacher.details.index', compact('teacher'));
    }

    /**
     * Exibe o formulário de edição de um formador existente.
     *
     * @param  int  $id  Identificador único do formador.
     * @return View View do formulário de edição preenchido.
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
     * @param  UpdateTeacherRequest  $request  Pedido com dados validados.
     * @param  int  $id  Identificador único do formador.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function update(UpdateTeacherRequest $request, int $id): RedirectResponse
    {
        // Localiza o formador e trata eventual substituição da fotografia
        $teacher = Teacher::findOrFail($id);

        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: $teacher->image,
            directory: 'teachers'
        );

        // Actualiza os dados e regista a acção no histórico de auditoria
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
     * @return RedirectResponse Redirecciona para a listagem com resultado da operação.
     */
    public function destroy(int $id): RedirectResponse
    {
        $teacher = Teacher::findOrFail($id);

        // Impede eliminar formadores que ainda possuam turmas vinculadas
        if (class_exists(Room::class) && Schema::hasTable('rooms') && $teacher->rooms()->exists()) {
            return redirect()->route('teacher.index')
                ->with('error', 'Não é possível eliminar este formador pois existem turmas associadas.');
        }

        // Executa a eliminação lógica e regista o evento na auditoria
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
