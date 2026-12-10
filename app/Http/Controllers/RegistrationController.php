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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controlador de Gestão de Matrículas (`registrationController`).
 *
 * Gere a alocação de candidatos inscritos em turmas por ano lectivo e aplica
 * a regra central de negócio: a confirmação da matrícula (`Activa` / `Concluída`)
 * só é permitida quando o pagamento da inscrição se encontra confirmado.
 */
class RegistrationController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Lista as matrículas com filtros por estado, turma e ano lectivo, além dos
     * indicadores de matrículas confirmadas vs. pendentes de pagamento.
     */
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();
        $roomFilter = $request->integer('room_id') ?: null;
        $academicYearFilter = trim($request->string('academic_year')->toString());

        // Eager loading completo (incluindo pagamentos) para exibir o estado financeiro sem N+1.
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

        $registrations = $query->paginate(10)->withQueryString();

        $rooms = Room::orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        $confirmedCount = Registration::whereIn('status', [
            Registration::STATUS_ACTIVE,
            Registration::STATUS_COMPLETED,
        ])->count();
        $pendingCount = Registration::where('status', Registration::STATUS_PENDING)->count();

        return view('admin.registration.list.index', compact(
            'registrations',
            'rooms',
            'academicYears',
            'confirmedCount',
            'pendingCount',
            'statusFilter',
            'roomFilter',
            'academicYearFilter',
        ));
    }

    /**
     * Exibe o formulário de criação de nova matrícula com os estados financeiros
     * de cada candidatura e a disponibilidade de vagas nas turmas abertas.
     */
    public function create(): View
    {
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

        return view('admin.registration.create.index', compact('enrollments', 'rooms'));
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

        $enrollment = Enrollment::with(['course', 'payments'])->findOrFail($validated['enrollment_id']);
        $room = Room::withCount([
            'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
        ])->findOrFail($validated['room_id']);

        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada não pertence ao curso desta inscrição.']);
        }

        if ($room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada já atingiu a capacidade máxima.']);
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

        // Regra central: confirmação da matrícula depende do estado confirmado do pagamento.
        $requiresPaymentConfirmation = in_array(
            $validated['status'],
            [Registration::STATUS_ACTIVE, Registration::STATUS_COMPLETED],
            true
        );

        if ($requiresPaymentConfirmation && ! $enrollment->hasConfirmedPayment()) {
            return back()
                ->withInput()
                ->withErrors([
                    'status' => 'A confirmação da matrícula depende da confirmação do pagamento. Registe e confirme o pagamento primeiro ou guarde a matrícula como Pendente.',
                ]);
        }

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

        $message = $registration->isConfirmed()
            ? 'Matrícula registada e confirmada com sucesso.'
            : 'Matrícula registada como Pendente. A confirmação será efectuada após a confirmação do pagamento.';

        return redirect()->route('registration.index')
            ->with('success', $message);
    }

    /**
     * Exibe os detalhes completos da matrícula, incluindo a situação financeira,
     * histórico de facturas e acção de confirmação (quando já paga).
     */
    public function show(int $id): View
    {
        $registration = Registration::with([
            'enrollment.course',
            'enrollment.payments',
            'room.course',
            'room.teacher',
            'room.classroom',
            'payments',
        ])->findOrFail($id);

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

        return view('admin.registration.edit.index', compact('registration', 'enrollments', 'rooms'));
    }

    /**
     * Actualiza os dados da matrícula mantendo a validação de curso, lotação e pagamento confirmado.
     */
    public function update(UpdateRegistrationRequest $request, int $id): RedirectResponse
    {
        $registration = Registration::findOrFail($id);
        $validated = $request->validated();

        $enrollment = Enrollment::with(['course', 'payments'])->findOrFail($validated['enrollment_id']);
        $room = Room::withCount([
            'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
        ])->findOrFail($validated['room_id']);

        if ((int) $room->course_id !== (int) $enrollment->course_id) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada não pertence ao curso desta inscrição.']);
        }

        if ((int) $room->id !== (int) $registration->room_id && $room->isFull()) {
            return back()
                ->withInput()
                ->withErrors(['room_id' => 'A turma selecionada já atingiu a capacidade máxima.']);
        }

        $requiresPaymentConfirmation = in_array(
            $validated['status'],
            [Registration::STATUS_ACTIVE, Registration::STATUS_COMPLETED],
            true
        );

        // Impede promover a matrícula para Activa/Concluída sem pagamento confirmado.
        if ($requiresPaymentConfirmation && ! $enrollment->hasConfirmedPayment()) {
            return back()
                ->withInput()
                ->withErrors([
                    'status' => 'Não é possível confirmar esta matrícula sem pagamento confirmado.',
                ]);
        }

        if ($requiresPaymentConfirmation) {
            $validated['confirmed_at'] = $registration->confirmed_at ?? now();
        } elseif ($validated['status'] === Registration::STATUS_PENDING) {
            $validated['confirmed_at'] = null;
        }

        DB::transaction(function () use ($registration, $validated, $enrollment, $requiresPaymentConfirmation): void {
            if ($requiresPaymentConfirmation && empty($registration->student_number)) {
                $validated['student_number'] = Registration::generateStudentNumber($enrollment);
            }

            $registration->update($validated);

            if ($requiresPaymentConfirmation && $enrollment->status !== 'Matriculado') {
                $enrollment->update(['status' => 'Matriculado']);
            }
        });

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

        if ($registration->isConfirmed()) {
            return redirect()->route('registration.show', $registration->id)
                ->with('success', 'Esta matrícula já se encontra confirmada.');
        }

        if (! $registration->enrollment || ! $registration->enrollment->hasConfirmedPayment()) {
            return redirect()->route('registration.show', $registration->id)
                ->with('error', 'Não é possível confirmar esta matrícula enquanto o pagamento não estiver confirmado.');
        }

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

        $this->activityLogger->log(
            action: 'registration.confirmed',
            module: ActivityLog::MODULE_REGISTRATIONS,
            description: "Confirmou a matrícula {$registration->formattedCode()} de {$registration->enrollment->name} (n.º {$registration->displayStudentNumber()}).",
            subject: $registration,
            subjectLabel: $registration->formattedCode(),
            properties: ['student_number' => $registration->student_number],
        );

        return redirect()->route('registration.show', $registration->id)
            ->with('success', 'Matrícula confirmada com sucesso com base no pagamento validado.');
    }

    /**
     * Elimina logicamente (SoftDelete) a matrícula especificada.
     */
    public function destroy(int $id): RedirectResponse
    {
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
}
