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

        document.querySelectorAll('[data-error-reload]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                window.location.reload();
            });
        });
    });
})();
