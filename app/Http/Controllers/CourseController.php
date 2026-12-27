<?php

namespace App\Http\Controllers;

use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Room;
use App\Services\ActivityLogger;
use App\Services\ImageUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Lista todos os cursos com filtros opcionais e paginação.
     *
     * @param  Request  $request  Pedido HTTP com parâmetros de filtro.
     * @return View View com a lista paginada e filtrada de cursos.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Carrega os cursos filtrados para a tabela unificada (paginação gerida pelo DataTables).
        $courses = $query->get();

        return view('admin.course.list.index', [
            'courses' => $courses,
            'areas' => Course::AREAS,
            'durationUnits' => Course::DURATION_UNITS,
            'search' => $filters['search'],
            'areaFilter' => $filters['area'],
            'statusFilter' => $filters['status'],
            'durationUnitFilter' => $filters['duration_unit'],
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 dos cursos respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $courses = $query->get();

        $totals = [
            'total' => $courses->count(),
            'active' => $courses->where('status', true)->count(),
            'inactive' => $courses->where('status', false)->count(),
            'average_value' => $courses->isNotEmpty() ? (float) $courses->avg('value') : 0.0,
        ];

        $areaStats = collect(Course::AREAS)->map(static function (string $label, string $areaKey) use ($courses): array {
            $group = $courses->filter(static fn (Course $course): bool => $course->resolvedArea() === $areaKey);

            return [
                'area_key' => $areaKey,
                'area_label' => $label,
                'total' => $group->count(),
                'active' => $group->where('status', true)->count(),
                'inactive' => $group->where('status', false)->count(),
            ];
        })->values();

        return view('admin.course.report.print', compact(
            'courses',
            'filters',
            'totals',
            'areaStats',
        ));
    }

    /**
     * Exporta o relatório de cursos filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $courses = $query->get();
        $filename = 'relatorio-cursos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($courses): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Curso',
                'Área Formativa',
                'Carga Horária',
                'Valor (Kz)',
                'Turmas',
                'Inscrições',
                'Estado',
                'Criado Em',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($courses as $course) {
                fputcsv($handle, [
                    $sanitizeCsv($course->name),
                    $sanitizeCsv($course->areaLabel()),
                    $sanitizeCsv($course->formattedDuration()),
                    number_format((float) $course->value, 2, ',', '.'),
                    (int) ($course->rooms_count ?? 0),
                    (int) ($course->enrollments_count ?? 0),
                    $course->status ? 'Activo' : 'Inactivo',
                    $course->created_at ? $course->created_at->format('d/m/Y') : '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de cursos partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Course>, 1: array{search: string, area: string, status: string, duration_unit: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $requestedArea = strtolower(trim($request->string('area')->toString()));
        $areaFilter = array_key_exists($requestedArea, Course::AREAS) ? $requestedArea : '';
        $rawStatus = trim($request->string('status')->toString());
        $statusFilter = in_array($rawStatus, ['1', '0'], true) ? $rawStatus : '';
        $requestedUnit = strtolower(trim($request->string('duration_unit')->toString()));
        $durationUnitFilter = array_key_exists($requestedUnit, Course::DURATION_UNITS) ? $requestedUnit : '';

        $query = Course::query()->latest();

        if (class_exists(Room::class) && Schema::hasTable('rooms')) {
            $query->withCount('rooms');
        }

        if (class_exists(Enrollment::class) && Schema::hasTable('enrollments')) {
            $query->withCount('enrollments');
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($areaFilter !== '') {
            $matchingIds = Course::query()
                ->get(['id', 'name', 'area', 'description'])
                ->filter(static fn (Course $course): bool => $course->resolvedArea() === $areaFilter)
                ->pluck('id')
                ->all();

            $query->whereIn('id', $matchingIds);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter === '1');
        }

        if ($durationUnitFilter !== '') {
            $query->where('duration_unit', $durationUnitFilter);
        }

        return [$query, [
            'search' => $search,
            'area' => $areaFilter,
            'status' => $statusFilter,
            'duration_unit' => $durationUnitFilter,
        ]];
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
