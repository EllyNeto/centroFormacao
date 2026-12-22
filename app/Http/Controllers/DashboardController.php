<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Room;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Controlador do Painel de Controlo Principal (`dashboardController`).
 *
 * Consolida os indicadores operacionais e financeiros em tempo real:
 * cursos, salas, formadores, turmas e taxa de ocupação, inscrições,
 * matrículas confirmadas vs. pendentes, receita real confirmada,
 * distribuição por curso, estado dos pagamentos e gráficos semestrais.
 */
class DashboardController extends Controller
{
    /**
     * Carrega todos os KPIs, listas recentes e séries para os gráficos do Dashboard.
     */
    public function index(): View
    {
        // Indicadores de catálogo e recursos físicos/humanos.
        $totalCourses = Course::count();
        $activeCourses = Course::where('status', true)->count();

        $totalClassrooms = Classroom::count();
        $totalPhysicalSeats = (int) Classroom::sum('capacity');

        $totalTeachers = Teacher::count();

        // Indicadores de turmas.
        $totalRooms = Room::count();
        $openRooms = Room::where('status', 'Aberta')->count();
        $ongoingRooms = Room::where('status', 'Em curso')->count();

        // Indicadores de inscrições, género (Homens vs. Mulheres) e matrículas.
        $totalEnrollments = Enrollment::count();
        $pendingEnrollments = Enrollment::where('status', 'Pendente')->count();

        // Calcula indicadores de género entre candidatos inscritos
        $maleEnrollments = Enrollment::where('gender', 'Masculino')->count();
        $femaleEnrollments = Enrollment::where('gender', 'Feminino')->count();
        $unspecifiedGenderEnrollments = max(0, $totalEnrollments - $maleEnrollments - $femaleEnrollments);
        $knownGenderTotal = $maleEnrollments + $femaleEnrollments;
        $malePercent = $knownGenderTotal > 0 ? round(($maleEnrollments / $knownGenderTotal) * 100, 1) : 0.0;
        $femalePercent = $knownGenderTotal > 0 ? round(100.0 - $malePercent, 1) : 0.0;

        $genderStats = [
            'male_count' => $maleEnrollments,
            'female_count' => $femaleEnrollments,
            'unspecified_count' => $unspecifiedGenderEnrollments,
            'known_total' => $knownGenderTotal,
            'male_percentage' => $malePercent,
            'female_percentage' => $femalePercent,
        ];

        // Consolida contagens de matrículas e taxa de conversão inscrição -> matrícula confirmada
        $totalRegistrations = Registration::count();
        $activeRegistrations = Registration::where('status', Registration::STATUS_ACTIVE)->count();
        $confirmedRegistrationsCount = Registration::whereIn('status', [
            Registration::STATUS_ACTIVE,
            Registration::STATUS_COMPLETED,
        ])->count();
        $pendingRegistrations = Registration::where('status', Registration::STATUS_PENDING)->count();
        $conversionRate = $totalEnrollments > 0
            ? round(($confirmedRegistrationsCount / $totalEnrollments) * 100, 1)
            : 0.0;
        $currentYear = (string) now()->year;
        $registrationsCurrentYear = Registration::where('academic_year', 'like', $currentYear.'%')->count();

        // Indicadores financeiros reais baseados na tabela `payments`.
        $confirmedRevenue = (float) Payment::confirmed()->sum('amount');
        $confirmedPaymentsCount = Payment::confirmed()->count();
        $pendingPaymentsCount = Payment::pending()->count();
        $pendingPaymentsAmount = (float) Payment::pending()->sum('amount');

        $currentMonthRevenue = (float) Payment::confirmed()
            ->whereYear('payment_date', now()->year)
            ->whereMonth('payment_date', now()->month)
            ->sum('amount');

        // Cálculo da taxa global de ocupação nas turmas abertas e em curso (excluindo canceladas).
        $activeRoomsQuery = Room::with(['course', 'teacher', 'classroom'])
            ->withCount([
                'registrations' => fn ($query) => $query->where('status', '!=', Registration::STATUS_CANCELED),
            ])
            ->whereIn('status', ['Aberta', 'Em curso']);

        $activeRoomsCollection = (clone $activeRoomsQuery)->get();
        $totalRoomCapacity = (int) $activeRoomsCollection->sum('max_capacity');
        $totalOccupiedSeats = (int) $activeRoomsCollection->sum('registrations_count');
        $occupancyRate = $totalRoomCapacity > 0
            ? (int) min(100, round(($totalOccupiedSeats / $totalRoomCapacity) * 100))
            : 0;

        // Salas físicas actualmente com turmas activas (para o widget de ocupação de salas).
        $occupiedClassroomsCount = $activeRoomsCollection
            ->pluck('classroom_id')
            ->filter()
            ->unique()
            ->count();

        $activeRooms = $activeRoomsQuery->orderBy('start_time')->limit(5)->get();

        // Últimas 5 matrículas e últimos 5 pagamentos para acompanhamento rápido na secretaria.
        $recentRegistrations = Registration::with(['enrollment.course', 'enrollment.payments', 'room'])
            ->latest()
            ->limit(5)
            ->get();

        $recentPayments = Payment::with(['enrollment.course', 'registration'])
            ->latest('payment_date')
            ->latest('id')
            ->limit(5)
            ->get();

        // Feed unificado de inscrições e matrículas recentes (cartão central do Dashboard).
        $recentEnrollmentsFeed = $this->buildRecentActivityFeed($recentRegistrations);

        // Distribuição de formandos por curso (top 4 + percentagens para o gráfico doughnut).
        $courseDistribution = $this->buildCourseDistribution();

        // Distribuição percentual do estado dos pagamentos (Confirmados vs. Pendentes).
        $totalPaymentsForStats = $confirmedPaymentsCount + $pendingPaymentsCount;
        $confirmedPaymentsPercent = $totalPaymentsForStats > 0
            ? (int) round(($confirmedPaymentsCount / $totalPaymentsForStats) * 100)
            : 0;
        $pendingPaymentsPercent = $totalPaymentsForStats > 0
            ? max(0, 100 - $confirmedPaymentsPercent)
            : 0;

        $chartData = $this->buildChartData($courseDistribution, $occupancyRate, $genderStats);

        return view('admin.dashboard.index', compact(
            'totalCourses',
            'activeCourses',
            'totalClassrooms',
            'totalPhysicalSeats',
            'occupiedClassroomsCount',
            'totalTeachers',
            'totalRooms',
            'openRooms',
            'ongoingRooms',
            'totalEnrollments',
            'pendingEnrollments',
            'genderStats',
            'conversionRate',
            'totalRegistrations',
            'activeRegistrations',
            'pendingRegistrations',
            'currentYear',
            'registrationsCurrentYear',
            'confirmedRevenue',
            'currentMonthRevenue',
            'confirmedPaymentsCount',
            'pendingPaymentsCount',
            'pendingPaymentsAmount',
            'confirmedPaymentsPercent',
            'pendingPaymentsPercent',
            'totalRoomCapacity',
            'totalOccupiedSeats',
            'occupancyRate',
            'activeRooms',
            'recentRegistrations',
            'recentPayments',
            'recentEnrollmentsFeed',
            'courseDistribution',
            'chartData',
        ));
    }

    /**
     * Constrói o feed compacto de inscrições e matrículas recentes com iniciais e URL de detalhe.
     *
     * @param  Collection<int, Registration>  $recentRegistrations
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRecentActivityFeed(Collection $recentRegistrations): Collection
    {
        $items = collect();

        // Adiciona primeiro até 4 matrículas recentes com ligação directa à ficha da matrícula
        foreach ($recentRegistrations->take(4) as $registration) {
            $name = $registration->enrollment->name ?? 'Formando';
            $items->push([
                'name' => $name,
                'initials' => $this->extractInitials($name),
                'course' => $registration->enrollment->course->name ?? 'Curso não definido',
                'timestamp' => $registration->created_at,
                'status_label' => $registration->isConfirmed() ? 'Matriculado' : $registration->status,
                'status_variant' => $registration->isConfirmed() ? 'success' : 'danger',
                'url' => route('registration.show', $registration->id),
            ]);
        }

        // Completa o feed com inscrições recentes caso existam menos de 4 matrículas
        if ($items->count() < 4) {
            $usedEnrollmentIds = $recentRegistrations->pluck('enrollment_id')->filter()->all();
            $extraEnrollments = Enrollment::with('course')
                ->when(! empty($usedEnrollmentIds), fn ($query) => $query->whereNotIn('id', $usedEnrollmentIds))
                ->latest()
                ->limit(4 - $items->count())
                ->get();

            foreach ($extraEnrollments as $enrollment) {
                $items->push([
                    'name' => $enrollment->name,
                    'initials' => $this->extractInitials($enrollment->name),
                    'course' => $enrollment->course->name ?? 'Curso não definido',
                    'timestamp' => $enrollment->created_at,
                    'status_label' => $enrollment->status === 'Matriculado' ? 'Matriculado' : $enrollment->status,
                    'status_variant' => match (true) {
                        $enrollment->status === 'Matriculado', $enrollment->status === 'Pago' => 'success',
                        $enrollment->isCanceled() => 'danger',
                        default => 'info',
                    },
                    'url' => route('enrollment.show', $enrollment->id),
                ]);
            }
        }

        // Ordena cronologicamente do evento mais recente para o mais antigo (máximo 4 itens)
        return $items
            ->sortByDesc(fn (array $item) => $item['timestamp']?->timestamp ?? 0)
            ->take(4)
            ->values();
    }

    /**
     * Extrai até duas iniciais maiúsculas a partir do nome completo do candidato/formando.
     */
    private function extractInitials(string $fullName): string
    {
        // Divide o nome completo por espaços em branco ignorando segmentos vazios
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $parts = array_values(array_filter($parts));

        if (count($parts) === 0) {
            return 'CF';
        }

        // Para nomes simples usa as duas primeiras letras; para nomes compostos usa primeira e última inicial
        if (count($parts) === 1) {
            return mb_strtoupper(mb_substr($parts[0], 0, 2));
        }

        return mb_strtoupper(mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1));
    }

    /**
     * Calcula a distribuição de inscrições pelos principais cursos para o gráfico circular.
     *
     * @return list<array{name: string, count: int, percentage: int, color: string}>
     */
    private function buildCourseDistribution(): array
    {
        $palette = ['#18181B', '#52525B', '#A1A1AA', '#D4D4D8'];

        // Obtém os 4 cursos com maior número de inscrições
        $courses = Course::withCount('enrollments')
            ->orderByDesc('enrollments_count')
            ->orderBy('name')
            ->limit(4)
            ->get();

        $total = (int) $courses->sum('enrollments_count');

        if ($courses->isEmpty()) {
            return [];
        }

        // Calcula a percentagem e atribui uma cor fixa da paleta a cada curso
        $result = [];
        foreach ($courses->values() as $index => $course) {
            $count = (int) $course->enrollments_count;
            $percentage = $total > 0 ? (int) round(($count / $total) * 100) : 0;

            $result[] = [
                'name' => $course->name,
                'count' => $count,
                'percentage' => $percentage,
                'color' => $palette[$index % count($palette)],
            ];
        }

        return $result;
    }

    /**
     * Constrói os conjuntos de dados serializáveis em JSON consumidos por `public/js/dashboard-init.js`.
     *
     * A receita mensal (`monthlyRevenue`) soma os pagamentos efectivamente `Confirmados` por mês.
     *
     * @param  list<array{name: string, count: int, percentage: int, color: string}>  $courseDistribution
     * @param  array{male_count: int, female_count: int, unspecified_count: int, male_percentage: float, female_percentage: float}  $genderStats
     * @return array{
     *     monthsLabels: list<string>,
     *     monthlyEnrollments: list<int>,
     *     monthlyStudents: list<int>,
     *     monthlyRevenue: list<float>,
     *     shiftLabels: list<string>,
     *     shiftSeries: list<int>,
     *     courseLabels: list<string>,
     *     courseCounts: list<int>,
     *     courseColors: list<string>,
     *     occupancyRate: int,
     *     genderDistribution: array{maleCount: int, femaleCount: int, unspecifiedCount: int},
     * }
     */
    private function buildChartData(array $courseDistribution, int $occupancyRate, array $genderStats): array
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

        // Define a janela temporal dos últimos 6 meses e agrupa os registos por mês (AAAA-MM)
        $startOfRange = Carbon::now()->startOfMonth()->subMonths(5);

        $enrollmentsByMonth = Enrollment::where('created_at', '>=', $startOfRange)
            ->get(['created_at'])
            ->groupBy(fn (Enrollment $enrollment): string => $enrollment->created_at->format('Y-m'));

        $registrationsByMonth = Registration::where('created_at', '>=', $startOfRange)
            ->get(['created_at', 'status'])
            ->groupBy(fn (Registration $registration): string => $registration->created_at->format('Y-m'));

        $confirmedPaymentsByMonth = Payment::confirmed()
            ->where('payment_date', '>=', $startOfRange->toDateString())
            ->get(['payment_date', 'amount'])
            ->groupBy(fn (Payment $payment): string => $payment->payment_date->format('Y-m'));

        // Monta as séries alinhadas mês a mês para os gráficos de barras/linhas
        $monthsLabels = [];
        $monthlyEnrollments = [];
        $monthlyStudents = [];
        $monthlyRevenue = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $monthRegistrations = $registrationsByMonth->get($key, collect());
            $monthPayments = $confirmedPaymentsByMonth->get($key, collect());

            $monthsLabels[] = $monthNames[$month->month];
            $monthlyEnrollments[] = $enrollmentsByMonth->get($key, collect())->count();
            $monthlyStudents[] = $monthRegistrations->count();
            $monthlyRevenue[] = (float) $monthPayments->sum('amount');
        }

        // Distribuição de turmas por turno (mantido para retrocompatibilidade).
        $shiftLabels = ['Manhã', 'Tarde', 'Noite'];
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
            'courseLabels' => array_column($courseDistribution, 'name'),
            'courseCounts' => array_column($courseDistribution, 'count'),
            'courseColors' => array_column($courseDistribution, 'color'),
            'occupancyRate' => $occupancyRate,
            'genderDistribution' => [
                'maleCount' => (int) ($genderStats['male_count'] ?? 0),
                'femaleCount' => (int) ($genderStats['female_count'] ?? 0),
                'unspecifiedCount' => (int) ($genderStats['unspecified_count'] ?? 0),
            ],
        ];
    }
}
