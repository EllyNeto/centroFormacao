<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Controlador de Recuperação e Redefinição de Palavra-passe (`PasswordResetController`).
 *
 * Utiliza o broker nativo do Laravel (`password_reset_tokens`) para gerar tokens
 * temporários, enviar o link de recuperação e redefinir a palavra-passe com segurança.
 */
class PasswordResetController extends Controller
{
    /**
     * Injecta o serviço de registo de actividades de auditoria.
     */
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * Exibe o formulário para solicitar o link de recuperação de palavra-passe.
     */
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Envia o link de recuperação de palavra-passe para o email indicado.
     */
    public function sendResetLinkEmail(ForgotPasswordRequest $request): RedirectResponse
    {
        // Normaliza o email e solicita ao broker o envio do link de recuperação
        $email = mb_strtolower(trim((string) $request->validated('email')));

        $status = Password::sendResetLink(['email' => $email]);

        // Informa sucesso quando o e-mail de recuperação é enviado
        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'Enviámos o link de recuperação da palavra-passe para o seu email.');
        }

        // Traduz o estado de falha (limite de pedidos ou conta inexistente)
        $message = match ($status) {
            Password::RESET_THROTTLED => 'Aguarde alguns instantes antes de solicitar outro link de recuperação.',
            default => 'Não encontramos nenhuma conta registada com esse endereço de email.',
        };

        return back()
            ->withInput(['email' => $email])
            ->withErrors(['email' => $message]);
    }

    /**
     * Exibe o formulário para definir a nova palavra-passe a partir do token enviado por email.
     */
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /**
     * Valida o token e redefine a palavra-passe do utilizador.
     */
    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        // Prepara as credenciais e o token para validação junto ao broker do Laravel
        $validated = $request->validated();
        $credentials = [
            'token' => (string) $validated['token'],
            'email' => mb_strtolower(trim((string) $validated['email'])),
            'password' => (string) $validated['password'],
            'password_confirmation' => (string) $request->input('password_confirmation'),
        ];

        $resetUser = null;

        // Valida o token, actualiza a palavra-passe, renova o remember_token e dispara o evento PasswordReset
        $status = Password::reset($credentials, function (User $user, string $password) use (&$resetUser): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            $resetUser = $user;

            event(new PasswordReset($user));
        });

        // Se a redefinição tiver sucesso, regista o evento na auditoria e redirecciona para o login
        if ($status === Password::PASSWORD_RESET) {
            if ($resetUser instanceof User) {
                $this->activityLogger->log(
                    action: 'auth.password_reset',
                    module: ActivityLog::MODULE_AUTH,
                    description: 'Redefiniu a palavra-passe através da recuperação por email.',
                    subject: $resetUser,
                    subjectLabel: $resetUser->email,
                    actor: $resetUser,
                    request: $request,
                );
            }

            return redirect()
                ->route('login')
                ->with('status', 'Palavra-passe redefinida com sucesso! Já pode iniciar sessão.');
        }

        // Caso falhe, apresenta mensagem específica para token inválido/expirado ou erro genérico
        $message = match ($status) {
            Password::INVALID_TOKEN => 'O link de recuperação é inválido ou já expirou. Solicite um novo link.',
            default => 'Não foi possível redefinir a palavra-passe para o email informado.',
        };

        return back()
            ->withInput(['email' => $credentials['email']])
            ->withErrors(['email' => $message]);
    }
}
