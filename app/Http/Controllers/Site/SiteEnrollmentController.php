<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\LookupPublicEnrollmentRequest;
use App\Http\Requests\Site\StorePublicEnrollmentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\ActivityLogger;
use App\Services\EmailNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador de Pré-Inscrição Pública Online (`SiteEnrollmentController`).
 *
 * Permite aos candidatos registarem a sua inscrição directamente a partir do site,
 * consultarem o estado da candidatura e receberem automaticamente o email de confirmação.
 */
class SiteEnrollmentController extends Controller
{
    /** Chave de sessão usada para mostrar o comprovativo apenas ao candidato que submeteu o formulário. */
    private const SESSION_LAST_ENROLLMENT_KEY = 'site_last_enrollment_id';

    /**
     * Injecta os serviços de disparo de emails e auditoria.
     */
    public function __construct(
        private readonly EmailNotificationService $emailService,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Exibe o formulário público de inscrição online.
     */
    public function create(Request $request): View
    {
        $courses = Course::query()
            ->where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'area', 'description', 'image', 'duration', 'duration_unit', 'status']);

        $genders = Enrollment::GENDERS;
        $shifts = Enrollment::SHIFTS;

        $selectedCourseId = $request->query('course_id');
        $selectedShift = $request->query('shift');

        return view('site.enrollment.create.index', compact(
            'courses',
            'genders',
            'shifts',
            'selectedCourseId',
            'selectedShift',
        ));
    }

    /**
     * Regista a inscrição online, grava auditoria e dispara o email de confirmação ao candidato.
     */
    public function store(StorePublicEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $course = Course::where('status', true)->findOrFail($validated['course_id']);

        $enrollment = Enrollment::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'document_type' => $validated['document_type'],
            'number_of_identify' => $validated['number_of_identify'],
            'gender' => $validated['gender'],
            'course_id' => $course->id,
            'shift' => $validated['shift'],
            'status' => 'Pendente',
            'date' => now(),
            'course_fee' => $course->value,
            'discount_amount' => 0,
        ]);

        $enrollment->setRelation('course', $course);

        // Regista a inscrição online no log de auditoria do sistema
        $this->activityLogger->log(
            action: 'enrollment.public_created',
            module: ActivityLog::MODULE_ENROLLMENTS,
            description: "Pré-inscrição online {$enrollment->formattedCode()} submetida pelo site por {$enrollment->name} no curso {$course->name} ({$enrollment->shift}).",
            subject: $enrollment,
            subjectLabel: $enrollment->formattedCode(),
            request: $request,
        );

        // Dispara o email de confirmação para o candidato
        $this->emailService->sendEnrollmentConfirmation($enrollment);

        // Guarda o ID na sessão do visitante para apresentar o comprovativo sem expor inscrições de terceiros
        $request->session()->put(self::SESSION_LAST_ENROLLMENT_KEY, $enrollment->id);

        return redirect()
            ->route('site.enrollment.confirmation')
            ->with(
                'success',
                "Inscrição {$enrollment->formattedCode()} registada com sucesso! Enviámos a confirmação para {$enrollment->email}."
            );
    }

    /**
     * Exibe o comprovativo/recibo da inscrição recém-submetida na sessão actual.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        $enrollmentId = $request->session()->get(self::SESSION_LAST_ENROLLMENT_KEY);
        if (! is_int($enrollmentId) && ! ctype_digit((string) $enrollmentId)) {
            return redirect()
                ->route('site.enrollment.create')
                ->with('warning', 'Não existe nenhum comprovativo de inscrição activo nesta sessão. Preencha o formulário abaixo ou consulte a sua inscrição.');
        }

        $enrollment = Enrollment::with('course:id,name,duration,duration_unit')->find((int) $enrollmentId);
        if (! $enrollment) {
            return redirect()
                ->route('site.enrollment.create')
                ->with('warning', 'O comprovativo solicitado já não se encontra disponível. Caso já esteja inscrito, consulte o estado na página de consulta.');
        }

        return view('site.enrollment.details.index', compact('enrollment'));
    }

    /**
     * Exibe a página dedicada à consulta do estado da inscrição.
     */
    public function consult(Request $request): View
    {
        $initialQuery = strtoupper(trim($request->string('query')->toString()));

        return view('site.consult.index', compact('initialQuery'));
    }

    /**
     * Consulta o estado actual de uma ou mais inscrições mediante código oficial ou número do BI.
     *
     * Responde em JSON para pedidos assíncronos (AJAX) ou redirecciona com alertas de sessão
     * quando o formulário é submetido de forma tradicional.
     */
    public function lookup(LookupPublicEnrollmentRequest $request): JsonResponse|RedirectResponse
    {
        $query = Enrollment::query()->with(['course:id,name,duration,duration_unit']);

        if ($request->isCodeLookup()) {
            $enrollmentId = $request->enrollmentId();
            $enrollments = $enrollmentId !== null
                ? $query->whereKey($enrollmentId)->get()
                : collect();
        } else {
            $enrollments = $query
                ->where('number_of_identify', (string) $request->identityNumber())
                ->latest('id')
                ->limit(5)
                ->get();
        }

        if ($enrollments->isEmpty()) {
            $notFoundMessage = 'Não encontrámos nenhuma inscrição com o código ou número de documento indicado.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $notFoundMessage,
                ], 404);
            }

            return redirect()
                ->route('site.consult.index')
                ->withInput()
                ->with('error', $notFoundMessage);
        }

        $items = $enrollments->map(function (Enrollment $enrollment): array {
            $nextStep = match ($enrollment->status) {
                'Matriculado' => 'A sua matrícula está confirmada. Consulte o seu email para as informações de início das aulas.',
                'Pago' => 'A sua inscrição foi validada pela secretaria. Em breve receberá a confirmação final por email.',
                'Lista de Espera' => 'A sua candidatura encontra-se em lista de espera prioritária. Entraremos em contacto brevemente.',
                'Cancelado' => 'Esta inscrição foi cancelada. Caso deseje retomar, submeta uma nova inscrição ou contacte a secretaria.',
                default => 'Apresente o código '.$enrollment->formattedCode().' na secretaria para concluir o processo de matrícula.',
            };

            return [
                'code' => $enrollment->formattedCode(),
                'name' => $enrollment->name,
                'course_name' => $enrollment->course?->name ?? 'Curso não disponível',
                'course_duration' => (int) ($enrollment->course?->duration ?? 0),
                'course_duration_unit' => $enrollment->course?->resolvedDurationUnit() ?? Course::DURATION_UNIT_WEEKS,
                'course_duration_label' => $enrollment->course?->formattedDuration(true) ?? '—',
                'shift' => $enrollment->shift,
                'status' => $enrollment->status,
                'submitted_at' => ($enrollment->date ?? $enrollment->created_at)?->format('d/m/Y') ?? '—',
                'next_step' => $nextStep,
            ];
        })->values()->all();

        $successMessage = count($items) === 1
            ? 'Inscrição encontrada com sucesso! Consulte abaixo o estado actual da sua candidatura.'
            : 'Encontrámos '.count($items).' inscrições associadas ao número de documento indicado.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'enrollment' => $items[0],
                'enrollments' => $items,
            ]);
        }

        return redirect()
            ->route('site.consult.index')
            ->withInput()
            ->with('success', $successMessage)
            ->with('consult_results', $items);
    }
}
