<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\View\View;

class dashboardController extends Controller
{
    /**
     * Display the operational and analytical dashboard.
     */
    public function index(): View
    {
        $totalCourses = Course::count();
        $activeCourses = Course::where('status', true)->count();

        $totalClassrooms = Classroom::count();
        $totalPhysicalSeats = (int) Classroom::sum('capacity');

        $totalTeachers = Teacher::count();

        $totalRooms = Room::count();
        $openRooms = Room::where('status', 'Aberta')->count();
        $ongoingRooms = Room::where('status', 'Em curso')->count();

        $totalEnrollments = Enrollment::count();
        $pendingEnrollments = Enrollment::where('status', 'Pendente')->count();

        $totalRegistrations = Registration::count();
        $activeRegistrations = Registration::where('status', 'Activa')->count();
        $currentYear = (string) now()->year;
        $registrationsCurrentYear = Registration::where('academic_year', 'like', $currentYear.'%')->count();

        $activeRoomsQuery = Room::with(['course', 'teacher', 'classroom'])
            ->withCount('registrations')
            ->whereIn('status', ['Aberta', 'Em curso']);

        $activeRoomsCollection = (clone $activeRoomsQuery)->get();
        $totalRoomCapacity = (int) $activeRoomsCollection->sum('max_capacity');
        $totalOccupiedSeats = (int) $activeRoomsCollection->sum('registrations_count');
        $occupancyRate = $totalRoomCapacity > 0
            ? (int) min(100, round(($totalOccupiedSeats / $totalRoomCapacity) * 100))
            : 0;

        $activeRooms = $activeRoomsQuery->latest()->limit(5)->get();

        $recentRegistrations = Registration::with(['enrollment.course', 'room'])
            ->latest()
            ->limit(5)
            ->get();

        $chartData = $this->buildChartData();

        return view('admin.dashboard.index', compact(
            'totalCourses',
            'activeCourses',
            'totalClassrooms',
            'totalPhysicalSeats',
            'totalTeachers',
            'totalRooms',
            'openRooms',
            'ongoingRooms',
            'totalEnrollments',
            'pendingEnrollments',
            'totalRegistrations',
            'activeRegistrations',
            'currentYear',
            'registrationsCurrentYear',
            'totalRoomCapacity',
            'totalOccupiedSeats',
            'occupancyRate',
            'activeRooms',
            'recentRegistrations',
            'chartData',
        ));
    }

    /**
     * Build JSON-serializable datasets for Chart.js visualizations.
     *
     * @return array{
     *     monthsLabels: list<string>,
     *     monthlyEnrollments: list<int>,
     *     monthlyStudents: list<int>,
     *     monthlyRevenue: list<float>,
     *     shiftLabels: list<string>,
     *     shiftSeries: list<int>,
     * }
     */
    private function buildChartData(): array
    {
        $monthNames = [
            1 => 'Jan',
            2 => 'Fev',
            3 => 'Mar',
            4 => 'Abr',
            5 => 'Mai',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Ago',
            9 => 'Set',
            10 => 'Out',
            11 => 'Nov',
            12 => 'Dez',
        ];

        $startOfRange = Carbon::now()->startOfMonth()->subMonths(5);

        $enrollmentsByMonth = Enrollment::where('created_at', '>=', $startOfRange)
            ->get(['created_at'])
            ->groupBy(fn (Enrollment $enrollment): string => $enrollment->created_at->format('Y-m'));

        $registrationsByMonth = Registration::with('enrollment.course')
            ->where('created_at', '>=', $startOfRange)
            ->get()
            ->groupBy(fn (Registration $registration): string => $registration->created_at->format('Y-m'));

        $monthsLabels = [];
        $monthlyEnrollments = [];
        $monthlyStudents = [];
        $monthlyRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $monthRegistrations = $registrationsByMonth->get($key, collect());

            $monthsLabels[] = $monthNames[$month->month].'/'.$month->format('y');
            $monthlyEnrollments[] = $enrollmentsByMonth->get($key, collect())->count();
            $monthlyStudents[] = $monthRegistrations->count();
            $monthlyRevenue[] = (float) $monthRegistrations->sum(
                fn (Registration $registration): float => (float) ($registration->enrollment?->course?->value ?? 0)
            );
        }

        $shiftLabels = ['Manhã', 'Tarde', 'Pós-Laboral'];
        $shiftCounts = Room::selectRaw('shift, COUNT(*) as total')
            ->groupBy('shift')
            ->pluck('total', 'shift');

        $shiftSeries = array_map(
            fn (string $shift): int => (int) ($shiftCounts[$shift] ?? 0),
            $shiftLabels
        );

        return [
            'monthsLabels' => $monthsLabels,
            'monthlyEnrollments' => $monthlyEnrollments,
            'monthlyStudents' => $monthlyStudents,
            'monthlyRevenue' => $monthlyRevenue,
            'shiftLabels' => $shiftLabels,
            'shiftSeries' => $shiftSeries,
        ];
    }
}
