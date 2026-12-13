<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Registration;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Relatórios Analíticos (`ReportController`).
 *
 * Responsável pelo Relatório em três formatos:
 * 1. Painel interactivo no sistema com filtros e gráfico Chart.js (`courseAdoption`);
 * 2. Versão oficial formatada em folha A4 para impressão / Guardar em PDF (`printCourseAdoption`);
 * 3. Exportação tabular em CSV compatível com Excel (`exportCourseAdoption`).
 */
class ReportController extends Controller
{
    /**
     * Exibe o painel interactivo do Relatório.
     */
    public function courseAdoption(Request $request): View
    {
        $data = $this->buildCourseAdoptionData($request);

        return view('admin.report.course-adoption.index', $data);
    }

    /**
     * Renderiza a versão A4 imprimível (HTML + `@media print`) respeitando exactamente os mesmos filtros.
     */
    public function printCourseAdoption(Request $request): View
    {
        $data = $this->buildCourseAdoptionData($request);

        return view('admin.report.course-adoption.print', $data);
    }

    /**
     * Faz download directo em CSV (UTF-8 com BOM e separador `;`) do relatório filtrado.
     */
    public function exportCourseAdoption(Request $request): StreamedResponse
    {
        // Reutiliza exactamente os mesmos dados filtrados do painel e da versão de impressão
        $data = $this->buildCourseAdoptionData($request);
        $courseMetrics = $data['courseMetrics'];
        $totals = $data['totals'];

        $filename = 'relatorio-adesao-cursos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($courseMetrics, $totals): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }

            // BOM UTF-8 garante leitura correcta de acentuação em português no Excel.
            fwrite($output, "\xEF\xBB\xBF");

            // Cabeçalho das colunas do relatório CSV
            fputcsv($output, [
                'Curso',
                'Valor (Kz)',
                'Turmas',
                'Inscrições',
                'Homens',
                'Homens (%)',
                'Mulheres',
                'Mulheres (%)',
                'Total Matrículas',
                'Matrículas Confirmadas',
                'Pendentes de Pagamento',
                'Canceladas / Trancadas',
                'Taxa de Conversão (%)',
                'Quota de Adesão (%)',
                'Receita Confirmada (Kz)',
            ], ';');

            // Escreve uma linha por cada curso incluído nos filtros
            foreach ($courseMetrics as $row) {
                fputcsv($output, [
                    $row['course_name'],
                    number_format($row['course_value'], 2, ',', '.'),
                    $row['rooms_count'],
                    $row['enrollments_count'],
                    $row['male_count'],
                    number_format($row['male_percentage'], 1, ',', '.').'%',
                    $row['female_count'],
                    number_format($row['female_percentage'], 1, ',', '.').'%',
                    $row['total_registrations'],
                    $row['confirmed_registrations'],
                    $row['pending_registrations'],
                    $row['other_registrations'],
                    number_format($row['conversion_rate'], 1, ',', '.').'%',
                    number_format($row['adoption_share'], 1, ',', '.').'%',
                    number_format($row['confirmed_revenue'], 2, ',', '.'),
                ], ';');
            }

            // Linha final de totalização consolidada.
            fputcsv($output, [
                'TOTAL GERAL',
                '-',
                $totals['rooms_count'],
                $totals['enrollments_count'],
                $totals['male_count'],
                number_format($totals['male_percentage'], 1, ',', '.').'%',
                $totals['female_count'],
                number_format($totals['female_percentage'], 1, ',', '.').'%',
                $totals['total_registrations'],
                $totals['confirmed_registrations'],
                $totals['pending_registrations'],
                $totals['other_registrations'],
                number_format($totals['conversion_rate'], 1, ',', '.').'%',
                '100,0%',
                number_format($totals['confirmed_revenue'], 2, ',', '.'),
            ], ';');

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Agrega todos os indicadores do relatório de adesão aos cursos numa única estrutura
     * reutilizada pelo painel web, pela impressão A4 e pela exportação CSV.
     *
     * Métricas calculadas por curso:
     * - Inscrições registadas vs. Matrículas confirmadas vs. Pendentes de pagamento;
     * - Taxa de conversão = (Matrículas Confirmadas / Inscrições) * 100;
     * - Quota de adesão   = (Matrículas Confirmadas do Curso / Total Global de Confirmadas) * 100;
     * - Receita confirmada e pendente a partir dos lançamentos reais na tabela `payments`.
     *
     * @return array<string, mixed>
     */
    private function buildCourseAdoptionData(Request $request): array
    {
        // Extrai filtros da requisição e selecciona os cursos abrangidos
        $filters = $this->extractFilters($request);

        $coursesQuery = Course::withCount('rooms')->orderBy('name');
        if ($filters['course_id'] !== null) {
            $coursesQuery->where('id', $filters['course_id']);
        }
        $selectedCourses = $coursesQuery->get();

        // Carrega inscrições, matrículas e pagamentos já filtrados
        $enrollments = $this->fetchFilteredEnrollments($filters);
        $registrations = $this->fetchFilteredRegistrations($filters);
        $payments = $this->fetchFilteredPayments($filters);

        // Consolida métricas por curso, totais globais, distribuição por turno e tendência mensal
        $courseMetrics = $this->buildCourseMetrics($selectedCourses, $enrollments, $registrations, $payments);
        [$totals, $genderStats] = $this->buildGlobalTotalsAndGenderStats($courseMetrics);

        $shifts = ['Manhã', 'Tarde', 'Noite'];
        $shiftStats = $this->buildShiftStats($shifts, $enrollments, $registrations);
        $monthlyTrend = $this->buildMonthlyTrend($enrollments, $registrations);

        // Estrutura JSON consumida pelo Chart.js na vista interactiva do relatório.
        $chartData = [
            'courseLabels' => $courseMetrics->pluck('course_name')->all(),
            'courseEnrollments' => $courseMetrics->pluck('enrollments_count')->all(),
            'courseConfirmed' => $courseMetrics->pluck('confirmed_registrations')->all(),
            'coursePending' => $courseMetrics->pluck('pending_registrations')->all(),
            'courseShares' => $courseMetrics->pluck('adoption_share')->all(),
        ];

        // Carrega opções disponíveis para os selectores do formulário de filtros
        $allCourses = Course::orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');
        $genders = Enrollment::GENDERS;

        return compact(
            'courseMetrics',
            'totals',
            'genderStats',
            'shiftStats',
            'monthlyTrend',
            'chartData',
            'allCourses',
            'academicYears',
            'shifts',
            'genders',
            'filters',
        );
    }

    /**
     * Extrai e normaliza os filtros enviados pela query string.
     *
     * @return array{academic_year: string, course_id: int|null, shift: string, gender: string, start_date: string, end_date: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'academic_year' => trim($request->string('academic_year')->toString()),
            'course_id' => $request->integer('course_id') ?: null,
            'shift' => trim($request->string('shift')->toString()),
            'gender' => trim($request->string('gender')->toString()),
            'start_date' => trim($request->string('start_date')->toString()),
            'end_date' => trim($request->string('end_date')->toString()),
        ];
    }

    /**
     * Consulta as inscrições filtradas carregando apenas as colunas usadas no cálculo.
     *
     * @param  array{academic_year: string, course_id: int|null, shift: string, gender: string, start_date: string, end_date: string}  $filters
     * @return Collection<int, Enrollment>
     */
    private function fetchFilteredEnrollments(array $filters): Collection
    {
        $query = Enrollment::query();

        if ($filters['course_id'] !== null) {
            $query->where('course_id', $filters['course_id']);
        }
        if ($filters['shift'] !== '' && in_array($filters['shift'], ['Manhã', 'Tarde', 'Noite'], true)) {
            $query->where('shift', $filters['shift']);
        }
        if ($filters['gender'] !== '' && in_array($filters['gender'], Enrollment::GENDERS, true)) {
            $query->where('gender', $filters['gender']);
        }
        if ($filters['start_date'] !== '') {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }
        if ($filters['end_date'] !== '') {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }

        return $query->get(['id', 'course_id', 'shift', 'gender', 'status', 'created_at']);
    }

    /**
     * Consulta as matrículas filtradas com inscrição e turma pré-carregadas.
     *
     * @param  array{academic_year: string, course_id: int|null, shift: string, gender: string, start_date: string, end_date: string}  $filters
     * @return Collection<int, Registration>
     */
    private function fetchFilteredRegistrations(array $filters): Collection
    {
        $query = Registration::with(['enrollment:id,course_id,shift,gender', 'room:id,course_id,shift']);

        if ($filters['academic_year'] !== '') {
            $query->where('academic_year', $filters['academic_year']);
        }
        if ($filters['course_id'] !== null) {
            $query->whereHas('enrollment', fn ($q) => $q->where('course_id', $filters['course_id']));
        }
        if ($filters['shift'] !== '' && in_array($filters['shift'], ['Manhã', 'Tarde', 'Noite'], true)) {
            $query->whereHas('room', fn ($q) => $q->where('shift', $filters['shift']));
        }
        if ($filters['gender'] !== '' && in_array($filters['gender'], Enrollment::GENDERS, true)) {
            $query->whereHas('enrollment', fn ($q) => $q->where('gender', $filters['gender']));
        }
        if ($filters['start_date'] !== '') {
            $query->whereDate('registration_date', '>=', $filters['start_date']);
        }
        if ($filters['end_date'] !== '') {
            $query->whereDate('registration_date', '<=', $filters['end_date']);
        }

        return $query->get();
    }

    /**
     * Consulta os pagamentos filtrados para apurar a receita confirmada e pendente por curso.
     *
     * @param  array{academic_year: string, course_id: int|null, shift: string, gender: string, start_date: string, end_date: string}  $filters
     * @return Collection<int, Payment>
     */
    private function fetchFilteredPayments(array $filters): Collection
    {
        $query = Payment::with(['enrollment:id,course_id,shift,gender', 'registration:id,academic_year']);

        if ($filters['course_id'] !== null) {
            $query->whereHas('enrollment', fn ($q) => $q->where('course_id', $filters['course_id']));
        }
        if ($filters['shift'] !== '' && in_array($filters['shift'], ['Manhã', 'Tarde', 'Noite'], true)) {
            $query->whereHas('enrollment', fn ($q) => $q->where('shift', $filters['shift']));
        }
        if ($filters['gender'] !== '' && in_array($filters['gender'], Enrollment::GENDERS, true)) {
            $query->whereHas('enrollment', fn ($q) => $q->where('gender', $filters['gender']));
        }
        if ($filters['academic_year'] !== '') {
            $academicYear = $filters['academic_year'];
            $query->where(function ($subQuery) use ($academicYear): void {
                $subQuery->whereHas('registration', fn ($regQuery) => $regQuery->where('academic_year', $academicYear))
                    ->orWhere(function ($fallback) use ($academicYear): void {
                        // Pagamentos sem matrícula vinculada usam o ano da data do pagamento como referência.
                        $fallback->whereNull('registration_id')
                            ->whereYear('payment_date', (int) substr($academicYear, 0, 4));
                    });
            });
        }
        if ($filters['start_date'] !== '') {
            $query->whereDate('payment_date', '>=', $filters['start_date']);
        }
        if ($filters['end_date'] !== '') {
            $query->whereDate('payment_date', '<=', $filters['end_date']);
        }

        return $query->get();
    }

    /**
     * Calcula os indicadores individuais de adesão, género, conversão e receita para cada curso.
     *
     * @param  Collection<int, Course>  $selectedCourses
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  Collection<int, Registration>  $registrations
     * @param  Collection<int, Payment>  $payments
     * @return Collection<int, array<string, mixed>>
     */
    private function buildCourseMetrics(
        Collection $selectedCourses,
        Collection $enrollments,
        Collection $registrations,
        Collection $payments,
    ): Collection {
        // Indexa inscrições, matrículas e pagamentos por `course_id` para agregação em O(n)
        $enrollmentsByCourse = $enrollments->groupBy('course_id');
        $registrationsByCourse = $registrations->groupBy(
            fn (Registration $registration): int => (int) ($registration->enrollment?->course_id ?? $registration->room?->course_id ?? 0)
        );
        $paymentsByCourse = $payments->groupBy(
            fn (Payment $payment): int => (int) ($payment->enrollment?->course_id ?? 0)
        );

        // Total global de matrículas confirmadas usado no cálculo da quota de adesão (%)
        $totalConfirmedAllCourses = $registrations
            ->filter(fn (Registration $registration): bool => $registration->isConfirmed())
            ->count();

        // Calcula os indicadores individuais de cada curso e ordena por maior número de confirmados
        return $selectedCourses->map(function (Course $course) use (
            $enrollmentsByCourse,
            $registrationsByCourse,
            $paymentsByCourse,
            $totalConfirmedAllCourses
        ): array {
            /** @var Collection<int, Enrollment> $courseEnrollments */
            $courseEnrollments = $enrollmentsByCourse->get($course->id, collect());
            /** @var Collection<int, Registration> $courseRegistrations */
            $courseRegistrations = $registrationsByCourse->get($course->id, collect());
            /** @var Collection<int, Payment> $coursePayments */
            $coursePayments = $paymentsByCourse->get($course->id, collect());

            $enrollmentsCount = $courseEnrollments->count();
            $maleCount = $courseEnrollments->where('gender', 'Masculino')->count();
            $femaleCount = $courseEnrollments->where('gender', 'Feminino')->count();
            $knownGenderTotal = $maleCount + $femaleCount;
            $malePct = $knownGenderTotal > 0 ? round(($maleCount / $knownGenderTotal) * 100, 1) : 0.0;

            $totalRegs = $courseRegistrations->count();
            $confirmedRegs = $courseRegistrations->filter(fn (Registration $r): bool => $r->isConfirmed())->count();
            $pendingRegs = $courseRegistrations->where('status', Registration::STATUS_PENDING)->count();

            return [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'course_value' => (float) $course->value,
                'course_status' => (bool) $course->status,
                'rooms_count' => (int) $course->rooms_count,
                'enrollments_count' => $enrollmentsCount,
                'male_count' => $maleCount,
                'female_count' => $femaleCount,
                'unspecified_count' => max(0, $enrollmentsCount - $maleCount - $femaleCount),
                'male_percentage' => $malePct,
                'female_percentage' => $knownGenderTotal > 0 ? round(100.0 - $malePct, 1) : 0.0,
                'total_registrations' => $totalRegs,
                'confirmed_registrations' => $confirmedRegs,
                'pending_registrations' => $pendingRegs,
                'other_registrations' => max(0, $totalRegs - $confirmedRegs - $pendingRegs),
                'conversion_rate' => $enrollmentsCount > 0 ? round(($confirmedRegs / $enrollmentsCount) * 100, 1) : 0.0,
                'adoption_share' => $totalConfirmedAllCourses > 0 ? round(($confirmedRegs / $totalConfirmedAllCourses) * 100, 1) : 0.0,
                'confirmed_revenue' => (float) $coursePayments->where('status', Payment::STATUS_CONFIRMED)->sum('amount'),
                'pending_revenue' => (float) $coursePayments->where('status', Payment::STATUS_PENDING)->sum('amount'),
            ];
        })->sortByDesc('confirmed_registrations')->values();
    }

    /**
     * Consolida os totais globais do relatório e as percentagens de género.
     *
     * @param  Collection<int, array<string, mixed>>  $courseMetrics
     * @return array{0: array<string, int|float>, 1: array<string, int|float>}
     */
    private function buildGlobalTotalsAndGenderStats(Collection $courseMetrics): array
    {
        $totalEnrollments = (int) $courseMetrics->sum('enrollments_count');
        $totalMale = (int) $courseMetrics->sum('male_count');
        $totalFemale = (int) $courseMetrics->sum('female_count');
        $totalUnspecified = max(0, $totalEnrollments - $totalMale - $totalFemale);
        $knownGenderGlobal = $totalMale + $totalFemale;
        $globalMalePct = $knownGenderGlobal > 0 ? round(($totalMale / $knownGenderGlobal) * 100, 1) : 0.0;
        $globalFemalePct = $knownGenderGlobal > 0 ? round(100.0 - $globalMalePct, 1) : 0.0;
        $totalConfirmed = (int) $courseMetrics->sum('confirmed_registrations');

        $totals = [
            'rooms_count' => (int) $courseMetrics->sum('rooms_count'),
            'enrollments_count' => $totalEnrollments,
            'male_count' => $totalMale,
            'female_count' => $totalFemale,
            'unspecified_count' => $totalUnspecified,
            'male_percentage' => $globalMalePct,
            'female_percentage' => $globalFemalePct,
            'total_registrations' => (int) $courseMetrics->sum('total_registrations'),
            'confirmed_registrations' => $totalConfirmed,
            'pending_registrations' => (int) $courseMetrics->sum('pending_registrations'),
            'other_registrations' => (int) $courseMetrics->sum('other_registrations'),
            'conversion_rate' => $totalEnrollments > 0 ? round(($totalConfirmed / $totalEnrollments) * 100, 1) : 0.0,
            'confirmed_revenue' => (float) $courseMetrics->sum('confirmed_revenue'),
            'pending_revenue' => (float) $courseMetrics->sum('pending_revenue'),
        ];

        $genderStats = [
            'male_count' => $totalMale,
            'female_count' => $totalFemale,
            'unspecified_count' => $totalUnspecified,
            'known_total' => $knownGenderGlobal,
            'male_percentage' => $globalMalePct,
            'female_percentage' => $globalFemalePct,
        ];

        return [$totals, $genderStats];
    }

    /**
     * Agrega a distribuição de inscrições e matrículas por turno (Manhã, Tarde, Noite).
     *
     * @param  list<string>  $shifts
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  Collection<int, Registration>  $registrations
     * @return Collection<int, array{shift: string, enrollments: int, confirmed: int, pending: int}>
     */
    private function buildShiftStats(array $shifts, Collection $enrollments, Collection $registrations): Collection
    {
        return collect($shifts)->map(function (string $shiftName) use ($enrollments, $registrations): array {
            $shiftRegs = $registrations->filter(
                fn (Registration $registration): bool => ($registration->room?->shift ?? $registration->enrollment?->shift) === $shiftName
            );

            return [
                'shift' => $shiftName,
                'enrollments' => $enrollments->where('shift', $shiftName)->count(),
                'confirmed' => $shiftRegs->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count(),
                'pending' => $shiftRegs->where('status', Registration::STATUS_PENDING)->count(),
            ];
        })->values();
    }

    /**
     * Constrói a série mensal dos últimos 6 meses (inscrições vs. matrículas confirmadas/pendentes).
     *
     * @param  Collection<int, Enrollment>  $enrollments
     * @param  Collection<int, Registration>  $registrations
     * @return list<array{label: string, enrollments: int, confirmed: int, pending: int}>
     */
    private function buildMonthlyTrend(Collection $enrollments, Collection $registrations): array
    {
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        // Agrupa os lançamentos dos últimos 6 meses cronologicamente
        $monthlyTrend = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->startOfMonth()->subMonths($i);
            $monthKey = $month->format('Y-m');

            $monthEnrollments = $enrollments->filter(
                fn (Enrollment $enrollment): bool => $enrollment->created_at?->format('Y-m') === $monthKey
            )->count();

            $monthRegistrations = $registrations->filter(
                fn (Registration $registration): bool => $registration->registration_date?->format('Y-m') === $monthKey
            );

            $monthlyTrend[] = [
                'label' => $monthNames[$month->month].'/'.$month->format('y'),
                'enrollments' => $monthEnrollments,
                'confirmed' => $monthRegistrations->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count(),
                'pending' => $monthRegistrations->where('status', Registration::STATUS_PENDING)->count(),
            ];
        }

        return $monthlyTrend;
    }
}
