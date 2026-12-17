<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StorePublicEnrollmentRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Enrollment;
use App\Services\ActivityLogger;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador de Pré-Inscrição Pública Online (`SiteEnrollmentController`).
 *
 * Permite aos candidatos registarem a sua pré-inscrição directamente a partir do site,
 * reduzindo as filas presenciais na secretaria, e dispara automaticamente o email
 * de confirmação com o código da inscrição.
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
     * Exibe o formulário público de pré-inscrição online.
     */
    public function create(Request $request): View
    {
        $courses = Course::query()
            ->where('status', true)
            ->orderBy('name')
            ->get();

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
     * Regista a pré-inscrição online, grava auditoria e dispara o email de confirmação ao candidato.
     */
    public function store(StorePublicEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $course = Course::where('status', true)->findOrFail($validated['course_id']);

        $enrollment = Enrollment::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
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

        // Regista a pré-inscrição online no log de auditoria do sistema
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

        return redirect()->route('site.enrollment.confirmation');
    }

    /**
     * Exibe o comprovativo da pré-inscrição recém-submetida na sessão actual.
     */
    public function confirmation(Request $request): View|RedirectResponse
    {
        $enrollmentId = $request->session()->get(self::SESSION_LAST_ENROLLMENT_KEY);
        if (! is_int($enrollmentId) && ! ctype_digit((string) $enrollmentId)) {
            return redirect()->route('site.enrollment.create');
        }

        $enrollment = Enrollment::with('course')->find((int) $enrollmentId);
        if (! $enrollment) {
            return redirect()->route('site.enrollment.create');
        }

        return view('site.enrollment.details.index', compact('enrollment'));
    }
}
