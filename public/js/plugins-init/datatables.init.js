/**
 * Inicialização Defensiva do DataTables (public/js/plugins-init/datatables.init.js)
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Configurar a tradução completa em Português para as listagens com `#example4`.
 * 2. Evitar o erro `_DT_CellIndex` quando a tabela contém apenas a linha vazia (`td[colspan]`).
 * 3. Desactivar paginação duplicada no cliente quando o paginador do Laravel já está presente.
 */
(function ($) {
    'use strict';

    if (typeof $ === 'undefined' || !$.fn || !$.fn.DataTable) {
        return;
    }

    $.extend(true, $.fn.dataTable.defaults, {
        language: {
            processing: 'A processar...',
            search: 'Pesquisar:',
            lengthMenu: 'Mostrar _MENU_ registos',
            info: 'A mostrar _START_ até _END_ de _TOTAL_ registos',
            infoEmpty: 'A mostrar 0 até 0 de 0 registos',
            infoFiltered: '(filtrado de _MAX_ registos no total)',
            loadingRecords: 'A carregar...',
            zeroRecords: 'Nenhum registo encontrado',
            emptyTable: 'Nenhum registo encontrado',
            paginate: {
                first: 'Primeiro',
                previous: '<i class="fa-solid fa-angle-left"></i>',
                next: '<i class="fa-solid fa-angle-right"></i>',
                last: 'Último'
            }
        }
    });

    function initDataTable() {
        var $table = $('#example4');
        if (!$table.length || $.fn.DataTable.isDataTable($table)) {
            return;
        }

        // Impede erro interno do DataTables quando o Blade renderiza a linha vazia @empty com colspan
        var hasEmptyColspanRow = $table.find('tbody tr td[colspan]').length > 0;
        if (hasEmptyColspanRow) {
            return;
        }

        // Garante o modelo único de tabela (Cursos) com paginação, contagem e selector de registos
        var hasServerPagination = $table.closest('.card').find('.pagination').length > 0;
        var allowLastColumnSort = $table.attr('data-orderable-last') === 'true';

        $table.DataTable({
            paging: !hasServerPagination,
            info: !hasServerPagination,
            lengthChange: !hasServerPagination,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            order: [],
            columnDefs: allowLastColumnSort ? [] : [
                { orderable: false, targets: -1 }
            ]
        });

        // Garante que o select gerado pelo DataTables (quando activo) não receba bootstrap-select
        $table.closest('.dataTables_wrapper').find('.dataTables_length select').addClass('select2-select form-select form-select-sm');
    }

    if (!window.__cfDataTablesBound) {
        window.__cfDataTablesBound = true;
        window.addEventListener('cf:page-loaded', initDataTable);
    }

    $(document).ready(initDataTable);
})(jQuery);
