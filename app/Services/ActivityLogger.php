<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Serviço centralizado de registo de actividades e auditoria (`ActivityLogger`).
 *
 * Grava eventos de autenticação, gestão de utilizadores e operações críticas
 * sem nunca armazenar segredos ou palavras-passe.
 */
class ActivityLogger
{
    /**
     * Regista uma acção executada no sistema.
     *
     * @param  array<string, mixed>  $properties
     */
    public function log(
        string $action,
        string $module,
        string $description,
        ?Model $subject = null,
        ?string $subjectLabel = null,
        array $properties = [],
        ?User $actor = null,
        ?Request $request = null,
    ): ActivityLog {
        $resolvedActor = $actor ?? Auth::user();
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        $userAgent = $resolvedRequest?->userAgent();
        if (is_string($userAgent) && mb_strlen($userAgent) > 500) {
            $userAgent = mb_substr($userAgent, 0, 500);
        }

        return ActivityLog::create([
            'user_id' => $resolvedActor?->id,
            'user_name' => $resolvedActor?->name ?? 'Sistema',
            'user_role' => $resolvedActor?->role,
            'action' => $action,
            'module' => $module,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'subject_label' => $subjectLabel,
            'description' => mb_substr($description, 0, 500),
            'properties' => $properties !== [] ? $properties : null,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $userAgent,
            'created_at' => now(),
        ]);
    }
}
