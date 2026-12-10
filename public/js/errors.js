/**
 * Interactividade das Páginas de Erro — Academia SaaS (public/js/errors.js)
 *
 * Responsabilidades:
 * 1. Voltar à página anterior com fallback seguro (`data-error-back`).
 * 2. Recarregar a página actual quando solicitado (`data-error-reload`).
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        // Volta à página anterior apenas se a origem pertencer ao mesmo domínio; caso contrário usa o fallback.
        document.querySelectorAll('[data-error-back]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var fallback = btn.getAttribute('data-fallback-url') || '/';
                if (window.history.length > 1 && document.referrer && document.referrer.indexOf(window.location.origin) === 0) {
                    window.history.back();
                    return;
                }
                window.location.href = fallback;
            });
        });

        // Recarrega a página actual quando solicitado nos erros 419/429/500/503.
        document.querySelectorAll('[data-error-reload]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                window.location.reload();
            });
        });
    });
})();
