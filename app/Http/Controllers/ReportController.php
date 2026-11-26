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
 * Responsável pelo Relatório de Matrículas e Adesão aos Cursos em três formatos:
 * 1. Painel interactivo no sistema com filtros e gráfico Chart.js (`courseAdoption`);
 * 2. Versão oficial formatada em folha A4 para impressão / Guardar em PDF (`printCourseAdoption`);
 * 3. Exportação tabular em CSV compatível com Excel (`exportCourseAdoption`).
 */
class ReportController extends Controller
{
    /**
     * Exibe o painel interactivo do Relatório de Matrículas e Adesão aos Cursos.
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
        // 1. Extracção dos filtros da requisição (ano lectivo, curso, turno, género e período).
        $academicYear = trim($request->string('academic_year')->toString());
        $courseId = $request->integer('course_id') ?: null;
        $shift = trim($request->string('shift')->toString());
        $gender = trim($request->string('gender')->toString());
        $startDate = trim($request->string('start_date')->toString());
        $endDate = trim($request->string('end_date')->toString());

        // 2. Consulta dos cursos abrangidos pelo filtro.
        $coursesQuery = Course::withCount('rooms')->orderBy('name');
        if ($courseId !== null) {
            $coursesQuery->where('id', $courseId);
        }
        $selectedCourses = $coursesQuery->get();

        // 3. Consulta das inscrições filtradas (apenas colunas necessárias para performance).
        $enrollmentsQuery = Enrollment::query();
        if ($courseId !== null) {
            $enrollmentsQuery->where('course_id', $courseId);
        }
        if ($shift !== '' && in_array($shift, ['Manhã', 'Tarde', 'Pós-Laboral'], true)) {
            $enrollmentsQuery->where('shift', $shift);
        }
        if ($gender !== '' && in_array($gender, Enrollment::GENDERS, true)) {
            $enrollmentsQuery->where('gender', $gender);
        }
        if ($startDate !== '') {
            $enrollmentsQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate !== '') {
            $enrollmentsQuery->whereDate('created_at', '<=', $endDate);
        }
        $enrollments = $enrollmentsQuery->get(['id', 'course_id', 'shift', 'gender', 'status', 'created_at']);

        // 4. Consulta das matrículas filtradas (com curso, turno e género pré-carregados).
        $registrationsQuery = Registration::with(['enrollment:id,course_id,shift,gender', 'room:id,course_id,shift']);
        if ($academicYear !== '') {
            $registrationsQuery->where('academic_year', $academicYear);
        }
        if ($courseId !== null) {
            $registrationsQuery->whereHas('enrollment', fn ($query) => $query->where('course_id', $courseId));
        }
        if ($shift !== '' && in_array($shift, ['Manhã', 'Tarde', 'Pós-Laboral'], true)) {
            $registrationsQuery->whereHas('room', fn ($query) => $query->where('shift', $shift));
        }
        if ($gender !== '' && in_array($gender, Enrollment::GENDERS, true)) {
            $registrationsQuery->whereHas('enrollment', fn ($query) => $query->where('gender', $gender));
        }
        if ($startDate !== '') {
            $registrationsQuery->whereDate('registration_date', '>=', $startDate);
        }
        if ($endDate !== '') {
            $registrationsQuery->whereDate('registration_date', '<=', $endDate);
        }
        $registrations = $registrationsQuery->get();

        // 5. Consulta dos pagamentos filtrados para apurar a receita real (propinas + taxas adicionais confirmadas).
        $paymentsQuery = Payment::with(['enrollment:id,course_id,shift,gender', 'registration:id,academic_year']);
        if ($courseId !== null) {
            $paymentsQuery->whereHas('enrollment', fn ($query) => $query->where('course_id', $courseId));
        }
        if ($shift !== '' && in_array($shift, ['Manhã', 'Tarde', 'Pós-Laboral'], true)) {
            $paymentsQuery->whereHas('enrollment', fn ($query) => $query->where('shift', $shift));
        }
        if ($gender !== '' && in_array($gender, Enrollment::GENDERS, true)) {
            $paymentsQuery->whereHas('enrollment', fn ($query) => $query->where('gender', $gender));
        }
        if ($academicYear !== '') {
            $paymentsQuery->where(function ($query) use ($academicYear): void {
                $query->whereHas('registration', fn ($regQuery) => $regQuery->where('academic_year', $academicYear))
                    ->orWhere(function ($fallback) use ($academicYear): void {
                        $fallback->whereNull('registration_id')
                            ->whereYear('payment_date', (int) substr($academicYear, 0, 4));
                    });
            });
        }
        if ($startDate !== '') {
            $paymentsQuery->whereDate('payment_date', '>=', $startDate);
        }
        if ($endDate !== '') {
            $paymentsQuery->whereDate('payment_date', '<=', $endDate);
        }
        $payments = $paymentsQuery->get();

        // 6. Agrupamento em memória por `course_id` para evitar consultas repetitivas por curso.
        $enrollmentsByCourse = $enrollments->groupBy('course_id');
        $registrationsByCourse = $registrations->groupBy(
            fn (Registration $registration): int => (int) ($registration->enrollment?->course_id ?? $registration->room?->course_id ?? 0)
        );
        $paymentsByCourse = $payments->groupBy(
            fn (Payment $payment): int => (int) ($payment->enrollment?->course_id ?? 0)
        );

        $totalConfirmedAllCourses = $registrations->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count();

        // 7. Cálculo dos indicadores individuais de adesão por curso (ordenados pelos mais procurados).
        $courseMetrics = $selectedCourses->map(function (Course $course) use (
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
            $unspecifiedCount = max(0, $enrollmentsCount - $maleCount - $femaleCount);

            $knownGenderTotal = $maleCount + $femaleCount;
            $malePct = $knownGenderTotal > 0 ? round(($maleCount / $knownGenderTotal) * 100, 1) : 0.0;
            $femalePct = $knownGenderTotal > 0 ? round(100.0 - $malePct, 1) : 0.0;

            $totalRegs = $courseRegistrations->count();
            $confirmedRegs = $courseRegistrations->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count();
            $pendingRegs = $courseRegistrations->where('status', Registration::STATUS_PENDING)->count();
            $otherRegs = max(0, $totalRegs - $confirmedRegs - $pendingRegs);

            $conversionRate = $enrollmentsCount > 0
                ? round(($confirmedRegs / $enrollmentsCount) * 100, 1)
                : 0.0;

            $adoptionShare = $totalConfirmedAllCourses > 0
                ? round(($confirmedRegs / $totalConfirmedAllCourses) * 100, 1)
                : 0.0;

            $confirmedRevenue = (float) $coursePayments
                ->where('status', Payment::STATUS_CONFIRMED)
                ->sum('amount');

            $pendingRevenue = (float) $coursePayments
                ->where('status', Payment::STATUS_PENDING)
                ->sum('amount');

            return [
                'course_id' => $course->id,
                'course_name' => $course->name,
                'course_value' => (float) $course->value,
                'course_status' => (bool) $course->status,
                'rooms_count' => (int) $course->rooms_count,
                'enrollments_count' => $enrollmentsCount,
                'male_count' => $maleCount,
                'female_count' => $femaleCount,
                'unspecified_count' => $unspecifiedCount,
                'male_percentage' => $malePct,
                'female_percentage' => $femalePct,
                'total_registrations' => $totalRegs,
                'confirmed_registrations' => $confirmedRegs,
                'pending_registrations' => $pendingRegs,
                'other_registrations' => $otherRegs,
                'conversion_rate' => $conversionRate,
                'adoption_share' => $adoptionShare,
                'confirmed_revenue' => $confirmedRevenue,
                'pending_revenue' => $pendingRevenue,
            ];
        })->sortByDesc('confirmed_registrations')->values();

        // 8. Consolidação dos totais globais e taxas de género (Homens vs. Mulheres).
        $totalEnrollments = (int) $courseMetrics->sum('enrollments_count');
        $totalMale = (int) $courseMetrics->sum('male_count');
        $totalFemale = (int) $courseMetrics->sum('female_count');
        $totalUnspecified = max(0, $totalEnrollments - $totalMale - $totalFemale);
        $knownGenderGlobal = $totalMale + $totalFemale;
        $globalMalePct = $knownGenderGlobal > 0 ? round(($totalMale / $knownGenderGlobal) * 100, 1) : 0.0;
        $globalFemalePct = $knownGenderGlobal > 0 ? round(100.0 - $globalMalePct, 1) : 0.0;

        $totalRegistrations = (int) $courseMetrics->sum('total_registrations');
        $totalConfirmed = (int) $courseMetrics->sum('confirmed_registrations');
        $totalPending = (int) $courseMetrics->sum('pending_registrations');
        $totalOther = (int) $courseMetrics->sum('other_registrations');
        $totalConfirmedRevenue = (float) $courseMetrics->sum('confirmed_revenue');
        $totalPendingRevenue = (float) $courseMetrics->sum('pending_revenue');

        $totals = [
            'rooms_count' => (int) $courseMetrics->sum('rooms_count'),
            'enrollments_count' => $totalEnrollments,
            'male_count' => $totalMale,
            'female_count' => $totalFemale,
            'unspecified_count' => $totalUnspecified,
            'male_percentage' => $globalMalePct,
            'female_percentage' => $globalFemalePct,
            'total_registrations' => $totalRegistrations,
            'confirmed_registrations' => $totalConfirmed,
            'pending_registrations' => $totalPending,
            'other_registrations' => $totalOther,
            'conversion_rate' => $totalEnrollments > 0 ? round(($totalConfirmed / $totalEnrollments) * 100, 1) : 0.0,
            'confirmed_revenue' => $totalConfirmedRevenue,
            'pending_revenue' => $totalPendingRevenue,
        ];

        $genderStats = [
            'male_count' => $totalMale,
            'female_count' => $totalFemale,
            'unspecified_count' => $totalUnspecified,
            'known_total' => $knownGenderGlobal,
            'male_percentage' => $globalMalePct,
            'female_percentage' => $globalFemalePct,
        ];

        // 9. Distribuição de adesão por turno (Manhã, Tarde, Pós-Laboral).
        $shifts = ['Manhã', 'Tarde', 'Pós-Laboral'];
        $shiftStats = collect($shifts)->map(function (string $shiftName) use ($enrollments, $registrations): array {
            $shiftEnrollments = $enrollments->where('shift', $shiftName)->count();
            $shiftRegs = $registrations->filter(
                fn (Registration $registration): bool => ($registration->room?->shift ?? $registration->enrollment?->shift) === $shiftName
            );

            return [
                'shift' => $shiftName,
                'enrollments' => $shiftEnrollments,
                'confirmed' => $shiftRegs->filter(fn (Registration $registration): bool => $registration->isConfirmed())->count(),
                'pending' => $shiftRegs->where('status', Registration::STATUS_PENDING)->count(),
            ];
        })->values();

        // 10. Série mensal dos últimos 6 meses (inscrições vs. matrículas confirmadas/pendentes).
        $monthNames = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];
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

        // 11. Estrutura JSON enviada ao Chart.js na vista do relatório.
        $chartData = [
            'courseLabels' => $courseMetrics->pluck('course_name')->all(),
            'courseEnrollments' => $courseMetrics->pluck('enrollments_count')->all(),
            'courseConfirmed' => $courseMetrics->pluck('confirmed_registrations')->all(),
            'coursePending' => $courseMetrics->pluck('pending_registrations')->all(),
            'courseShares' => $courseMetrics->pluck('adoption_share')->all(),
        ];

        $allCourses = Course::orderBy('name')->get(['id', 'name']);
        $academicYears = Registration::select('academic_year')
            ->distinct()
            ->orderByDesc('academic_year')
            ->pluck('academic_year');

        $genders = Enrollment::GENDERS;

        $filters = [
            'academic_year' => $academicYear,
            'course_id' => $courseId,
            'shift' => $shift,
            'gender' => $gender,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ];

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
}
