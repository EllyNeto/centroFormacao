<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\SendContactMessageRequest;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use App\Services\EmailNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controlador das Páginas Públicas do Site Institucional (`SiteController`).
 *
 * Responsável pela página inicial, catálogo e detalhes de cursos, página institucional
 * Sobre Nós, listagem de formadores e página de contactos com envio de email.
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
     * Exibe a página inicial do site com cursos em destaque, turmas abertas e indicadores reais.
     */
    public function home(): View
    {
        $courses = Course::query()
            ->where('status', true)
            ->withCount([
                'rooms as open_rooms_count' => fn ($query) => $query->where('status', 'Aberta'),
            ])
            ->latest('id')
            ->limit(8)
            ->get();

        $openRooms = Room::query()
            ->where('status', 'Aberta')
            ->with('course')
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', Registration::STATUS_ACTIVE),
            ])
            ->orderBy('start_date')
            ->limit(3)
            ->get();

        $stats = [
            'courses' => Course::where('status', true)->count(),
            'teachers' => Teacher::count(),
            'rooms' => Room::where('status', 'Aberta')->count(),
            'enrollments' => Enrollment::count(),
        ];

        return view('site.home.index', compact('courses', 'openRooms', 'stats'));
    }

    /**
     * Exibe a página institucional "Sobre Nós" com indicadores gerais do centro.
     */
    public function about(): View
    {
        $stats = [
            'courses' => Course::where('status', true)->count(),
            'teachers' => Teacher::count(),
            'rooms' => Room::where('status', 'Aberta')->count(),
            'enrollments' => Enrollment::count(),
        ];

        return view('site.about.index', compact('stats'));
    }

    /**
     * Lista os cursos activos com suporte a pesquisa textual.
     */
    public function courses(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        $query = Course::query()
            ->where('status', true)
            ->withCount([
                'rooms as open_rooms_count' => fn ($query) => $query->where('status', 'Aberta'),
            ]);

        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        $courses = $query->orderBy('name')->paginate(12)->withQueryString();

        return view('site.course.list.index', compact('courses', 'search'));
    }

    /**
     * Exibe a ficha detalhada de um curso activo, turmas abertas e formadores associados.
     */
    public function courseShow(Course $course): View
    {
        if (! $course->status) {
            abort(404);
        }

        $openRooms = Room::query()
            ->where('course_id', $course->id)
            ->where('status', 'Aberta')
            ->with(['teacher', 'classroom'])
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', Registration::STATUS_ACTIVE),
            ])
            ->orderBy('start_date')
            ->get();

        $teachers = $openRooms
            ->pluck('teacher')
            ->filter()
            ->unique('id')
            ->values();

        return view('site.course.details.index', compact('course', 'openRooms', 'teachers'));
    }

    /**
     * Exibe a equipa de formadores do centro.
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

        $sent = $this->emailService->sendContactMessage([
            'name' => (string) $validated['name'],
            'email' => (string) $validated['email'],
            'phone' => isset($validated['phone']) ? (string) $validated['phone'] : null,
            'subject' => (string) $validated['subject'],
            'message' => (string) $validated['message'],
        ]);

        if (! $sent) {
            return back()
                ->withInput()
                ->with('error', 'Não foi possível enviar a sua mensagem neste momento. Por favor, tente novamente mais tarde ou contacte-nos por telefone.');
        }

        return redirect()
            ->route('site.contact.index')
            ->with('success', 'Mensagem enviada com sucesso! A nossa secretaria responderá brevemente para o seu email.');
    }
}
