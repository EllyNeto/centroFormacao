/**
 * Theme Init, Dark Mode Persistence & Global UX Enhancements
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Persistência imediata de Modo Claro / Escuro (cookies + localStorage).
 * 2. Alternador de tema (.dz-theme-mode) e ecrã inteiro (.dz-fullscreen).
 * 3. Modais de confirmação elegantes com SweetAlert2 em formulários com `data-confirm`.
 * 4. Estado de carregamento automático nos botões de submissão (com restauro em bfcache).
 */

// 1. Funções globais de manipulação de cookies e localStorage
function setCookie(cname, cvalue, exdays) {
    exdays = exdays || 365;
    var d = new Date();
    d.setTime(d.getTime() + (exdays * 24 * 60 * 60 * 1000));
    var expires = 'expires=' + d.toUTCString();
    document.cookie = cname + '=' + cvalue + ';' + expires + ';path=/;SameSite=Lax';
    if (cname === 'version') {
        try { localStorage.setItem('version', cvalue); } catch (e) {}
    }
}

function getCookie(cname) {
    if (cname === 'version') {
        try {
            var localVal = localStorage.getItem('version');
            if (localVal) {
                return localVal;
            }
        } catch (e) {}
    }
    var name = cname + '=';
    var decodedCookie = decodeURIComponent(document.cookie);
    var ca = decodedCookie.split(';');
    for (var i = 0; i < ca.length; i++) {
        var c = ca[i].trim();
        if (c.indexOf(name) === 0) {
            return c.substring(name.length, c.length);
        }
    }
    return cname === 'version' ? 'light' : '';
}

// 2. Aplicar o tema guardado imediatamente ao carregar o ficheiro JS (evita flash visual)
(function () {
    var savedVersion = getCookie('version');
    if (savedVersion !== 'dark' && savedVersion !== 'light') {
        savedVersion = 'light';
    }
    window.themeVersion = savedVersion;
    document.documentElement.setAttribute('data-theme-version', savedVersion);
    if (document.body) {
        document.body.setAttribute('data-theme-version', savedVersion);
    }
})();

// 3. Gestão de eventos e UX global ao carregar o DOM
(function () {
    'use strict';

    if (window.__cfThemeInitBound) {
        return;
    }
    window.__cfThemeInitBound = true;

    function applyThemeState(theme) {
        if (theme !== 'dark' && theme !== 'light') {
            theme = 'light';
        }
        window.themeVersion = theme;
        document.documentElement.setAttribute('data-theme-version', theme);
        if (document.body) {
            document.body.setAttribute('data-theme-version', theme);
        }
        if (typeof window.dlabSettingsOptions === 'object' && window.dlabSettingsOptions !== null) {
            window.dlabSettingsOptions.version = theme;
        }
        setCookie('version', theme);

        document.querySelectorAll('.dz-theme-mode').forEach(function (el) {
            if (theme === 'dark') {
                el.classList.add('active');
                el.setAttribute('title', 'Mudar para Modo Claro');
            } else {
                el.classList.remove('active');
                el.setAttribute('title', 'Mudar para Modo Escuro');
            }
        });

        var labelEl = document.getElementById('cf-theme-label');
        if (labelEl) {
            labelEl.textContent = theme === 'dark' ? 'Modo Claro' : 'Modo Escuro';
        }

        try {
            window.dispatchEvent(new CustomEvent('cf:theme-changed', { detail: { theme: theme } }));
        } catch (err) {}
    }

    /**
     * Restaura botões desactivados durante a submissão caso o utilizador regresse via histórico (bfcache).
     */
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[data-cf-original-html]').forEach(function (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.getAttribute('data-cf-original-html');
            btn.removeAttribute('data-cf-original-html');
        });
    });

    document.addEventListener('DOMContentLoaded', function () {
        var savedVersion = getCookie('version');
        if (savedVersion !== 'dark' && savedVersion !== 'light') {
            savedVersion = 'light';
        }
        applyThemeState(savedVersion);

        // Remove eventuais listeners duplicados registados pelo custom.min.js após o ready
        setTimeout(function () {
            if (typeof jQuery !== 'undefined') {
                jQuery('.dz-theme-mode').off('click');
                jQuery('.dz-fullscreen').off('click');
            }
            applyThemeState(getCookie('version'));
        }, 120);

        setTimeout(function () {
            if (typeof jQuery !== 'undefined') {
                jQuery('.dz-theme-mode').off('click');
            }
            applyThemeState(getCookie('version'));
        }, 1600);

        // Alternador de Modo Claro / Escuro e Ecrã Inteiro (fase capture impede duplo toggle)
        document.addEventListener('click', function (e) {
            var themeBtn = e.target.closest('.dz-theme-mode');
            if (themeBtn) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') {
                    e.stopImmediatePropagation();
                }

                var currentTheme = document.body.getAttribute('data-theme-version') || getCookie('version') || 'light';
                var newTheme = currentTheme === 'dark' ? 'light' : 'dark';
                applyThemeState(newTheme);
                return;
            }

            var fullBtn = e.target.closest('.dz-fullscreen');
            if (fullBtn) {
                e.preventDefault();
                e.stopPropagation();
                if (typeof e.stopImmediatePropagation === 'function') {
                    e.stopImmediatePropagation();
                }

                if (!document.fullscreenElement) {
                    if (document.documentElement.requestFullscreen) {
                        document.documentElement.requestFullscreen();
                    }
                } else if (document.exitFullscreen) {
                    document.exitFullscreen();
                }
            }
        }, true);

        // Intercetor elegante de confirmação (SweetAlert2) e estado de carregamento nos botões
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') {
                return;
            }

            var confirmMsg = form.getAttribute('data-confirm');
            if (confirmMsg && !form.getAttribute('data-confirmed')) {
                e.preventDefault();

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Confirmar Operação',
                        text: confirmMsg,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc2626',
                        cancelButtonColor: '#64748b',
                        confirmButtonText: 'Sim, confirmar',
                        cancelButtonText: 'Cancelar',
                        reverseButtons: true
                    }).then(function (result) {
                        var isConfirmed = result && (result.isConfirmed || result.value === true);
                        if (isConfirmed) {
                            form.setAttribute('data-confirmed', 'true');
                            form.submit();
                        }
                    });
                } else if (window.confirm(confirmMsg)) {
                    form.setAttribute('data-confirmed', 'true');
                    form.submit();
                }
                return;
            }

            // Ignora formulários já interceptados pelo motor PJAX ou abertos em nova aba
            if (e.defaultPrevented || form.getAttribute('target') === '_blank') {
                return;
            }

            // Feedback visual no botão de submissão (anti double-click)
            var submitBtn = e.submitter || form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled && !submitBtn.classList.contains('dropdown-item')) {
                var isGetForm = (form.getAttribute('method') || 'GET').toUpperCase() === 'GET';
                var loadingLabel = isGetForm ? 'A filtrar...' : 'A guardar...';

                submitBtn.setAttribute('data-cf-original-html', submitBtn.innerHTML);
                setTimeout(function () {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> ' + loadingLabel;
                }, 10);
            }
        });
    });
})();
