<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador da Aba Formandos (`StudentController`).
 *
 * Apresenta todos os formandos cuja matrícula já foi confirmada/activada,
 * com pesquisa rápida, filtros por curso, turma e ano lectivo e ficha individual.
 */
class StudentController extends Controller
{
    /**
     * Estados de matrícula que qualificam o candidato como formando confirmado.
     *
     * @var list<string>
     */
    private const CONFIRMED_STATUSES = [
        Registration::STATUS_ACTIVE,
        'Activa',
        'Concluída',
    ];

    /**
     * Lista os formandos com matrícula confirmada e os respectivos indicadores resumidos.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $students = $query->get();

        $totalStudents = Registration::whereIn('status', self::CONFIRMED_STATUSES)->count();
        $activeRoomsWithStudents = Registration::whereIn('status', self::CONFIRMED_STATUSES)
            ->whereNotNull('room_id')
            ->distinct('room_id')
            ->count('room_id');

        $courses = Course::orderBy('name')->get(['id', 'name']);
        $rooms = Room::orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::whereIn('status', self::CONFIRMED_STATUSES)
            ->select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        return view('admin.student.list.index', [
            'students' => $students,
            'totalStudents' => $totalStudents,
            'activeRoomsWithStudents' => $activeRoomsWithStudents,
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
     * Gera o relatório imprimível em formato A4 dos formandos respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $students = $query->get();

        $selectedCourseName = $filters['course_id'] !== null
            ? (Course::where('id', $filters['course_id'])->value('name') ?? 'N/A')
            : 'Todos';

        $selectedRoomName = $filters['room_id'] !== null
            ? (Room::where('id', $filters['room_id'])->value('name') ?? 'N/A')
            : 'Todas';

        $totals = [
            'total' => $students->count(),
            'rooms' => $students->pluck('room_id')->filter()->unique()->count(),
            'male' => $students->filter(static fn (Registration $student): bool => $student->enrollment?->gender === 'Masculino')->count(),
            'female' => $students->filter(static fn (Registration $student): bool => $student->enrollment?->gender === 'Feminino')->count(),
        ];

        $courseStats = $students
            ->groupBy(static fn (Registration $student): string => (string) ($student->enrollment?->course?->name ?? 'N/A'))
            ->map(static fn ($group, string $courseName): array => [
                'course_name' => $courseName,
                'count' => $group->count(),
                'male' => $group->filter(static fn (Registration $student): bool => $student->enrollment?->gender === 'Masculino')->count(),
                'female' => $group->filter(static fn (Registration $student): bool => $student->enrollment?->gender === 'Feminino')->count(),
            ])
            ->sortByDesc('count')
            ->values();

        return view('admin.student.report.print', compact(
            'students',
            'filters',
            'selectedCourseName',
            'selectedRoomName',
            'totals',
            'courseStats',
        ));
    }

    /**
     * Exporta o relatório de formandos filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $students = $query->get();
        $filename = 'relatorio-formandos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($students): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nº Estudante',
                'Código Matrícula',
                'Formando',
                'Tipo de Documento',
                'Nº Documento',
                'Género',
                'Contacto',
                'Email',
                'Curso',
                'Turma',
                'Ano Lectivo',
                'Confirmado Em',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($students as $student) {
                fputcsv($handle, [
                    $sanitizeCsv($student->student_number ?: '-'),
                    $student->formattedCode(),
                    $sanitizeCsv($student->enrollment->name ?? 'N/A'),
                    $sanitizeCsv($student->enrollment?->documentTypeLabel(true) ?? 'BI'),
                    $sanitizeCsv($student->enrollment->number_of_identify ?? '-'),
                    $sanitizeCsv($student->enrollment?->gender ?: '-'),
                    $sanitizeCsv($student->enrollment->phone ?? '-'),
                    $sanitizeCsv($student->enrollment->email ?? '-'),
                    $sanitizeCsv($student->enrollment->course->name ?? 'N/A'),
                    $sanitizeCsv($student->room->name ?? 'N/A'),
                    $sanitizeCsv($student->academic_year),
                    $student->confirmed_at ? $student->confirmed_at->format('d/m/Y') : '-',
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de formandos partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<Registration>, 1: array{search: string, course_id: int|null, room_id: int|null, academic_year: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $courseFilter = $request->integer('course_id') ?: null;
        $roomFilter = $request->integer('room_id') ?: null;
        $academicYearFilter = trim($request->string('academic_year')->toString());

        $query = Registration::with([
            'enrollment.course',
            'enrollment.payments',
            'room.classroom',
            'room.teacher',
        ])
            ->whereIn('status', self::CONFIRMED_STATUSES)
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id');

        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $likeTerm = '%'.$escapedSearch.'%';
            $hasRegistrationCode = Schema::hasColumn('registrations', 'registration_code');

            $query->where(function ($subQuery) use ($likeTerm, $hasRegistrationCode): void {
                $subQuery->where('student_number', 'like', $likeTerm);

                if ($hasRegistrationCode) {
                    $subQuery->orWhere('registration_code', 'like', $likeTerm);
                }

                $subQuery->orWhereHas('enrollment', function ($enrollmentQuery) use ($likeTerm): void {
                    $enrollmentQuery->where('name', 'like', $likeTerm)
                        ->orWhere('number_of_identify', 'like', $likeTerm)
                        ->orWhere('email', 'like', $likeTerm)
                        ->orWhere('phone', 'like', $likeTerm);
                });
            });
        }

        if ($courseFilter !== null) {
            $query->whereHas('enrollment', function ($enrollmentQuery) use ($courseFilter): void {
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

    /**
     * Exibe a ficha individual completa de um formando com matrícula confirmada.
     */
    public function show(int $id): View
    {
        $student = Registration::with([
            'enrollment.course',
            'enrollment.payments',
            'room.course',
            'room.teacher',
            'room.classroom',
            'payments',
        ])
            ->whereIn('status', self::CONFIRMED_STATUSES)
            ->findOrFail($id);

        if ($student->room) {
            $student->room->loadCount([
                'registrations' => fn ($query) => $query->whereIn('status', self::CONFIRMED_STATUSES),
            ]);
        }

        return view('admin.student.details.index', compact('student'));
    }
}
