<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        // Lê e sanitiza os parâmetros de filtro vindos da query string
        $search = trim($request->string('search')->toString());
        $moduleFilter = trim($request->string('module')->toString());
        $userFilter = $request->integer('user_id') ?: null;
        $dateFrom = trim($request->string('date_from')->toString());
        $dateTo = trim($request->string('date_to')->toString());

        // Inicia a consulta carregando apenas os campos necessários do utilizador autor
        $query = ActivityLog::query()
            ->with('user:id,name,email,role');

        // Aplica pesquisa textual livre sobre descrição, autor, alvo, IP ou código de acção
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($subQuery) use ($like): void {
                $subQuery->where('description', 'like', $like)
                    ->orWhere('user_name', 'like', $like)
                    ->orWhere('subject_label', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhere('action', 'like', $like);
            });
        }

        // Filtra por módulo apenas se pertencer à lista oficial de módulos auditados
        if ($moduleFilter !== '' && in_array($moduleFilter, ActivityLog::MODULES, true)) {
            $query->where('module', $moduleFilter);
        } else {
            $moduleFilter = '';
        }

        // Filtra pelo utilizador autor seleccionado
        if ($userFilter !== null) {
            $query->where('user_id', $userFilter);
        }

        // Aplica o intervalo de datas validando o formato YYYY-MM-DD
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

        // Pagina os registos ordenando do mais recente para o mais antigo preservando filtros
        $logs = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Calcula os contadores resumidos apresentados nos cartões do topo
        $totalLogsCount = ActivityLog::query()->count();
        $todayLogsCount = ActivityLog::query()->whereDate('created_at', today())->count();
        $authLogsCount = ActivityLog::query()->where('module', ActivityLog::MODULE_AUTH)->count();
        $userModuleLogsCount = ActivityLog::query()->where('module', ActivityLog::MODULE_USERS)->count();

        // Prepara as listas auxiliares para os selectores de filtro da interface
        $modules = ActivityLog::MODULES;
        $users = User::query()->orderBy('name')->get(['id', 'name', 'role']);

        return view('admin.activity-log.list.index', compact(
            'logs',
            'modules',
            'users',
            'search',
            'moduleFilter',
            'userFilter',
            'dateFrom',
            'dateTo',
            'totalLogsCount',
            'todayLogsCount',
            'authLogsCount',
            'userModuleLogsCount',
        ));
    }
}
