/**
 * Script de Manipulação e Interactividade para Inscrições / Candidaturas
 * Módulo 5: Inscrições
 * Desacopla 100% de JavaScript dos ficheiros Blade do módulo de inscrições.
 */
(function () {
    'use strict';

    function initEnrollmentForm() {
        var courseSelect = document.getElementById('course_id');
        if (!courseSelect || document.getElementById('candidatePreviewBox') || document.getElementById('classroom_id')) {
            return;
        }
        if (courseSelect.dataset.cfEnrollmentBound === '1') {
            return;
        }
        courseSelect.dataset.cfEnrollmentBound = '1';

        // -------------------------------------------------------------------------
        // 0. Inicialização do Select2 isolada ao formulário de Inscrição
        // -------------------------------------------------------------------------
        var form = courseSelect.closest('form');
        if (form && window.jQuery && window.jQuery.fn && window.jQuery.fn.select2) {
            window.jQuery(form).find('.select2').each(function () {
                var $el = window.jQuery(this);
                if (!$el.data('select2')) {
                    $el.select2({
                        placeholder: 'Seleccione o Curso...',
                        width: '100%'
                    });
                }
            });
        }

        // -------------------------------------------------------------------------
        // 1. Pré-visualização da Fotografia do Candidato
        // -------------------------------------------------------------------------
        var imageInput = document.getElementById('candidate_image_input') || document.getElementById('image');
        var preview = document.getElementById('candidateImagePreview') || document.getElementById('imagePreview');
        var defaultSvg = document.getElementById('defaultAvatarSvg');
        var fileNameDisplay = document.getElementById('fileNameDisplay');

        if (imageInput && imageInput.dataset.cfImageBound !== '1') {
            imageInput.dataset.cfImageBound = '1';
            imageInput.addEventListener('change', function (e) {
                var file = e.target.files && e.target.files[0];
                if (file) {
                    if (fileNameDisplay) {
                        fileNameDisplay.textContent = file.name;
                    }
                    var reader = new FileReader();
                    reader.onload = function (event) {
                        if (preview) {
                            preview.src = event.target.result;
                            preview.style.display = 'block';
                            preview.classList.remove('d-none');
                        }
                        if (defaultSvg) {
                            defaultSvg.style.display = 'none';
                            defaultSvg.classList.add('d-none');
                        }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        // -------------------------------------------------------------------------
        // 2. Filtragem Dinâmica de Turmas de acordo com o Curso Seleccionado
        // -------------------------------------------------------------------------
        var roomSelect = document.getElementById('room_id');

        function filterRoomsByCourse() {
            if (!courseSelect || !roomSelect) return;
            var selectedCourseId = courseSelect.value;
            var roomOptions = roomSelect.querySelectorAll('option');

            roomOptions.forEach(function (option) {
                var optionCourseId = option.getAttribute('data-course-id');
                if (!optionCourseId) {
                    option.style.display = '';
                    option.disabled = false;
                } else if (!selectedCourseId || optionCourseId === selectedCourseId) {
                    option.style.display = '';
                    option.disabled = false;
                } else {
                    option.style.display = 'none';
                    option.disabled = true;
                    if (option.selected) {
                        roomSelect.value = '';
                    }
                }
            });

            if (window.jQuery && window.jQuery(roomSelect).data('select2')) {
                window.jQuery(roomSelect).trigger('change.select2');
            }
        }

        if (courseSelect && roomSelect) {
            courseSelect.addEventListener('change', filterRoomsByCourse);
            if (window.jQuery) {
                window.jQuery(courseSelect).on('change', filterRoomsByCourse);
            }
            if (courseSelect.value) {
                filterRoomsByCourse();
            }
        }

        // -------------------------------------------------------------------------
        // 3. Exibição Dinâmica da Opção de Lista de Espera quando não há turmas
        // -------------------------------------------------------------------------
        var waitlistCard = document.getElementById('waitlistOptionCard');
        var waitlistCheckbox = document.getElementById('join_waitlist');

        function updateWaitlistVisibility() {
            if (!courseSelect || !waitlistCard || !waitlistCheckbox) return;

            var selectedOption = courseSelect.options[courseSelect.selectedIndex];
            if (!selectedOption || !courseSelect.value) {
                waitlistCard.classList.add('d-none');
                waitlistCheckbox.checked = false;
                return;
            }

            var openRoomsCount = parseInt(selectedOption.getAttribute('data-open-rooms') || '0', 10);

            if (openRoomsCount === 0) {
                waitlistCard.classList.remove('d-none');
                waitlistCheckbox.checked = true;
            } else {
                waitlistCard.classList.add('d-none');
                waitlistCheckbox.checked = false;
            }
        }

        if (courseSelect && waitlistCard) {
            courseSelect.addEventListener('change', updateWaitlistVisibility);
            if (window.jQuery) {
                window.jQuery(courseSelect).on('change', updateWaitlistVisibility);
            }
            if (courseSelect.value) {
                updateWaitlistVisibility();
            }
        }
    }

    if (!window.__cfEnrollmentModuleBound) {
        window.__cfEnrollmentModuleBound = true;
        window.addEventListener('cf:page-loaded', initEnrollmentForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEnrollmentForm);
    } else {
        initEnrollmentForm();
    }
})();

