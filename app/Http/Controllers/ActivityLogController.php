<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador de Consulta do Histórico de Actividade de Utilizadores (`ActivityLogController`).
 *
 * Exclusivo para Administradores (`role:admin`). Apresenta a trilha de auditoria
 * com filtros por pesquisa, módulo, utilizador e intervalo de datas.
 */
class ActivityLogController extends Controller
{
    /**
     * Lista os registos de actividade do sistema com ordenação determinística mais recente primeiro.
     */
    public function index(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        // Carrega os registos recentes (limite de segurança) para a tabela unificada DataTables.
        $logs = $query->limit(1000)->get();

        // Calcula os contadores resumidos apresentados nos cartões do topo.
        $totalLogsCount = ActivityLog::query()->count();
        $todayLogsCount = ActivityLog::query()->whereDate('created_at', today())->count();
        $authLogsCount = ActivityLog::query()->where('module', ActivityLog::MODULE_AUTH)->count();
        $userModuleLogsCount = ActivityLog::query()->where('module', ActivityLog::MODULE_USERS)->count();

        // Prepara as listas auxiliares para os selectores de filtro da interface.
        $modules = ActivityLog::MODULES;
        $users = User::query()->orderBy('name')->get(['id', 'name', 'role']);

        return view('admin.activity-log.list.index', [
            'logs' => $logs,
            'modules' => $modules,
            'users' => $users,
            'search' => $filters['search'],
            'moduleFilter' => $filters['module'],
            'userFilter' => $filters['user_id'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'totalLogsCount' => $totalLogsCount,
            'todayLogsCount' => $todayLogsCount,
            'authLogsCount' => $authLogsCount,
            'userModuleLogsCount' => $userModuleLogsCount,
        ]);
    }

    /**
     * Gera o relatório imprimível em formato A4 dos logs de actividade respeitando os filtros aplicados.
     */
    public function printReport(Request $request): View
    {
        [$query, $filters] = $this->buildFilteredQuery($request);

        $logs = $query->get();

        $selectedUserName = $filters['user_id'] !== null
            ? (User::where('id', $filters['user_id'])->value('name') ?? 'N/A')
            : 'Todos';

        $totals = [
            'total' => $logs->count(),
            'modules' => $logs->pluck('module')->filter()->unique()->count(),
            'users' => $logs->map(static fn (ActivityLog $log): string => $log->actorName())->unique()->count(),
            'auth' => $logs->where('module', ActivityLog::MODULE_AUTH)->count(),
        ];

        $moduleStats = $logs
            ->groupBy('module')
            ->map(static fn ($group, string $module): array => [
                'module' => $module,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        return view('admin.activity-log.report.print', compact(
            'logs',
            'filters',
            'selectedUserName',
            'totals',
            'moduleStats',
        ));
    }

    /**
     * Exporta o relatório de logs de actividade filtrados em formato CSV (UTF-8 com BOM).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        [$query] = $this->buildFilteredQuery($request);

        $logs = $query->get();
        $filename = 'relatorio-logs-actividade-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($logs): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 para abertura correcta com acentuação no Excel.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Data / Hora',
                'Utilizador',
                'Perfil',
                'Módulo',
                'Acção',
                'Descrição',
                'Alvo',
                'Origem (IP)',
            ], ';');

            $sanitizeCsv = static function (?string $value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->created_at ? $log->created_at->format('d/m/Y H:i:s') : '-',
                    $sanitizeCsv($log->actorName()),
                    $sanitizeCsv($log->actorRoleLabel()),
                    $sanitizeCsv($log->module),
                    $sanitizeCsv($log->actionLabel()),
                    $sanitizeCsv($log->description),
                    $sanitizeCsv($log->subject_label ?: '-'),
                    $sanitizeCsv($log->ip_address ?: '-'),
                ], ';');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Constrói a query filtrada de registos de actividade partilhada entre listagem, relatório A4 e exportação CSV.
     *
     * @return array{0: Builder<ActivityLog>, 1: array{search: string, module: string, user_id: int|null, date_from: string, date_to: string}}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $search = trim($request->string('search')->toString());
        $moduleFilter = trim($request->string('module')->toString());
        $userFilter = $request->integer('user_id') ?: null;
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        // Inicia a consulta carregando apenas os campos necessários do utilizador autor.
        $query = ActivityLog::query()
            ->with('user:id,name,email,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        // Aplica pesquisa textual livre sobre descrição, autor, alvo, IP ou código de acção.
        if ($search !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $like = '%'.$escaped.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('description', 'like', $like)
                    ->orWhere('user_name', 'like', $like)
                    ->orWhere('subject_label', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhere('action', 'like', $like);
            });
        }

        // Filtra por módulo apenas se pertencer à lista oficial de módulos auditados.
        if ($moduleFilter !== '' && in_array($moduleFilter, ActivityLog::MODULES, true)) {
            $query->where('module', $moduleFilter);
        } else {
            $moduleFilter = '';
        }

        // Filtra pelo utilizador autor seleccionado.
        if ($userFilter !== null) {
            $query->where('user_id', $userFilter);
        }

        // Aplica o intervalo de datas validando o formato YYYY-MM-DD.
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
            $query->whereDate('created_at', '>=', $dateFrom);
        } else {
            $dateFrom = '';
        }

        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
            $query->whereDate('created_at', '<=', $dateTo);
        } else {
            $dateTo = '';
        }

        return [$query, [
            'search' => $search,
            'module' => $moduleFilter,
            'user_id' => $userFilter,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ]];
    }
}
