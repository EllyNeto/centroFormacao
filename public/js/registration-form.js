/**
 * Script Externo de Suporte: Formulários de Matrícula (public/js/registration-form.js)
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Filtrar as turmas visíveis no select `#room_id` para exibir apenas as turmas
 *    do mesmo curso da inscrição seleccionada em `#enrollment_id`;
 * 2. No modo de criação (`data-sync-payment-status="1"`), sugerir automaticamente
 *    o estado `Activa` quando o candidato já tem pagamento confirmado (`data-paid="1"`)
 *    ou `Pendente` caso ainda aguarde pagamento.
 */

(function () {
    'use strict';

    function initRegistrationForm() {
        var form = document.querySelector('form[data-registration-form="1"]');
        if (!form || form.dataset.cfRegistrationBound === '1') {
            return;
        }
        form.dataset.cfRegistrationBound = '1';

        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
            var $sel = window.jQuery(form).find('.select2');
            if ($sel.length && !$sel.data('select2')) {
                $sel.select2({
                    placeholder: 'Selecione o candidato...',
                    width: '100%'
                });
            }
        }

        var enrollmentSelect = form.querySelector('#enrollment_id');
        var roomSelect = form.querySelector('#room_id');
        var statusSelect = form.querySelector('#status');
        var noRoomAlert = form.querySelector('#noRoomForCourseAlert');
        var shouldSyncPaymentStatus = form.getAttribute('data-sync-payment-status') === '1';

        if (!enrollmentSelect || !roomSelect) {
            return;
        }

        function syncEnrollmentConstraints() {
            var selectedOption = enrollmentSelect.options[enrollmentSelect.selectedIndex];
            var courseId = selectedOption ? selectedOption.getAttribute('data-course-id') : '';
            var isPaid = selectedOption && selectedOption.getAttribute('data-paid') === '1';
            var placeholderOption = roomSelect.querySelector('option[value=""]');
            var matchingRoomsCount = 0;

            // Mostra apenas turmas compatíveis com o curso da inscrição seleccionada.
            roomSelect.querySelectorAll('option').forEach(function (option) {
                var optionCourseId = option.getAttribute('data-course-id');
                if (!optionCourseId) {
                    option.style.display = '';
                    option.disabled = false;
                } else if (!courseId || optionCourseId === courseId) {
                    option.style.display = '';
                    matchingRoomsCount++;
                    if (!option.textContent.includes('Lotada')) {
                        option.disabled = false;
                    }
                } else {
                    option.style.display = 'none';
                    option.disabled = true;
                    if (option.selected) {
                        roomSelect.value = '';
                    }
                }
            });

            // Informa claramente quando não existe turma cadastrada para o curso seleccionado.
            var hasNoMatchingRoom = matchingRoomsCount === 0 && (courseId !== '' || roomSelect.options.length <= 1);
            if (placeholderOption) {
                placeholderOption.textContent = hasNoMatchingRoom
                    ? 'Cadastre uma turma primeiro'
                    : 'Selecione a Turma...';
            }
            if (noRoomAlert) {
                if (hasNoMatchingRoom && courseId !== '') {
                    noRoomAlert.classList.remove('d-none');
                } else {
                    noRoomAlert.classList.add('d-none');
                }
            }

            // Ajusta o estado sugerido de acordo com a situação financeira do candidato.
            if (shouldSyncPaymentStatus && statusSelect && selectedOption && selectedOption.value) {
                if (isPaid && statusSelect.value === 'Pendente') {
                    statusSelect.value = 'Activa';
                } else if (!isPaid && (statusSelect.value === 'Activa' || statusSelect.value === 'Concluída')) {
                    statusSelect.value = 'Pendente';
                }
            }
        }

        enrollmentSelect.addEventListener('change', syncEnrollmentConstraints);
        if (window.jQuery) {
            window.jQuery(enrollmentSelect).on('change', syncEnrollmentConstraints);
        }

        syncEnrollmentConstraints();
    }

    if (!window.__cfRegistrationModuleBound) {
        window.__cfRegistrationModuleBound = true;
        window.addEventListener('cf:page-loaded', initRegistrationForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegistrationForm);
    } else {
        initRegistrationForm();
    }
})();
