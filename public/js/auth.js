/**
 * Interactividade do Ecrã de Login — Academia SaaS (public/js/auth.js)
 *
 * Responsabilidades:
 * 1. Alternar visibilidade da palavra-passe com acessibilidade (`aria-pressed`).
 * 2. Estado de carregamento seguro no botão de submissão (com restauro em bfcache).
 */
(function () {
    'use strict';

    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-toggle-password');
                var input = document.getElementById(targetId);
                if (!input) {
                    return;
                }
                var showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                btn.setAttribute('title', showing ? 'Mostrar palavra-passe' : 'Ocultar palavra-passe');

                var icon = btn.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', showing);
                    icon.classList.toggle('fa-eye-slash', !showing);
                }
            });
        });
    }

    function initAuthSubmitFeedback() {
        var form = document.querySelector('form[data-auth-form="1"]');
        if (!form) {
            return;
        }

        form.addEventListener('submit', function () {
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                return;
            }
            var btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.setAttribute('data-cf-original-html', btn.innerHTML);
                var loadingText = btn.getAttribute('data-loading-text') || 'A entrar...';
                setTimeout(function () {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i><span>' + loadingText + '</span>';
                }, 10);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initAuthSubmitFeedback();
    });
})();
