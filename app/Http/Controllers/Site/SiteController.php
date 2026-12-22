<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\SendContactMessageRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Teacher;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador das Páginas Públicas do Site Institucional (`SiteController`).
 *
 * Responsável pela landing page dinâmica principal, catálogo e detalhes de cursos,
 * página institucional Sobre Nós e página de contactos.
 */
class SiteController extends Controller
{
    /**
     * Injecta o serviço centralizado de disparo de emails.
     */
    public function __construct(
        private readonly EmailNotificationService $emailService,
    ) {}

    /**
     * Exibe a página inicial do site público com destaque de cursos e catálogo interactivo.
     *
     * Os processos de inscrição online e consulta de estado são tratados nas suas
     * respectivas páginas dedicadas (`site.enrollment.create` e `site.consult.index`).
     */
    public function home(): View
    {
        $courses = Course::query()
            ->where('status', true)
            ->orderBy('name')
            ->get(['id', 'name', 'area', 'description', 'image', 'duration', 'duration_unit', 'status']);

        $stats = [
            'courses' => $courses->count(),
            'enrollments' => Enrollment::count(),
        ];

        $areaFilters = [
            'all' => 'Todos',
            ...Course::AREAS,
        ];

        $areaCounts = [
            'all' => $courses->count(),
            Course::AREA_TECHNOLOGY => 0,
            Course::AREA_ADMINISTRATION => 0,
            Course::AREA_OTHER => 0,
        ];

        foreach ($courses as $course) {
            $areaKey = $course->resolvedArea();
            $areaCounts[$areaKey] = ($areaCounts[$areaKey] ?? 0) + 1;
        }

        // Prepara os dados dos cursos em formato serializável (JSON) para o frontend.
        // O campo `image` recebe o URL público da capa resolvida por `Course::coverImageUrl()`,
        // usado no carrossel do hero e no modal de detalhes da página inicial.
        $coursesPayload = $courses->values()->map(function (Course $course): array {
            return [
                'id' => $course->id,
                'name' => $course->name,
                'area' => $course->resolvedArea(),
                'area_label' => $course->areaLabel(),
                'description' => $course->description ?: 'Curso de formação profissional orientado para a prática em sala equipada, com certificação final.',
                'duration' => (int) $course->duration,
                'duration_unit' => $course->resolvedDurationUnit(),
                'duration_label' => $course->formattedDuration(true),
                'image' => $course->coverImageUrl(),
            ];
        })->all();

        return view('site.home.index', compact(
            'courses',
            'coursesPayload',
            'areaFilters',
            'areaCounts',
            'stats',
        ));
    }

    /**
     * Exibe a página institucional "Sobre Nós" com indicadores gerais do centro.
     */
    public function about(): View
    {
        $stats = [
            'courses' => Course::where('status', true)->count(),
            'enrollments' => Enrollment::count(),
        ];

        return view('site.about.index', compact('stats'));
    }

    /**
     * Lista os cursos activos com suporte a pesquisa textual e filtro por área formativa.
     */
    public function courses(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $requestedArea = strtolower(trim($request->string('area')->toString()));
        $selectedArea = array_key_exists($requestedArea, Course::AREAS) ? $requestedArea : 'all';

        $areaFilters = [
            'all' => 'Todos',
            ...Course::AREAS,
        ];

        $activeCoursesMeta = Course::query()
            ->where('status', true)
            ->get(['id', 'name', 'area', 'description']);

        $areaCounts = [
            'all' => $activeCoursesMeta->count(),
            Course::AREA_TECHNOLOGY => 0,
            Course::AREA_ADMINISTRATION => 0,
            Course::AREA_OTHER => 0,
        ];

        $matchingIds = [];
        foreach ($activeCoursesMeta as $courseMeta) {
            $areaKey = $courseMeta->resolvedArea();
            $areaCounts[$areaKey] = ($areaCounts[$areaKey] ?? 0) + 1;

            if ($selectedArea !== 'all' && $areaKey === $selectedArea) {
                $matchingIds[] = $courseMeta->id;
            }
        }

        $query = Course::query()
            ->where('status', true)
            ->select(['id', 'name', 'area', 'description', 'image', 'duration', 'duration_unit', 'status']);

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        if ($selectedArea !== 'all') {
            $query->whereIn('id', $matchingIds);
        }

        $courses = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('site.course.list.index', compact('courses', 'search', 'selectedArea', 'areaFilters', 'areaCounts'));
    }

    /**
     * Exibe a página de formadores (mantida para compatibilidade de rota).
     */
    public function teachers(): View
    {
        $teachers = Teacher::query()
            ->orderBy('name')
            ->get();

        return view('site.teacher.list.index', compact('teachers'));
    }

    /**
     * Exibe a página de contactos com informações institucionais e formulário de envio.
     */
    public function contact(): View
    {
        return view('site.contact.index');
    }

    /**
     * Processa o formulário de contactos e dispara o email para a secretaria do centro.
     */
    public function sendContact(SendContactMessageRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $fromHome = $request->input('source') === 'home';

        $sent = $this->emailService->sendContactMessage([
            'name' => (string) $validated['name'],
            'email' => (string) $validated['email'],
            'phone' => isset($validated['phone']) ? (string) $validated['phone'] : null,
            'subject' => (string) $validated['subject'],
            'message' => (string) $validated['message'],
        ]);

        if (! $sent) {
            $errorMessage = 'Não foi possível enviar a sua mensagem neste momento. Por favor, tente novamente mais tarde ou contacte-nos por telefone.';

            if ($fromHome) {
                return redirect()
                    ->to(route('site.home').'#contactos')
                    ->withInput()
                    ->with('contact_error', $errorMessage);
            }

            return back()
                ->withInput()
                ->with('error', $errorMessage);
        }

        $successMessage = 'Mensagem enviada com sucesso! A nossa secretaria responderá brevemente para o seu email.';

        if ($fromHome) {
            return redirect()
                ->to(route('site.home').'#contactos')
                ->with('contact_success', $successMessage)
                ->with('success', $successMessage);
        }

        return redirect()
            ->route('site.contact.index')
            ->with('success', $successMessage);
    }
}
