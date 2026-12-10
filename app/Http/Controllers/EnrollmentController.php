<?php

namespace App\Http\Controllers;

use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ImageUploadService;
use App\Services\PaymentEnrollmentSyncService;
use App\Services\StudentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Inscrições / Candidaturas (`EnrollmentController`).
 *
 * Responsável pelo ciclo de vida das inscrições de candidatos no centro de formação:
 * listagem, registo inicial com snapshot do valor do curso, edição, visualização
 * de detalhes com histórico financeiro e eliminação protegida. Inclui integração
 * com o serviço de sincronização de pagamentos (`PaymentEnrollmentSyncService`) e
 * o serviço de upload de imagens (`ImageUploadService`).
 *
 * @see \App\Services\PaymentEnrollmentSyncService Para sincronização de estados financeiros.
 * @see \App\Services\ImageUploadService Para tratamento de upload de imagens.
 * @see \App\Models\Enrollment Modelo de dados de inscrição.
 */
class EnrollmentController extends Controller
{
    /** @var PaymentEnrollmentSyncService Serviço de sincronização entre pagamento, inscrição e matrícula. */
    private PaymentEnrollmentSyncService $syncService;

    /** @var ActivityLogger Serviço de registo de actividades no sistema. */
    private ActivityLogger $activityLogger;

    /** @var ImageUploadService Serviço de upload de imagens de candidatos. */
    private ImageUploadService $imageUploadService;

    /**
     * Construtor. Injeta as dependências necessárias para operações de inscrição,
     * auditoria, upload de imagens e sincronização financeira.
     *
     * @param  PaymentEnrollmentSyncService  $syncService  Serviço de sincronização financeira.
     * @param  ActivityLogger  $activityLogger  Serviço de registo de actividades.
     * @param  ImageUploadService  $imageUploadService  Serviço de upload de imagens.
     */
    public function __construct(
        PaymentEnrollmentSyncService $syncService,
        ActivityLogger $activityLogger,
        ImageUploadService $imageUploadService,
    ) {
        $this->syncService = $syncService;
        $this->activityLogger = $activityLogger;
        $this->imageUploadService = $imageUploadService;
    }

    /**
     * Lista todas as inscrições registadas com curso e pagamentos pré-carregados.
     *
     * Utiliza eager loading para evitar consultas N+1 ao aceder aos dados do curso
     * e pagamentos de cada inscrição na listagem.
     *
     * @return \Illuminate\View\View View com a lista paginada de inscrições.
     */
    public function index(): View
    {
        // Carrega as relações course e payments para evitar consultas N+1.
        $enrollments = Enrollment::with(['course', 'payments'])
            ->latest()
            ->paginate(10);

        return view('admin.enrollment.list.index', compact('enrollments'));
    }

    /**
     * Exibe o formulário de criação de nova inscrição com lista de cursos activos.
     *
     * @return \Illuminate\View\View View do formulário de inscrição.
     */
    public function create(): View
    {
        // Seleciona apenas cursos com status activo (true), ordenados por nome.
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
     * @param  \App\Http\Requests\Enrollment\StoreEnrollmentRequest  $request  Requête com dados validados.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com mensagem de sucesso.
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
     * @return \Illuminate\View\View View com os detalhes da inscrição.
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
     * @return \Illuminate\View\View View do formulário de edição preenchido.
     */
    public function edit(int $id): View
    {
        // Carrega a inscrição com relações de pagamentos e utilizador que alterou taxas.
        $enrollment = Enrollment::with(['course', 'payments', 'feeUpdatedBy'])->findOrFail($id);

        // Seleciona cursos activos ou o curso actual da inscrição (mesmo inactivo).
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
     * @param  \App\Http\Requests\Enrollment\UpdateEnrollmentRequest  $request  Requête com dados validados.
     * @param  int  $id  Identificador único da inscrição.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com mensagem de sucesso.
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

        // Aplica alterações financeiras e deteta se houve mudança.
        [$validated, $financialChanged] = $this->applyUpdatedFinancialFields(
            $validated,
            $enrollment,
            $request->user()
        );

        // Actualiza os dados da inscrição na base de dados.
        $enrollment->update($validated);

        // Reavalia saldos e estado das matrículas associadas quando o valor líquido muda.
        if ($financialChanged) {
            $this->syncService->syncAfterPaymentChange($enrollment);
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
     * preservando a integridade financeira e acadêmica.
     *
     * @param  int  $id  Identificador único da inscrição.
     * @return \Illuminate\Http\RedirectResponse Redireciona para a listagem com resultado da operação.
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
     * @param  \App\Models\Course  $course  Curso associado à inscrição.
     * @param  \App\Models\User|null  $actor  Utilizador que está a efectuar a operação.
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
     * @param  \App\Models\Enrollment  $enrollment  Inscrição a ser actualizada.
     * @param  \App\Models\User|null  $actor  Utilizador que está a efectuar a operação.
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
