/**
 * Inicialização da Navegação Lateral e Responsividade do Layout (public/js/dlabnav-init.js)
 * Centro de Formação Profissional
 *
 * Configura as opções de layout do tema (desktop = full, tablet = mini, mobile = overlay)
 * e gere o backdrop escuro do drawer móvel para fechar o menu ao tocar fora ou navegar.
 */

"use strict";

var dlabSettingsOptions = {};

function getUrlParams(dParam) {
    var dPageURL = window.location.search.substring(1),
        dURLVariables = dPageURL.split('&'),
        dParameterName,
        i;

    for (i = 0; i < dURLVariables.length; i++) {
        dParameterName = dURLVariables[i].split('=');

        if (dParameterName[0] === dParam) {
            return dParameterName[1] === undefined ? true : decodeURIComponent(dParameterName[1]);
        }
    }
}

(function ($) {
    "use strict";

    var savedThemeVersion = (typeof getCookie === 'function' && getCookie('version')) || localStorage.getItem('version') || 'light';
    if (savedThemeVersion !== 'dark' && savedThemeVersion !== 'light') {
        savedThemeVersion = 'light';
    }

    dlabSettingsOptions = {
        typography: "poppins",
        version: savedThemeVersion,
        layout: "vertical",
        primary: "color_1",
        headerBg: "color_1",
        navheaderBg: "color_1",
        sidebarBg: "color_1",
        sidebarStyle: "full",
        sidebarPosition: "fixed",
        headerPosition: "fixed",
        containerLayout: "full"
    };

    new dlabSettings(dlabSettingsOptions);

    /**
     * Garante o funcionamento suave do drawer móvel (backdrop clicável + fecho automático ao redimensionar).
     */
    function initMobileDrawerSupport() {
        var wrapper = document.getElementById('main-wrapper');
        if (!wrapper) {
            return;
        }

        var backdrop = wrapper.querySelector('.cf-mobile-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'cf-mobile-backdrop';
            backdrop.setAttribute('aria-hidden', 'true');
            wrapper.appendChild(backdrop);
        }

        function closeMobileMenu() {
            wrapper.classList.remove('menu-toggle');
            var hamburger = document.querySelector('.hamburger');
            if (hamburger) {
                hamburger.classList.remove('is-active');
            }
        }

        backdrop.addEventListener('click', closeMobileMenu);

        // Fecha o drawer ao seleccionar uma opção do menu em ecrãs móveis.
        var menuLinks = document.querySelectorAll('.dlabnav #menu a');
        menuLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 768) {
                    closeMobileMenu();
                }
            });
        });

        // Fecha o estado `menu-toggle` se o utilizador rodar o dispositivo para tablet/desktop.
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 768 && wrapper.classList.contains('menu-toggle')) {
                closeMobileMenu();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initMobileDrawerSupport);

    var lastWindowWidth = window.innerWidth;

    jQuery(window).on('resize', function () {
        if (window.innerWidth === lastWindowWidth) {
            return;
        }
        lastWindowWidth = window.innerWidth;
        dlabSettingsOptions.containerLayout = $('#container_layout').val() || 'full';
        dlabSettingsOptions.version = document.body.getAttribute('data-theme-version') || savedThemeVersion;
        new dlabSettings(dlabSettingsOptions);
    });
})(jQuery);
