/**
 * Turma Form Handlers & Select2 Initialization (public/js/turma-form.js)
 * Compatível com carga directa e navegação instantânea PJAX (`cf:page-loaded`).
 */
(function () {
    'use strict';

    function initTurmaForm() {
        var classroomSelect = document.getElementById('classroom_id');
        var maxCapacityInput = document.getElementById('max_capacity');

        if (!classroomSelect || !maxCapacityInput || classroomSelect.dataset.cfTurmaBound === '1') {
            return;
        }
        classroomSelect.dataset.cfTurmaBound = '1';

        // 1. Inicialização do Select2 isolada ao formulário de Turmas
        var form = classroomSelect.closest('form');
        if (form && window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
            window.jQuery(form).find('.select2').each(function () {
                var $el = window.jQuery(this);
                if (!$el.data('select2')) {
                    $el.select2({
                        placeholder: 'Seleccione uma opção',
                        allowClear: true,
                        width: '100%'
                    });
                }
            });
        }

        // 2. Actualização automática da capacidade máxima com base na sala física seleccionada

        function updateCapacity() {
            var selectedOption = classroomSelect.options[classroomSelect.selectedIndex];
            if (selectedOption && selectedOption.dataset && selectedOption.dataset.capacity) {
                maxCapacityInput.value = selectedOption.dataset.capacity;
            } else if (!classroomSelect.value) {
                maxCapacityInput.value = '';
            }
        }

        classroomSelect.addEventListener('change', updateCapacity);
        if (window.jQuery) {
            window.jQuery(classroomSelect).on('change', updateCapacity);
        }

        if (!maxCapacityInput.value) {
            updateCapacity();
        }
    }

    if (!window.__cfTurmaModuleBound) {
        window.__cfTurmaModuleBound = true;
        window.addEventListener('cf:page-loaded', initTurmaForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTurmaForm);
    } else {
        initTurmaForm();
    }
})();
