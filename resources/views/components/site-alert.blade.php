{{--
    Componente Blade: Alertas do Site Público em Tailwind CSS (components/site-alert.blade.php)

    Suporta os tipos `success`, `error`, `warning` e `info`, com ícone, título opcional,
    mensagem principal, lista de erros de validação (`:errors="$errors"`) e botão para fechar.
--}}
@props([
    'type' => 'info',
    'title' => null,
    'message' => null,
    'errors' => null,
    'dismissible' => true,
])

@php
    $errorMessages = ($errors && $errors->any()) ? $errors->all() : [];
    $hasSlotContent = trim((string) $slot) !== '';
    $shouldRender = $errorMessages !== [] || filled($message) || $hasSlotContent;

    $variants = [
        'success' => [
            'container' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'iconWrap' => 'bg-emerald-100 text-emerald-700',
            'close' => 'text-emerald-700 hover:bg-emerald-100',
            'role' => 'status',
            'default_title' => 'Operação concluída',
        ],
        'error' => [
            'container' => 'border-red-200 bg-red-50 text-red-900',
            'iconWrap' => 'bg-red-100 text-red-700',
            'close' => 'text-red-700 hover:bg-red-100',
            'role' => 'alert',
            'default_title' => 'Por favor, corrija os seguintes erros:',
        ],
        'warning' => [
            'container' => 'border-amber-200 bg-amber-50 text-amber-900',
            'iconWrap' => 'bg-amber-100 text-amber-700',
            'close' => 'text-amber-700 hover:bg-amber-100',
            'role' => 'alert',
            'default_title' => 'Atenção',
        ],
        'info' => [
            'container' => 'border-zinc-200 bg-zinc-50 text-zinc-900',
            'iconWrap' => 'bg-zinc-200/80 text-zinc-800',
            'close' => 'text-zinc-700 hover:bg-zinc-200/70',
            'role' => 'status',
            'default_title' => 'Informação',
        ],
    ];

    $variant = $variants[$type] ?? $variants['info'];
    $resolvedTitle = $title ?? ($errorMessages !== [] ? $variant['default_title'] : null);
@endphp

@if ($shouldRender)
    <div
        data-site-alert
        role="{{ $variant['role'] }}"
        {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-2xl border p-4 text-sm shadow-xs '.$variant['container']]) }}
    >
        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-xl {{ $variant['iconWrap'] }}" aria-hidden="true">
            @if ($type === 'success')
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            @elseif ($type === 'error')
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            @elseif ($type === 'warning')
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            @else
                <svg class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            @endif
        </span>

        <div class="min-w-0 flex-1">
            @if ($resolvedTitle)
                <p class="font-semibold leading-snug">{{ $resolvedTitle }}</p>
            @endif

            @if (filled($message))
                <p class="{{ $resolvedTitle ? 'mt-1' : '' }} leading-relaxed">{{ $message }}</p>
            @endif

            @if ($errorMessages !== [])
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs leading-relaxed sm:text-sm">
                    @foreach ($errorMessages as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            @if ($hasSlotContent)
                <div class="{{ ($resolvedTitle || filled($message)) ? 'mt-1' : '' }}">
                    {{ $slot }}
                </div>
            @endif
        </div>

        @if ($dismissible)
            <button
                type="button"
                data-alert-close
                aria-label="Fechar alerta"
                class="inline-flex size-7 shrink-0 items-center justify-center rounded-lg transition {{ $variant['close'] }}"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M18 6 6 18"></path>
                    <path d="m6 6 12 12"></path>
                </svg>
            </button>
        @endif
    </div>
@endif
