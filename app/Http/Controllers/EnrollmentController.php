<?php

namespace App\Http\Controllers;

use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EmailNotificationService;
use App\Services\ImageUploadService;
use App\Services\PaymentEnrollmentSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Inscrições / Candidaturas (`EnrollmentController`).
 *
 * Responsável pelo ciclo de vida das inscrições de candidatos no centro de formação:
 * listagem com filtros, registo inicial com snapshot do valor do curso, edição,
 * visualização de detalhes com histórico financeiro e eliminação protegida.
 * Inclui integração com o serviço de sincronização de pagamentos
 * (`PaymentEnrollmentSyncService`) e o serviço de upload de imagens
 * (`ImageUploadService`).
 *
 * @see PaymentEnrollmentSyncService Para sincronização de estados financeiros.
 * @see ImageUploadService Para tratamento de upload de imagens.
 * @see Enrollment Modelo de dados de inscrição.
 */
class EnrollmentController extends Controller
{
    /** @var PaymentEnrollmentSyncService Serviço de sincronização entre pagamento, inscrição e matrícula. */
    private PaymentEnrollmentSyncService $syncService;

    /** @var ActivityLogger Serviço de registo de actividades no sistema. */
    private ActivityLogger $activityLogger;

    /** @var ImageUploadService Serviço de upload de imagens de candidatos. */
    private ImageUploadService $imageUploadService;

    /** @var EmailNotificationService Serviço centralizado de disparo de emails. */
    private EmailNotificationService $emailService;

    /**
     * Construtor. Injecta as dependências necessárias para operações de inscrição,
     * auditoria, upload de imagens, disparo de emails e sincronização financeira.
     *
     * @param  PaymentEnrollmentSyncService  $syncService  Serviço de sincronização financeira.
     * @param  ActivityLogger  $activityLogger  Serviço de registo de actividades.
     * @param  ImageUploadService  $imageUploadService  Serviço de upload de imagens.
     * @param  EmailNotificationService  $emailService  Serviço de disparo de emails.
     */
    public function __construct(
        PaymentEnrollmentSyncService $syncService,
        ActivityLogger $activityLogger,
        ImageUploadService $imageUploadService,
        EmailNotificationService $emailService,
    ) {
        $this->syncService = $syncService;
        $this->activityLogger = $activityLogger;
        $this->imageUploadService = $imageUploadService;
        $this->emailService = $emailService;
    }

    /**
     * Lista todas as inscrições registadas com filtros opcionais e paginação.
     *
     * Filtros disponíveis:
     * - `course_id`: filtra inscrições por curso específico.
     * - `status`: filtra pelo estado da inscrição (Pendente, Matriculado, Pago, Cancelado, etc.).
     * - `shift`: filtra inscrições pelo turno pretendido (Manhã, Tarde, Noite).
     *
     * Utiliza eager loading para evitar consultas N+1 ao aceder aos dados do curso
     * e pagamentos de cada inscrição na listagem.
     *
     * @param  Request  $request  Pedido HTTP com parâmetros de filtro.
     * @return View View com a lista paginada e filtrada de inscrições.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Ordena pelos mais recentes para a tabela unificada (paginação gerida pelo DataTables).
        $enrollments = $query->latest()->get();

        // Carrega todos os cursos e anos disponíveis para os selects de filtro na vista.
        $courses = Course::orderBy('name')->get(['id', 'name']);
        $years = Enrollment::query()
            ->whereNotNull('created_at')
            ->pluck('created_at')
            ->map(static fn ($timestamp): string => $timestamp->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        // Listas de valores permitidos para os selects de estado e turno.
        $statuses = Enrollment::STATUSES;
        $shifts = Enrollment::SHIFTS;

        return view('admin.enrollment.list.index', [
            'enrollments' => $enrollments,
            'courses' => $courses,
            'years' => $years,
            'courseFilter' => $filters['course_id'],
            'statusFilter' => $filters['status'],
            'shiftFilter' => $filters['shift'],
            'yearFilter' => $filters['year'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'search' => $filters['search'],
            'statuses' => $statuses,
            'shifts' => $shifts,
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 das inscrições respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $enrollments = $query->latest()->get();

        $selectedCourseName = $filters['course_id'] !== null
            ? (Course::where('id', $filters['course_id'])->value('name') ?? 'N/A')
            : 'Todos';

        $totals = [
            'total' => $enrollments->count(),
            'enrolled' => $enrollments->where('status', 'Matriculado')->count(),
            'paid' => $enrollments->where('status', 'Pago')->count(),
            'pending' => $enrollments->where('status', 'Pendente')->count(),
        ];

        $shiftStats = collect(Enrollment::SHIFTS)->map(static fn (string $shift): array => [
            'shift' => $shift,
            'count' => $enrollments->where('shift', $shift)->count(),
        ]);

        return view('admin.enrollment.report.print', compact(
            'enrollments',
            'filters',
            'selectedCourseName',
            'totals',
            'shiftStats',
        ));
    }

    /**
     * Exporta o relatório de inscrições filtradas em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $enrollments = $query->latest()->get();
        $filename = 'relatorio-inscricoes-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($enrollments): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Código',
                'Candidato',
                'Tipo de Documento',
                'Nº Documento',
                'Género',
                'Contacto',
                'Email',
                'Curso',
                'Turno',
                'Estado',
                'Data',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($enrollments as $enrollment) {
                fputcsv($handle, [
                    $enrollment->formattedCode(),
                    $sanitizeCsv($enrollment->name),
                    $sanitizeCsv($enrollment->documentTypeLabel(true)),
                    $sanitizeCsv($enrollment->number_of_identify),
                    $sanitizeCsv($enrollment->gender ?: '-'),
                    $sanitizeCsv($enrollment->phone),
                    $sanitizeCsv($enrollment->email),
                    $sanitizeCsv($enrollment->course->name ?? 'N/A'),
                    $sanitizeCsv($enrollment->shift),
                    $sanitizeCsv($enrollment->status),
                    $enrollment->created_at ? $enrollment->created_at->format('d/m/Y') : '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de inscrições partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Enrollment>, 1: array{course_id: int|null, status: string, shift: string, year: string, date_from: string, date_to: string, search: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $courseFilter = $request->integer('course_id') ?: null;
        $statusFilter = trim($request->string('status')->toString());
        $yearFilter = trim($request->string('year')->toString());
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());
        $search = trim($request->string('search')->toString());
        $shiftFilter = trim($request->string('shift')->toString());

        $query = Enrollment::with(['course', 'payments']);

        if ($courseFilter !== null) {
            $query->where('course_id', $courseFilter);
        }

        if ($statusFilter !== '' && in_array($statusFilter, Enrollment::STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($shiftFilter !== '' && in_array($shiftFilter, Enrollment::SHIFTS, true)) {
            $query->where('shift', $shiftFilter);
        }

        if ($yearFilter !== '' && preg_match('/^\d{4}$/', $yearFilter) === 1) {
            $query->whereYear('created_at', (int) $yearFilter);
        }

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('number_of_identify', 'like', $like);
            });
        }

        return [$query, [
            'course_id' => $courseFilter,
            'status' => $statusFilter,
            'shift' => $shiftFilter,
            'year' => $yearFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'search' => $search,
        ]];
    }

    /**
     * Exibe o formulário de criação de nova inscrição com lista de cursos activos.
     *
     * @return View View do formulário de inscrição.
     */
    public function create(): View
    {
        // Selecciona apenas cursos com status activo (true), ordenados por nome.
        $courses = Course::where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.create.index', compact('courses'));
    }

    /**
     * Regista uma nova candidatura fixando o valor contratado do curso e desconto inicial.
     *
     * Processa o upload de fotografia do candidato, aplica os campos financeiros
     * iniciais (valor do curso e desconto), define o estado como Pendente e regista
     * a acção no log de auditoria.
     *
     * @param  StoreEnrollmentRequest  $request  Pedido com dados validados.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function store(StoreEnrollmentRequest $request): RedirectResponse
    {
        // Processa upload de fotografia do candidato (se houver).
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: null,
            directory: 'enrollments'
        );

        // Busca o curso para obter o valor base da propina.
        $course = Course::findOrFail($validated['course_id']);

        // Aplica campos financeiros iniciais (valor contratado e desconto).
        $validated = $this->applyInitialFinancialFields($validated, $course, $request->user());

        // Define estado inicial como Pendente e data de criação.
        $validated['status'] = 'Pendente';
        $validated['date'] = now();

        // Cria o registo de inscrição na base de dados.
        $enrollment = Enrollment::create($validated);

        // Regista a acção de criação no log de auditoria.
        $this->activityLogger->log(
            action: 'enrollment.created',
            module: ActivityLog::MODULE_ENROLLMENTS,
            description: "Registou a inscrição de {$enrollment->name} no curso {$course->name}.",
            subject: $enrollment,
            subjectLabel: $enrollment->name,
        );

        // Dispara o email de confirmação de inscrição ao candidato.
        $enrollment->setRelation('course', $course);
        $this->emailService->sendEnrollmentConfirmation($enrollment);

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição registada com sucesso.');
    }

    /**
     * Apresenta a ficha detalhada do candidato com turmas associadas e histórico financeiro.
     *
     * Carrega as relações course, registrations.room, payments e feeUpdatedBy para
     * exibir todas as informações relevantes numa única consulta.
     *
     * @param  int  $id  Identificador único da inscrição.
     * @return View View com os detalhes da inscrição.
     */
    public function show(int $id): View
    {
        // Carrega todas as relações necessárias para a vista de detalhes.
        $enrollment = Enrollment::with(['course', 'registrations.room', 'payments', 'feeUpdatedBy'])
            ->findOrFail($id);

        return view('admin.enrollment.details.index', compact('enrollment'));
    }

    /**
     * Exibe o formulário de edição de uma inscrição existente.
     *
     * Inclui a lista de cursos activos mais o curso actual (mesmo que inactivo)
     * para permitir alteração sem perder a referência original.
     *
     * @param  int  $id  Identificador único da inscrição.
     * @return View View do formulário de edição preenchido.
     */
    public function edit(int $id): View
    {
        // Carrega a inscrição com relações de pagamentos e utilizador que alterou taxas.
        $enrollment = Enrollment::with(['course', 'payments', 'feeUpdatedBy'])->findOrFail($id);

        // Selecciona cursos activos ou o curso actual da inscrição (mesmo inactivo).
        $courses = Course::where('status', true)
            ->orWhere('id', $enrollment->course_id)
            ->orderBy('name')
            ->get();

        return view('admin.enrollment.edit.index', compact('enrollment', 'courses'));
    }

    /**
     * Actualiza os dados do candidato e sincroniza o estado das matrículas se os valores mudarem.
     *
     * Processa upload de fotografia, aplica campos financeiros (apenas para administradores),
     * actualiza o registo e dispara a sincronização de pagamentos se houver alteração financeira.
     *
     * @param  UpdateEnrollmentRequest  $request  Pedido com dados validados.
     * @param  int  $id  Identificador único da inscrição.
     * @return RedirectResponse Redirecciona para a listagem com mensagem de sucesso.
     */
    public function update(UpdateEnrollmentRequest $request, int $id): RedirectResponse
    {
        // Carrega a inscrição com relações para verificação de alterações financeiras.
        $enrollment = Enrollment::with(['course', 'payments', 'registrations'])->findOrFail($id);

        // Processa upload de nova fotografia, removendo a anterior se substituída.
        $validated = $this->imageUploadService->handleImageUpload(
            $request,
            $request->validated(),
            currentImage: $enrollment->image,
            directory: 'enrollments'
        );

        // Aplica alterações financeiras e detecta se houve mudança.
        [$validated, $financialChanged] = $this->applyUpdatedFinancialFields(
            $validated,
            $enrollment,
            $request->user()
        );

        // Actualiza os dados da inscrição na base de dados.
        $enrollment->update($validated);

        // Reavalia saldos e estado das matrículas associadas quando o valor líquido muda.
        if ($financialChanged) {
            $syncResult = $this->syncService->syncAfterPaymentChange($enrollment);

            foreach ($syncResult['confirmed_registration_models'] as $confirmedRegistration) {
                $this->emailService->sendRegistrationConfirmed($confirmedRegistration);
            }
        }

        // Regista a acção de actualização no log de auditoria.
        $this->activityLogger->log(
            action: 'enrollment.updated',
            module: ActivityLog::MODULE_ENROLLMENTS,
            description: "Actualizou a inscrição de {$enrollment->name}.",
            subject: $enrollment,
            subjectLabel: $enrollment->name,
            properties: $financialChanged ? ['financial_changed' => true] : [],
        );

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição actualizada com sucesso.');
    }

    /**
     * Elimina logicamente (SoftDelete) uma inscrição caso não possua matrículas nem pagamentos.
     *
     * Bloqueia a eliminação se existirem matrículas ou pagamentos associados,
     * preservando a integridade financeira e académica.
     *
     * @param  int  $id  Identificador único da inscrição.
     * @return RedirectResponse Redirecciona para a listagem com resultado da operação.
     */
    public function destroy(int $id): RedirectResponse
    {
        $enrollment = Enrollment::findOrFail($id);

        // Impede eliminação se existirem matrículas associadas.
        if ($enrollment->registrations()->exists()) {
            return redirect()->route('enrollment.index')
                ->with('error', 'Não é possível eliminar esta inscrição pois existem matrículas associadas.');
        }

        // Impede eliminação se existirem pagamentos associados.
        if ($enrollment->payments()->exists()) {
            return redirect()->route('enrollment.index')
                ->with('error', 'Não é possível eliminar esta inscrição pois existem pagamentos associados.');
        }

        $enrollmentName = $enrollment->name;
        $enrollment->delete();

        // Regista a acção de eliminação no log de auditoria.
        $this->activityLogger->log(
            action: 'enrollment.deleted',
            module: ActivityLog::MODULE_ENROLLMENTS,
            description: "Eliminou a inscrição de {$enrollmentName}.",
            subject: $enrollment,
            subjectLabel: $enrollmentName,
        );

        return redirect()->route('enrollment.index')
            ->with('success', 'Inscrição eliminada com sucesso.');
    }

    /**
     * Fixa o valor contratado inicial (snapshot) e o eventual desconto na criação da inscrição.
     *
     * Guarda um snapshot fixo para proteger o saldo do candidato contra futuras
     * alterações no preço do curso. Apenas administradores podem definir valores
     * personalizados e descontos.
     *
     * @param  array<string, mixed>  $validated  Dados já validados pelo Form Request.
     * @param  Course  $course  Curso associado à inscrição.
     * @param  User|null  $actor  Utilizador que está a efectuar a operação.
     * @return array<string, mixed> Dados validados com campos financeiros preenchidos.
     */
    private function applyInitialFinancialFields(array $validated, Course $course, ?User $actor): array
    {
        // Verifica se foi informado um valor de curso personalizado.
        $hasCustomFee = isset($validated['course_fee']) && $validated['course_fee'] !== null && $validated['course_fee'] !== '';

        // Verifica se foi informado um desconto maior que zero.
        $hasDiscount = isset($validated['discount_amount']) && Enrollment::toCents($validated['discount_amount']) > 0;

        // Guarda snapshot fixo do valor do curso para proteger contra alterações futuras de preço.
        $validated['course_fee'] = $hasCustomFee
            ? Enrollment::fromCents(Enrollment::toCents($validated['course_fee']))
            : Enrollment::fromCents(Enrollment::toCents($course->value));

        // Define o valor do desconto (zero se não informado).
        $validated['discount_amount'] = $hasDiscount
            ? Enrollment::fromCents(Enrollment::toCents($validated['discount_amount']))
            : 0.00;

        // Preserva o motivo do desconto se fornecido.
        $validated['discount_reason'] = $validated['discount_reason'] ?? null;

        // Apenas administradores podem alterar valores financeiros.
        if (($hasCustomFee || $hasDiscount) && $actor?->isAdmin()) {
            $validated['fee_updated_by'] = $actor->id;
            $validated['fee_updated_at'] = now();
        }

        return $validated;
    }

    /**
     * Aplica alterações financeiras na edição apenas quando o utilizador é Administrador.
     *
     * @param  array<string, mixed>  $validated  Dados já validados pelo Form Request.
     * @param  Enrollment  $enrollment  Inscrição a ser actualizada.
     * @param  User|null  $actor  Utilizador que está a efectuar a operação.
     * @return array{0: array<string, mixed>, 1: bool} Tuplo com dados validados e flag de alteração financeira.
     */
    private function applyUpdatedFinancialFields(array $validated, Enrollment $enrollment, ?User $actor): array
    {
        // Não-utilizadores administradores não podem alterar campos financeiros.
        if (! $actor?->isAdmin()) {
            unset($validated['course_fee'], $validated['discount_amount'], $validated['discount_reason']);

            return [$validated, false];
        }

        $financialChanged = false;
        $previousFeeCents = $enrollment->courseValueCents();
        $previousDiscountCents = $enrollment->discountCents();

        // Processa alteração do valor do curso.
        if (isset($validated['course_fee']) && $validated['course_fee'] !== '') {
            $newFeeCents = Enrollment::toCents($validated['course_fee']);
            $validated['course_fee'] = Enrollment::fromCents($newFeeCents);
            $financialChanged = $financialChanged || ($newFeeCents !== $previousFeeCents);
        } else {
            unset($validated['course_fee']);
        }

        // Processa alteração do valor do desconto.
        if (isset($validated['discount_amount']) && $validated['discount_amount'] !== '') {
            $newDiscountCents = Enrollment::toCents($validated['discount_amount']);
            $validated['discount_amount'] = Enrollment::fromCents($newDiscountCents);
            $financialChanged = $financialChanged || ($newDiscountCents !== $previousDiscountCents);
        } else {
            unset($validated['discount_amount']);
        }

        // Registra quem alterou e quando, apenas se houve mudança financeira.
        if ($financialChanged) {
            $validated['fee_updated_by'] = $actor->id;
            $validated['fee_updated_at'] = now();
        }

        return [$validated, $financialChanged];
    }
}
