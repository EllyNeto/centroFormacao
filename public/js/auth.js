/**
 * Interactividade dos Ecrãs de Autenticação — Academia (public/js/auth.js)
 *
 * Responsabilidades:
 * 1. Alternar visibilidade da palavra-passe com acessibilidade (`aria-pressed`).
 * 2. Estado de carregamento seguro no botão de submissão (com restauro em bfcache).
 */
(function () {
    'use strict';

    // Liga os botões de mostrar/ocultar palavra-passe nos campos protegidos.
    function initPasswordToggles() {
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            var icon = btn.querySelector('i');
            var hiddenIcon = icon && icon.classList.contains('fa-lock') ? 'fa-lock' : 'fa-eye';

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

                if (icon) {
                    icon.classList.toggle(hiddenIcon, showing);
                    icon.classList.toggle('fa-eye-slash', !showing);
                }
            });
        });
    }

    // Mostra spinner no botão ao submeter e restaura-o ao regressar pelo histórico (bfcache).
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
                var loadingText = btn.getAttribute('data-loading-text') || 'A processar...';
                setTimeout(function () {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i><span>' + loadingText + '</span>';
                }, 10);
            }
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('button[data-cf-original-html]').forEach(function (btn) {
                btn.disabled = false;
                btn.innerHTML = btn.getAttribute('data-cf-original-html');
                btn.removeAttribute('data-cf-original-html');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initAuthSubmitFeedback();
    });
})();
