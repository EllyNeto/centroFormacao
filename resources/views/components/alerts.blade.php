{{--
    Componente Blade: Alertas Informativos e de Validação do Laravel (components/alerts.blade.php)

    Substitui os balões nativos do HTML5 por alertas visuais gerados pelo Laravel.
    Suporta os tipos: `note`, `info`, `warning`, `error` (ou `danger`), `alert` e `success`.

    Exemplos de utilização:
      1. Erros de validação de um formulário:
         <x-alerts type="error" :errors="$errors" />
      2. Mensagem informativa / aviso / nota:
         <x-alerts type="info" message="Operação concluída com sucesso." />
         <x-alerts type="note" title="Nota" message="Preencha os campos obrigatórios." />
--}}
@props([
    'type' => 'info',
    'title' => null,
    'message' => null,
    'errors' => null,
    'dismissible' => true,
])

@php
    // Extrai a lista de erros de validação quando o ErrorBag do Laravel é passado ao componente.
    $errorMessages = ($errors && $errors->any()) ? $errors->all() : [];
    $hasSlotContent = trim((string) $slot) !== '';
    $shouldRender = $errorMessages !== [] || filled($message) || $hasSlotContent;

    // Mapeia cada tipo informativo para a classe visual, ícone e título padrão correspondentes.
    $variants = [
        'note' => [
            'class' => 'alert-secondary cf-laravel-alert--note',
            'icon' => 'fa-sticky-note',
            'default_title' => 'Nota',
        ],
        'info' => [
            'class' => 'alert-info cf-laravel-alert--info',
            'icon' => 'fa-info-circle',
            'default_title' => 'Informação',
        ],
        'warning' => [
            'class' => 'alert-warning cf-laravel-alert--warning',
            'icon' => 'fa-exclamation-triangle',
            'default_title' => 'Aviso',
        ],
        'alert' => [
            'class' => 'alert-warning cf-laravel-alert--alert',
            'icon' => 'fa-bell',
            'default_title' => 'Atenção',
        ],
        'error' => [
            'class' => 'alert-danger cf-laravel-alert--error',
            'icon' => 'fa-exclamation-circle',
            'default_title' => 'Por favor corrija os seguintes erros:',
        ],
        'danger' => [
            'class' => 'alert-danger cf-laravel-alert--error',
            'icon' => 'fa-exclamation-circle',
            'default_title' => 'Por favor corrija os seguintes erros:',
        ],
        'success' => [
            'class' => 'alert-success cf-laravel-alert--success',
            'icon' => 'fa-check-circle',
            'default_title' => 'Sucesso',
        ],
    ];

    $variant = $variants[$type] ?? $variants['info'];

    // Em alertas de validação com múltiplos erros, usa um título claro caso nenhum tenha sido fornecido.
    $resolvedTitle = $title ?? ($errorMessages !== [] ? $variant['default_title'] : null);

    $baseClasses = 'alert cf-laravel-alert '.$variant['class'].($dismissible ? ' alert-dismissible fade show' : '').' mb-4';
@endphp

@if ($shouldRender)
    <div {{ $attributes->merge(['class' => $baseClasses, 'role' => 'alert']) }}>
        <div class="d-flex align-items-start gap-2">
            <i class="fa {{ $variant['icon'] }} cf-laravel-alert__icon" aria-hidden="true"></i>

            <div class="flex-grow-1">
                @if ($resolvedTitle)
                    <h6 class="alert-heading fw-semibold mb-1">{{ $resolvedTitle }}</h6>
                @endif

                @if (filled($message))
                    <p class="mb-0">{{ $message }}</p>
                @endif

                @if ($errorMessages !== [])
                    <ul class="mb-0 ps-3 small cf-laravel-alert__list">
                        @foreach ($errorMessages as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($hasSlotContent)
                    {{ $slot }}
                @endif
            </div>
        </div>

        @if ($dismissible)
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        @endif
    </div>
@endif
