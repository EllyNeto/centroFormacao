<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\StoreAccessRequestRequest;
use App\Models\AccessRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controlador de Autenticação e Solicitação de Acesso (`AuthController`).
 *
 * Gere início de sessão, encerramento seguro de sessão e recepção de pedidos de acesso
 * encaminhados ao administrador (auto-registo público desactivado).
 */
class AuthController extends Controller
{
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
        $credentials = [
            'email' => mb_strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email ou palavra-passe incorrectos.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }

    /**
     * Exibe o ecrã onde um utilizador sem conta pode solicitar acesso ao administrador.
     */
    public function showAccessRequestForm(): View
    {
        return view('auth.request-access');
    }

    /**
     * Regista o pedido de acesso enviado com o email do interessado para revisão do administrador.
     */
    public function storeAccessRequest(StoreAccessRequestRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        AccessRequest::create([
            'name' => trim((string) $validated['name']),
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'department_or_role' => isset($validated['department_or_role']) && trim((string) $validated['department_or_role']) !== ''
                ? trim((string) $validated['department_or_role'])
                : null,
            'message' => isset($validated['message']) && trim((string) $validated['message']) !== ''
                ? trim((string) $validated['message'])
                : null,
            'status' => AccessRequest::STATUS_PENDING,
        ]);

        return redirect()
            ->route('access-request.create')
            ->with('status', 'Pedido enviado com sucesso! O administrador analisará a sua solicitação e enviará os dados de acesso para o seu email.');
    }

    /**
     * Encerra a sessão activa de forma segura e invalida o token CSRF.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Sessão terminada com segurança.');
    }
}
