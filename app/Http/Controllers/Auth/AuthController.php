<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controlador de Autenticação (`AuthController`).
 *
 * Gere início de sessão e encerramento seguro de sessão
 * (auto-registo público desactivado).
 */
class AuthController extends Controller
{
    /**
     * Injecta o serviço de registo de actividades de auditoria.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Exibe o ecrã de início de sessão.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Autentica o utilizador a partir das credenciais validadas.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        // Normaliza o endereço de email e prepara as credenciais de autenticação
        $credentials = [
            'email' => mb_strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
        ];

        // Tenta autenticar o utilizador; em caso de falha devolve erro mantendo o email preenchido
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email ou palavra-passe incorrectos.'])
                ->onlyInput('email');
        }

        // Regenera o identificador da sessão para prevenir fixação de sessão
        $request->session()->regenerate();

        // Regista o início de sessão bem-sucedido no histórico de auditoria
        $user = $request->user();
        if ($user !== null) {
            $this->activityLogger->log(
                action: 'auth.login',
                module: ActivityLog::MODULE_AUTH,
                description: 'Iniciou sessão no sistema.',
                subject: $user,
                subjectLabel: $user->email,
                actor: $user,
                request: $request,
            );
        }

        return redirect()->intended(route('dashboard.index'));
    }

    /**
     * Encerra a sessão activa de forma segura e invalida o token CSRF.
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Regista o encerramento da sessão antes de limpar os dados do utilizador autenticado
        if ($user !== null) {
            $this->activityLogger->log(
                action: 'auth.logout',
                module: ActivityLog::MODULE_AUTH,
                description: 'Terminou sessão no sistema.',
                subject: $user,
                subjectLabel: $user->email,
                actor: $user,
                request: $request,
            );
        }

        // Termina a autenticação, invalida a sessão actual e renova o token CSRF
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Sessão terminada com segurança.');
    }
}
