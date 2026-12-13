<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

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

        $students = $query->paginate(10)->withQueryString();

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

        return view('admin.student.list.index', compact(
            'students',
            'totalStudents',
            'activeRoomsWithStudents',
            'courses',
            'rooms',
            'academicYears',
            'search',
            'courseFilter',
            'roomFilter',
            'academicYearFilter',
        ));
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
