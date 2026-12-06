/**
 * Table Dropdown Overflow Fixer (Posicionador Flutuante de Menus de Tabela)
 *
 * Resolve o corte de menus dropdown dentro de tabelas responsivas (.table-responsive)
 * anexando o menu ao <body> e posicionando-o dentro dos limites seguros do ecrã
 * em telemóveis, tablets e desktops, sem conflito com o Popper.js do Bootstrap 5.
 */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof jQuery === 'undefined') {
        return;
    }

    var $ = jQuery;

    /**
     * Garante `data-bs-display="static"` antes de o Bootstrap 5 instanciar o Popper
     * em qualquer menu de acções de tabela (evita que o Popper sobrescreva top/left com inset/transform).
     */
    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('.action-cell [data-bs-toggle="dropdown"], td .dropdown [data-bs-toggle="dropdown"]');
        if (!trigger || trigger.closest('.bootstrap-select') || trigger.closest('.dataTables_length')) {
            return;
        }
        if (trigger.getAttribute('data-bs-display') !== 'static') {
            trigger.setAttribute('data-bs-display', 'static');
        }
    }, true);

    function positionFloatingMenu($dropdown) {
        if ($dropdown.hasClass('bootstrap-select') || $dropdown.closest('.dataTables_length').length) {
            return;
        }

        var $btn = $dropdown.find('[data-bs-toggle="dropdown"]');
        var $menu = $dropdown.data('menu-el') || $dropdown.find('.dropdown-menu');

        if (!$btn.length || !$menu.length) {
            return;
        }

        if (!$dropdown.data('moved')) {
            $menu.addClass('table-action-dropdown');
            $('body').append($menu);
            $dropdown.data('moved', true);
            $dropdown.data('menu-el', $menu);
        }

        // Caso o Bootstrap tenha criado uma instância Popper, destrói-a para não competir com o posicionamento manual
        if (window.bootstrap && window.bootstrap.Dropdown) {
            var instance = window.bootstrap.Dropdown.getInstance($btn[0]);
            if (instance && instance._popper) {
                instance._popper.destroy();
                instance._popper = null;
            }
        }

        // Mostra temporariamente fora de vista para medir largura e altura reais
        $menu.css({
            position: 'absolute',
            inset: 'auto',
            right: 'auto',
            bottom: 'auto',
            margin: '0',
            transform: 'none',
            visibility: 'hidden',
            display: 'block'
        });

        var btnOffset = $btn.offset();
        var btnHeight = $btn.outerHeight();
        var btnWidth = $btn.outerWidth();
        var menuHeight = $menu.outerHeight();
        var menuWidth = $menu.outerWidth();

        var windowHeight = $(window).height();
        var windowWidth = $(window).width();
        var scrollTop = $(window).scrollTop();
        var spaceBelow = windowHeight - (btnOffset.top - scrollTop) - btnHeight;

        var topPos = btnOffset.top + btnHeight + 4;
        if (spaceBelow < menuHeight && (btnOffset.top - scrollTop) > menuHeight) {
            topPos = btnOffset.top - menuHeight - 4;
        }

        var leftPos = btnOffset.left + btnWidth - menuWidth;
        var maxLeft = Math.max(10, windowWidth - menuWidth - 10);
        leftPos = Math.max(10, Math.min(leftPos, maxLeft));

        $menu.css({
            position: 'absolute',
            inset: 'auto',
            right: 'auto',
            bottom: 'auto',
            margin: '0',
            transform: 'none',
            top: topPos + 'px',
            left: leftPos + 'px',
            'z-index': '999999',
            visibility: 'visible',
            display: 'block'
        });
    }

    function resetFloatingMenu($menu) {
        if (!$menu || !$menu.length) {
            return;
        }
        $menu.css({
            display: '',
            top: '',
            left: '',
            right: '',
            bottom: '',
            inset: '',
            margin: '',
            transform: '',
            position: '',
            visibility: '',
            'z-index': ''
        });
    }

    function closeAllFloatingMenus() {
        document.querySelectorAll('.action-cell [data-bs-toggle="dropdown"].show, td .dropdown [data-bs-toggle="dropdown"].show').forEach(function (btn) {
            if (window.bootstrap && window.bootstrap.Dropdown) {
                var instance = window.bootstrap.Dropdown.getInstance(btn);
                if (instance) {
                    instance.hide();
                    return;
                }
            }
            btn.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
        });

        $('body > .dropdown-menu.table-action-dropdown').each(function () {
            var $el = $(this);
            $el.removeClass('show');
            resetFloatingMenu($el);
        });
    }

    $(document).on('show.bs.dropdown shown.bs.dropdown', '.action-cell .dropdown, td .dropdown', function () {
        positionFloatingMenu($(this));
    });

    $(document).on('hide.bs.dropdown hidden.bs.dropdown', '.action-cell .dropdown, td .dropdown', function () {
        resetFloatingMenu($(this).data('menu-el'));
    });

    $(window).on('resize', closeAllFloatingMenus);
});
