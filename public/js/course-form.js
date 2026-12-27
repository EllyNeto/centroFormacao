/**
 * Script de Regras de Carga Horária dos Cursos (`course-form.js`)
 * Utilizado nos formulários de criação e edição de cursos para ajustar
 * limite, placeholder e texto de ajuda conforme a unidade (Semanas ou Meses).
 */
(function () {
    'use strict';

    function initCourseForm() {
        var unitSelect = document.getElementById('duration_unit');
        var durationInput = document.getElementById('duration');
        var durationHint = document.getElementById('duration_hint');

        if (!unitSelect || !durationInput) {
            return;
        }

        if (unitSelect.dataset.cfCourseDurationBound === '1') {
            return;
        }
        unitSelect.dataset.cfCourseDurationBound = '1';

        var maxWeeks = 12;
        var placeholders = {
            weeks: 'Ex: 4',
            months: 'Ex: 3'
        };

        function syncDurationRules() {
            var isWeeks = unitSelect.value === 'weeks';
            durationInput.placeholder = placeholders[unitSelect.value] || 'Ex: 4';
            durationInput.max = isWeeks ? String(maxWeeks) : '2000';

            if (!durationHint) {
                return;
            }

            var numericValue = parseInt(durationInput.value, 10);
            if (isWeeks && !Number.isNaN(numericValue) && numericValue > maxWeeks) {
                durationHint.textContent = 'Acima de ' + maxWeeks + ' semanas deve seleccionar a unidade "Meses".';
                durationHint.classList.remove('text-muted');
                durationHint.classList.add('text-danger', 'fw-semibold');
            } else if (isWeeks) {
                durationHint.textContent = 'Até ' + maxWeeks + ' semanas; para durações superiores, seleccione «Meses».';
                durationHint.classList.remove('text-danger', 'fw-semibold');
                durationHint.classList.add('text-muted');
            } else {
                durationHint.textContent = 'Informe a duração em meses.';
                durationHint.classList.remove('text-danger', 'fw-semibold');
                durationHint.classList.add('text-muted');
            }
        }

        unitSelect.addEventListener('change', syncDurationRules);
        durationInput.addEventListener('input', syncDurationRules);
        syncDurationRules();
    }

    if (!window.__cfCourseFormModuleBound) {
        window.__cfCourseFormModuleBound = true;
        window.addEventListener('cf:page-loaded', initCourseForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCourseForm);
    } else {
        initCourseForm();
    }
})();
