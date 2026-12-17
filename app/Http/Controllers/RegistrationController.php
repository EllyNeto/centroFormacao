<?php

namespace App\Http\Controllers;

use App\Http\Requests\Registration\StoreRegistrationRequest;
use App\Http\Requests\Registration\UpdateRegistrationRequest;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Services\ActivityLogger;
use App\Services\EmailNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Gestão de Matrículas (`registrationController`).
 *
 * Gere a alocação de candidatos inscritos em turmas por ano lectivo e aplica
 * a regra central de negócio: a confirmação da matrícula (`Activa` / `Concluída`)
 * só é permitida quando o pagamento da inscrição se encontra confirmado.
 */
class RegistrationController extends Controller
{
    /**
     * Injecta os serviços de registo de actividades de auditoria e disparo de emails.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly EmailNotificationService $emailService,
    ) {}

    /**
     * Lista as matrículas com filtros por estado, turma e ano lectivo, além dos
     * indicadores de matrículas confirmadas vs. pendentes de pagamento.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $registrations = $query->paginate(10)->withQueryString();

        // Carrega listas auxiliares de filtros e contadores resumidos do topo
        $rooms = Room::orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        $confirmedCount = Registration::where('status', Registration::STATUS_ACTIVE)->count();
        $pendingCount = Registration::where('status', Registration::STATUS_DISABLED)->count();

        return view('admin.registration.list.index', [
            'registrations' => $registrations,
            'rooms' => $rooms,
            'academicYears' => $academicYears,
            'confirmedCount' => $confirmedCount,
            'pendingCount' => $pendingCount,
            'statusFilter' => $filters['status'],
            'roomFilter' => $filters['room_id'],
            'academicYearFilter' => $filters['academic_year'],
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 das matrículas respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $registrations = $query->get();

        $selectedRoomName = $filters['room_id'] !== null
            ? (Room::where('id', $filters['room_id'])->value('name') ?? 'N/A')
            : 'Todas';

        $totals = [
            'total' => $registrations->count(),
            'active' => $registrations->filter(static fn (Registration $r): bool => $r->isConfirmed())->count(),
            'disabled' => $registrations->filter(static fn (Registration $r): bool => ! $r->isConfirmed())->count(),
            'paid' => $registrations->filter(static fn (Registration $r): bool => $r->hasConfirmedPayment())->count(),
        ];

        $roomStats = $registrations
            ->groupBy(static fn (Registration $r): string => (string) ($r->room_id ?? '0'))
            ->map(static function ($group): array {
                /** @var Registration $first */
                $first = $group->first();

                return [
                    'room_name' => $first->room->name ?? 'Sem Turma',
                    'course_name' => $first->enrollment->course->name ?? 'N/A',
                    'total' => $group->count(),
                    'active' => $group->filter(static fn (Registration $r): bool => $r->isConfirmed())->count(),
                    'disabled' => $group->filter(static fn (Registration $r): bool => ! $r->isConfirmed())->count(),
                ];
            })
            ->sortBy('room_name')
            ->values();

        return view('admin.registration.report.print', compact(
            'registrations',
            'filters',
            'selectedRoomName',
            'totals',
            'roomStats',
        ));
    }

    /**
     * Exporta o relatório de matrículas filtradas em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $registrations = $query->get();
        $filename = 'relatorio-matriculas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($registrations): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Nº Estudante',
                'Candidato',
                'BI',
                'Curso',
                'Turma',
                'Ano Lectivo',
                'Pagamento',
                'Estado',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($registrations as $registration) {
                fputcsv($handle, [
                    $registration->formattedCode(),
                    $sanitizeCsv($registration->student_number ?: '-'),
                    $sanitizeCsv($registration->enrollment->name ?? 'N/A'),
                    $sanitizeCsv($registration->enrollment->number_of_identify ?? '-'),
                    $sanitizeCsv($registration->enrollment->course->name ?? 'N/A'),
                    $sanitizeCsv($registration->room->name ?? 'N/A'),
                    $sanitizeCsv($registration->academic_year),
                    $sanitizeCsv($registration->enrollment?->paymentStatusLabel() ?? 'Por Pagar'),
                    $sanitizeCsv($registration->status),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de matrículas partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Registration>, 1: array{status: string, room_id: int|null, academic_year: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $statusFilter = $request->string('status')->toString();
        $roomFilter = $request->integer('room_id') ?: null;
        $academicYearFilter = trim($request->string('academic_year')->toString());

        $query = Registration::with(['enrollment.course', 'enrollment.payments', 'room.classroom', 'payments'])
            ->latest();

        if ($statusFilter !== '' && in_array($statusFilter, Registration::STATUSES, true)) {
            $query->where('status', $statusFilter);
        }

        if ($roomFilter !== null) {
            $query->where('room_id', $roomFilter);
        }

        if ($academicYearFilter !== '') {
            $query->where('academic_year', $academicYearFilter);
        }

        return [$query, [
            'status' => $statusFilter,
            'room_id' => $roomFilter,
            'academic_year' => $academicYearFilter,
        ]];
    }

    /**
     * Exibe o formulário de criação de nova matrícula com os estados financeiros
     * de cada candidatura e a disponibilidade de vagas nas turmas abertas.
     */
    public function create(): View
    {
        // Carrega todas as candidaturas com curso e pagamentos para avaliar o estado financeiro
        $enrollments = Enrollment::with(['course', 'payments'])
            ->latest()
            ->get();

        // Conta apenas matrículas não-canceladas para calcular correctamente as vagas ocupadas.
        $rooms = Room::with(['course', 'classroom'])
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
            ])
            ->where('status', 'Aberta')
            ->orderBy('name')
            ->get();

        $enrollmentsData = $this->formatEnrollmentsForSearch($enrollments);

        return view('admin.registration.create.index', compact('enrollments', 'rooms', 'enrollmentsData'));
    }

    /**
     * Regista uma nova matrícula na base de dados.
     *
     * Validações de negócio:
     * 1. A turma deve pertencer ao mesmo curso da inscrição;
     * 2. A turma não pode ter atingido a lotação máxima;
     * 3. Estados confirmados (`Activa`, `Concluída`) exigem pagamento confirmado;
     *    caso contrário, o candidato deve ser guardado como `Pendente` até pagar.
     */
    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Carrega a inscrição e a turma seleccionada (contando vagas já ocupadas)
        $enrollment = Enrollment::with(['course', 'payments'])->findOrFail($validated['enrollment_id']);
        $room = Room::withCount([
            'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
        ])->findOrFail($validated['room_id']);

        // Valida coerência entre curso da inscrição e curso da turma, além da lotação disponível
        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma seleccionada não pertence ao curso desta inscrição.']);
        }

        if ($room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma seleccionada já atingiu a capacidade máxima.']);
        }

        // Evita duplicar a matrícula do mesmo candidato na mesma turma e ano lectivo.
        $duplicateExists = Registration::where('enrollment_id', $enrollment->id)
            ->where('room_id', $room->id)
            ->where('academic_year', $validated['academic_year'])
            ->where('status', '!=', Registration::STATUS_CANCELED)
            ->exists();

        if ($duplicateExists) {
            return back()
                ->withInput()
                ->withErrors(['enrollment_id' => 'Este candidato já possui uma matrícula activa ou pendente nesta turma para o ano lectivo indicado.']);
        }

        // Regra central: activação da matrícula depende do estado confirmado do pagamento.
        $requiresPaymentConfirmation = $validated['status'] === Registration::STATUS_ACTIVE;

        if ($requiresPaymentConfirmation && ! $enrollment->hasConfirmedPayment()) {
            return back()
                ->withInput()
                ->withErrors([
                    'status' => 'A activação da matrícula depende da confirmação do pagamento. Registe e confirme o pagamento primeiro ou guarde a matrícula como Desactivado.',
                ]);
        }

        $validated['registration_date'] = $validated['registration_date'] ?? now()->toDateString();
        $validated['confirmed_at'] = $requiresPaymentConfirmation ? now() : null;

        // Cria a matrícula; só gera número oficial de estudante (EST-AAAA-NNNN) se já estiver confirmada/paga.
        $registration = DB::transaction(function () use ($validated, $enrollment, $requiresPaymentConfirmation): Registration {
            if ($requiresPaymentConfirmation) {
                $validated['student_number'] = Registration::generateStudentNumber($enrollment);
            }

            $registration = Registration::create($validated);

            Payment::where('enrollment_id', $enrollment->id)
                ->whereNull('registration_id')
                ->update(['registration_id' => $registration->id]);

            if ($requiresPaymentConfirmation && $enrollment->status !== 'Matriculado') {
                $enrollment->update(['status' => 'Matriculado']);
            }

            return $registration;
        });

        $this->activityLogger->log(
            action: 'registration.created',
            module: ActivityLog::MODULE_REGISTRATIONS,
            description: "Registou a matrícula {$registration->formattedCode()} para {$enrollment->name} na turma {$room->name} ({$registration->status}).",
            subject: $registration,
            subjectLabel: $registration->formattedCode(),
            properties: ['status' => $registration->status, 'student_number' => $registration->student_number],
        );

        if ($registration->isConfirmed()) {
            $this->emailService->sendRegistrationConfirmed($registration);
        }

        $message = $registration->isConfirmed()
            ? 'Matrícula registada como Activo com sucesso.'
            : 'Matrícula registada como Desactivado. Poderá ser activada após a confirmação do pagamento.';

        return redirect()->route('registration.index')
            ->with('success', $message);
    }

    /**
     * Exibe os detalhes completos da matrícula, incluindo a situação financeira,
     * histórico de facturas e acção de confirmação (quando já paga).
     */
    public function show(int $id): View
    {
        // Carrega a matrícula com todas as relações financeiras e académicas necessárias
        $registration = Registration::with([
            'enrollment.course',
            'enrollment.payments',
            'room.course',
            'room.teacher',
            'room.classroom',
            'payments',
        ])->findOrFail($id);

        // Calcula a ocupação actual da turma excluindo matrículas canceladas
        if ($registration->room) {
            $registration->room->loadCount([
                'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
            ]);
        }

        return view('admin.registration.details.index', compact('registration'));
    }

    /**
     * Exibe o formulário de edição de uma matrícula.
     */
    public function edit(int $id): View
    {
        $registration = Registration::with(['enrollment.course', 'enrollment.payments'])->findOrFail($id);

        // Lista todas as inscrições e as turmas abertas (mantendo sempre a turma actual da matrícula)
        $enrollments = Enrollment::with(['course', 'payments'])
            ->latest()
            ->get();

        $rooms = Room::with(['course', 'classroom'])
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
            ])
            ->where(function ($query) use ($registration): void {
                $query->where('status', 'Aberta')
                    ->orWhere('id', $registration->room_id);
            })
            ->orderBy('name')
            ->get();

        $enrollmentsData = $this->formatEnrollmentsForSearch($enrollments);

        return view('admin.registration.edit.index', compact('registration', 'enrollments', 'rooms', 'enrollmentsData'));
    }

    /**
     * Actualiza os dados da matrícula mantendo a validação de curso, lotação e pagamento confirmado.
     */
    public function update(UpdateRegistrationRequest $request, int $id): RedirectResponse
    {
        $registration = Registration::findOrFail($id);
        $validated = $request->validated();

        // Carrega a inscrição e a turma destino com contagem actual de ocupação
        $enrollment = Enrollment::with(['course', 'payments'])->findOrFail($validated['enrollment_id']);
        $room = Room::withCount([
            'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
        ])->findOrFail($validated['room_id']);

        // Garante compatibilidade de curso e disponibilidade de vagas ao trocar de turma
        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma seleccionada não pertence ao curso desta inscrição.']);
        }

        if ((int) $room->id !== (int) $registration->room_id && $room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma seleccionada já atingiu a capacidade máxima.']);
        }

        $requiresPaymentConfirmation = $validated['status'] === Registration::STATUS_ACTIVE;

        // Impede activar a matrícula sem pagamento confirmado.
        if ($requiresPaymentConfirmation && ! $enrollment->hasConfirmedPayment()) {
            return back()
                ->withInput()
                ->withErrors([
                    'status' => 'Não é possível activar esta matrícula sem pagamento confirmado.',
                ]);
        }

        if (empty($validated['registration_date'])) {
            unset($validated['registration_date']);
        }

        // Define ou limpa a data de confirmação conforme o estado seleccionado
        if ($requiresPaymentConfirmation) {
            $validated['confirmed_at'] = $registration->confirmed_at ?? now();
        } else {
            $validated['confirmed_at'] = null;
        }

        $wasConfirmed = $registration->isConfirmed();

        // Executa a actualização atómica gerando número de estudante se promovida pela primeira vez
        DB::transaction(function () use ($registration, $validated, $enrollment, $requiresPaymentConfirmation): void {
            if ($requiresPaymentConfirmation && empty($registration->student_number)) {
                $validated['student_number'] = Registration::generateStudentNumber($enrollment);
            }

            $registration->update($validated);

            if ($requiresPaymentConfirmation && $enrollment->status !== 'Matriculado') {
                $enrollment->update(['status' => 'Matriculado']);
            }
        });

        if (! $wasConfirmed && $requiresPaymentConfirmation) {
            $registration->refresh();
            $this->emailService->sendRegistrationConfirmed($registration);
        }

        // Regista a actualização na auditoria
        $this->activityLogger->log(
            action: 'registration.updated',
            module: ActivityLog::MODULE_REGISTRATIONS,
            description: "Actualizou a matrícula {$registration->formattedCode()} de {$enrollment->name} (estado: {$registration->status}).",
            subject: $registration,
            subjectLabel: $registration->formattedCode(),
            properties: ['status' => $registration->status, 'student_number' => $registration->student_number],
        );

        return redirect()->route('registration.index')
            ->with('success', 'Matrícula actualizada com sucesso.');
    }

    /**
     * Acção explícita para confirmar uma matrícula `Pendente` quando o pagamento já foi validado.
     */
    public function confirm(int $id): RedirectResponse
    {
        $registration = Registration::with(['enrollment.course', 'enrollment.payments'])->findOrFail($id);

        // Retorna de imediato se a matrícula já se encontrar confirmada
        if ($registration->isConfirmed()) {
            return redirect()->route('registration.show', $registration->id)
                ->with('success', 'Esta matrícula já se encontra confirmada.');
        }

        // Bloqueia a confirmação caso a propina do curso ainda não esteja integralmente paga
        if (! $registration->enrollment || ! $registration->enrollment->hasConfirmedPayment()) {
            return redirect()->route('registration.show', $registration->id)
                ->with('error', 'Não é possível confirmar esta matrícula enquanto o pagamento não estiver confirmado.');
        }

        // Atribui o número oficial de estudante, activa a matrícula e actualiza a inscrição
        DB::transaction(function () use ($registration): void {
            $studentNumber = $registration->student_number
                ?: Registration::generateStudentNumber($registration->enrollment);

            $registration->update([
                'student_number' => $studentNumber,
                'status' => Registration::STATUS_ACTIVE,
                'confirmed_at' => now(),
            ]);

            if ($registration->enrollment->status !== 'Matriculado') {
                $registration->enrollment->update(['status' => 'Matriculado']);
            }
        });

        // Regista a confirmação na trilha de auditoria
        $this->activityLogger->log(
            action: 'registration.confirmed',
            module: ActivityLog::MODULE_REGISTRATIONS,
            description: "Confirmou a matrícula {$registration->formattedCode()} de {$registration->enrollment->name} (n.º {$registration->displayStudentNumber()}).",
            subject: $registration,
            subjectLabel: $registration->formattedCode(),
            properties: ['student_number' => $registration->student_number],
        );

        $this->emailService->sendRegistrationConfirmed($registration);

        return redirect()->route('registration.show', $registration->id)
            ->with('success', 'Matrícula confirmada com sucesso com base no pagamento validado.');
    }

    /**
     * Elimina logicamente (SoftDelete) a matrícula especificada.
     */
    public function destroy(int $id): RedirectResponse
    {
        // Localiza a matrícula, elimina logicamente e regista na auditoria
        $registration = Registration::findOrFail($id);
        $code = $registration->formattedCode();
        $registration->delete();

        $this->activityLogger->log(
            action: 'registration.deleted',
            module: ActivityLog::MODULE_REGISTRATIONS,
            description: "Eliminou a matrícula {$code}.",
            subject: $registration,
            subjectLabel: $code,
        );

        return redirect()->route('registration.index')
            ->with('success', 'Matrícula eliminada com sucesso.');
    }

    /**
     * Prepara os dados das inscrições para pesquisa instantânea e preenchimento automático no formulário.
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @return list<array{
     *     id: int,
     *     code: string,
     *     name: string,
     *     bi: string,
     *     phone: string,
     *     email: string,
     *     shift: string,
     *     course_id: int|null,
     *     course_name: string,
     *     is_paid: bool,
     *     payment_label: string,
     *     payment_badge: string
     * }>
     */
    private function formatEnrollmentsForSearch(Collection $enrollments): array
    {
        return $enrollments->map(static fn (Enrollment $enrollment): array => [
            'id' => (int) $enrollment->id,
            'code' => $enrollment->formattedCode(),
            'name' => (string) $enrollment->name,
            'bi' => (string) ($enrollment->number_of_identify ?? ''),
            'phone' => (string) ($enrollment->phone ?? ''),
            'email' => (string) ($enrollment->email ?? ''),
            'shift' => (string) ($enrollment->shift ?? ''),
            'course_id' => $enrollment->course_id !== null ? (int) $enrollment->course_id : null,
            'course_name' => (string) ($enrollment->course->name ?? 'N/A'),
            'is_paid' => $enrollment->hasConfirmedPayment(),
            'payment_label' => $enrollment->paymentStatusLabel(),
            'payment_badge' => $enrollment->paymentStatusBadgeClass(),
        ])->values()->all();
    }
}
