<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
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
