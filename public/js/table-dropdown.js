/**
 * Table Dropdown Overflow Fixer (Posicionador Flutuante de Menus de Tabela)
 *
 * Resolve o corte de menus dropdown dentro de tabelas responsivas (.table-responsive)
 * anexando o menu ao <body> e posicionando-o dentro dos limites seguros do ecrã
 * em telemóveis, tablets e desktops.
 */
document.addEventListener('DOMContentLoaded', function () {
    if (typeof jQuery === 'undefined') {
        return;
    }

    var $ = jQuery;

    function closeAllFloatingMenus() {
        $('body > .dropdown-menu.table-action-dropdown').css({
            display: 'none',
            top: '',
            left: '',
            position: '',
            'z-index': ''
        });
    }

    $(document).on('show.bs.dropdown', '.action-cell .dropdown, td .dropdown', function () {
        var $dropdown = $(this);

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

        // Mostra temporariamente fora de vista para medir largura e altura reais
        $menu.css({ visibility: 'hidden', display: 'block', position: 'absolute' });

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
            top: topPos + 'px',
            left: leftPos + 'px',
            'z-index': '99999',
            visibility: 'visible',
            display: 'block'
        });
    });

    $(document).on('hide.bs.dropdown', '.action-cell .dropdown, td .dropdown', function () {
        var $menu = $(this).data('menu-el');
        if ($menu) {
            $menu.css({
                display: 'none',
                top: '',
                left: '',
                position: '',
                'z-index': ''
            });
        }
    });

    $(window).on('resize', closeAllFloatingMenus);
});
