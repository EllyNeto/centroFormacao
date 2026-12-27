<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Site\SiteGraduateController;
use App\Models\Course;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controlador Administrativo de Finalistas e Certificados (`GraduateController`).
 *
 * Permite pesquisar formandos finalistas (matrícula confirmada numa turma concluída)
 * e emitir/imprimir o respectivo certificado oficial com QR Code de autenticidade
 * e aba de assinatura digital do Director.
 */
class GraduateController extends Controller
{
    /**
     * Lista e pesquisa os finalistas com filtros por texto, curso, turma concluída e ano lectivo.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $graduates = $query->get();

        $totalGraduates = Registration::query()->graduates()->count();
        $completedRoomsCount = Room::where('status', 'Concluída')->count();

        $courses = Course::orderBy('name')->get(['id', 'name']);
        $rooms = Room::where('status', 'Concluída')->orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::query()
            ->graduates()
            ->select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        return view('admin.graduate.list.index', [
            'graduates' => $graduates,
            'totalGraduates' => $totalGraduates,
            'completedRoomsCount' => $completedRoomsCount,
            'courses' => $courses,
            'rooms' => $rooms,
            'academicYears' => $academicYears,
            'search' => $filters['search'],
            'courseFilter' => $filters['course_id'],
            'roomFilter' => $filters['room_id'],
            'academicYearFilter' => $filters['academic_year'],
        ]);
    }

    /**
     * Exibe o certificado oficial imprimível de um finalista a partir do painel administrativo.
     */
    public function certificate(int $id): View
    {
        $graduate = Registration::query()
            ->graduates()
            ->with([
                'enrollment.course',
                'room.course',
                'room.teacher',
                'room.classroom',
            ])
            ->findOrFail($id);

        return SiteGraduateController::renderCertificateView(
            graduate: $graduate,
            backUrl: route('graduate.index'),
            backLabel: 'Voltar aos Finalistas',
        );
    }

    /**
     * Constrói a query filtrada de finalistas seguindo o mesmo padrão de `StudentController`.
     *
     * @return array{0: Builder<Registration>, 1: array{search: string, course_id: int|null, room_id: int|null, academic_year: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $courseFilter = $request->integer('course_id') ?: null;
        $roomFilter = $request->integer('room_id') ?: null;
        $academicYearFilter = trim($request->string('academic_year')->toString());

        $query = Registration::query()
            ->graduates()
            ->with([
                'enrollment.course',
                'room.course',
                'room.teacher',
                'room.classroom',
            ])
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id');

        // Converte códigos iniciados por `CERT-` para o formato interno `MAT-` antes da filtragem
        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $likeTerm = '%'.$escapedSearch.'%';
            $normalizedCode = strtoupper((string) preg_replace('/\s+/', '', $search));
            $registrationCodeTerm = str_starts_with($normalizedCode, 'CERT-')
                ? 'MAT-'.substr($normalizedCode, 5)
                : $normalizedCode;
            $hasRegistrationCode = Schema::hasColumn('registrations', 'registration_code');

            $query->where(function (Builder $subQuery) use ($likeTerm, $registrationCodeTerm, $hasRegistrationCode): void {
                $subQuery->where('student_number', 'like', $likeTerm);

                if ($hasRegistrationCode) {
                    $subQuery->orWhere('registration_code', 'like', $likeTerm)
                        ->orWhere('registration_code', $registrationCodeTerm);
                }

                $subQuery->orWhereHas('enrollment', function (Builder $enrollmentQuery) use ($likeTerm): void {
                    $enrollmentQuery->where('name', 'like', $likeTerm)
                        ->orWhere('number_of_identify', 'like', $likeTerm)
                        ->orWhere('email', 'like', $likeTerm)
                        ->orWhere('phone', 'like', $likeTerm);
                });
            });
        }

        if ($courseFilter !== null) {
            $query->whereHas('enrollment', function (Builder $enrollmentQuery) use ($courseFilter): void {
                $enrollmentQuery->where('course_id', $courseFilter);
            });
        }

        if ($roomFilter !== null) {
            $query->where('room_id', $roomFilter);
        }

        if ($academicYearFilter !== '') {
            $query->where('academic_year', $academicYearFilter);
        }

        return [$query, [
            'search' => $search,
            'course_id' => $courseFilter,
            'room_id' => $roomFilter,
            'academic_year' => $academicYearFilter,
        ]];
    }
}
