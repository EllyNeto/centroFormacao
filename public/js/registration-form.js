/**
 * Script Externo de Suporte: Formulários de Matrícula (public/js/registration-form.js)
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Fornecer pesquisa instantânea de candidatos (nome, BI, código, contacto, email ou curso)
 *    sem dependência do Select2;
 * 2. Ao seleccionar um candidato, preencher automaticamente os dados da inscrição,
 *    filtrar e seleccionar a turma compatível (priorizando curso e turno) e sugerir o
 *    estado da matrícula consoante a situação financeira confirmada.
 */

(function () {
    'use strict';

    var MAX_VISIBLE_RESULTS = 25;

    function normalizeText(value) {
        return String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function formatCandidateLabel(candidate) {
        return candidate.name;
    }

    function initRegistrationForm() {
        var form = document.querySelector('form[data-registration-form="1"]');
        if (!form || form.dataset.cfRegistrationBound === '1') {
            return;
        }
        form.dataset.cfRegistrationBound = '1';

        var dataEl = form.querySelector('#registrationEnrollmentsData');
        var searchBox = form.querySelector('[data-candidate-search-box]');
        var searchInput = form.querySelector('#candidate_search');
        var clearBtn = form.querySelector('#candidate_search_clear');
        var resultsDropdown = form.querySelector('#candidate_search_results');
        var enrollmentIdInput = form.querySelector('#enrollment_id');

        var nameField = form.querySelector('#reg_candidate_name');
        var biField = form.querySelector('#reg_candidate_bi');
        var phoneField = form.querySelector('#reg_candidate_phone');
        var courseField = form.querySelector('#reg_candidate_course');
        var shiftField = form.querySelector('#reg_candidate_shift');
        var paymentField = form.querySelector('#reg_candidate_payment');

        var roomSelect = form.querySelector('#room_id');
        var statusSelect = form.querySelector('#status');
        var academicYearInput = form.querySelector('#academic_year');
        var noRoomAlert = form.querySelector('#noRoomForCourseAlert');

        if (!searchInput || !resultsDropdown || !enrollmentIdInput || !roomSelect) {
            return;
        }

        var enrollments = [];
        try {
            enrollments = JSON.parse((dataEl && dataEl.getAttribute('data-enrollments')) || '[]');
        } catch (err) {
            enrollments = [];
        }

        enrollments.forEach(function (item) {
            item._searchText = normalizeText([
                item.code,
                item.name,
                item.bi,
                item.phone,
                item.email,
                item.course_name,
                item.shift
            ].join(' '));
        });

        var hasOldRoom = form.getAttribute('data-has-old-room') === '1';
        var hasOldStatus = form.getAttribute('data-has-old-status') === '1';
        var activeCandidate = null;
        var currentMatches = [];
        var focusedIndex = -1;

        function setFieldValue(input, value) {
            if (input) {
                input.value = value || '';
            }
        }

        function findCandidateById(id) {
            var numericId = parseInt(id, 10);
            if (!numericId) {
                return null;
            }
            for (var i = 0; i < enrollments.length; i++) {
                if (parseInt(enrollments[i].id, 10) === numericId) {
                    return enrollments[i];
                }
            }
            return null;
        }

        function syncRoomsForCandidate(candidate, autoSelectRoom) {
            var courseId = candidate && candidate.course_id ? String(candidate.course_id) : '';
            var preferredShift = candidate && candidate.shift ? normalizeText(candidate.shift) : '';
            var placeholderOption = roomSelect.querySelector('option[value=""]');
            var matchingRoomsCount = 0;
            var bestShiftOption = null;
            var firstAvailableOption = null;

            roomSelect.querySelectorAll('option').forEach(function (option) {
                var optionCourseId = option.getAttribute('data-course-id');
                if (!optionCourseId) {
                    option.style.display = '';
                    option.disabled = false;
                    return;
                }

                var isFull = option.getAttribute('data-full') === '1';

                if (!courseId || optionCourseId === courseId) {
                    option.style.display = '';
                    matchingRoomsCount++;
                    option.disabled = isFull;

                    if (!isFull && courseId) {
                        if (!firstAvailableOption) {
                            firstAvailableOption = option;
                        }
                        var optionShift = normalizeText(option.getAttribute('data-shift'));
                        if (!bestShiftOption && preferredShift && optionShift === preferredShift) {
                            bestShiftOption = option;
                        }
                    }
                } else {
                    option.style.display = 'none';
                    option.disabled = true;
                    if (option.selected) {
                        roomSelect.value = '';
                    }
                }
            });

            if (autoSelectRoom && courseId) {
                var chosenOption = bestShiftOption || firstAvailableOption;
                roomSelect.value = chosenOption ? chosenOption.value : '';
            }

            var hasNoMatchingRoom = matchingRoomsCount === 0 && (courseId !== '' || roomSelect.options.length <= 1);
            if (placeholderOption) {
                placeholderOption.textContent = '';
            }
            if (noRoomAlert) {
                if (hasNoMatchingRoom && courseId !== '') {
                    noRoomAlert.classList.remove('d-none');
                } else {
                    noRoomAlert.classList.add('d-none');
                }
            }
        }

        function fillCandidateFields(candidate) {
            setFieldValue(nameField, candidate ? candidate.name : '');
            setFieldValue(biField, candidate ? candidate.bi : '');
            setFieldValue(phoneField, candidate ? candidate.phone : '');
            setFieldValue(courseField, candidate ? candidate.course_name : '');
            setFieldValue(shiftField, candidate ? candidate.shift : '');
            setFieldValue(paymentField, candidate ? candidate.payment_label : '');
        }

        function updateClearVisibility() {
            if (!clearBtn) {
                return;
            }
            if (searchInput.value.trim() !== '' || enrollmentIdInput.value !== '') {
                clearBtn.classList.remove('d-none');
            } else {
                clearBtn.classList.add('d-none');
            }
        }

        function closeDropdown() {
            resultsDropdown.classList.remove('is-open');
            searchInput.setAttribute('aria-expanded', 'false');
            focusedIndex = -1;
        }

        function applyCandidate(candidate, options) {
            options = options || {};
            activeCandidate = candidate;
            enrollmentIdInput.value = String(candidate.id);
            searchInput.value = formatCandidateLabel(candidate);
            fillCandidateFields(candidate);
            updateClearVisibility();

            // Garante preenchimento do ano lectivo caso esteja vazio
            if (academicYearInput && academicYearInput.value.trim() === '') {
                academicYearInput.value = String(new Date().getFullYear());
            }

            // Filtra e preenche automaticamente a turma compatível (salvo quando preservado)
            var shouldAutoSelectRoom = !options.preserveRoom;
            syncRoomsForCandidate(candidate, shouldAutoSelectRoom);

            // Ajusta automaticamente o estado da matrícula conforme pagamento confirmado
            if (statusSelect && !options.preserveStatus) {
                statusSelect.value = candidate.is_paid ? 'Activo' : 'Desactivado';
            }

            closeDropdown();
        }

        function clearCandidate(clearSearchText) {
            activeCandidate = null;
            enrollmentIdInput.value = '';
            if (clearSearchText) {
                searchInput.value = '';
            }
            fillCandidateFields(null);
            syncRoomsForCandidate(null, false);
            if (clearSearchText) {
                roomSelect.value = '';
            }
            updateClearVisibility();
        }

        function filterCandidates(query) {
            var normalizedQuery = normalizeText(query);
            if (!normalizedQuery) {
                return enrollments.slice(0, MAX_VISIBLE_RESULTS);
            }

            var tokens = normalizedQuery.split(/\s+/).filter(Boolean);
            var matched = [];
            for (var i = 0; i < enrollments.length; i++) {
                var item = enrollments[i];
                var allMatch = true;
                for (var t = 0; t < tokens.length; t++) {
                    if (item._searchText.indexOf(tokens[t]) === -1) {
                        allMatch = false;
                        break;
                    }
                }
                if (allMatch) {
                    matched.push(item);
                    if (matched.length >= MAX_VISIBLE_RESULTS) {
                        break;
                    }
                }
            }
            return matched;
        }

        function updateFocusedItem(nextIndex) {
            var buttons = resultsDropdown.querySelectorAll('.cf-reg-search-item');
            buttons.forEach(function (btn) {
                btn.classList.remove('is-focused');
                btn.setAttribute('aria-selected', 'false');
            });

            if (buttons.length === 0) {
                focusedIndex = -1;
                return;
            }

            focusedIndex = Math.max(0, Math.min(nextIndex, buttons.length - 1));
            var target = buttons[focusedIndex];
            target.classList.add('is-focused');
            target.setAttribute('aria-selected', 'true');
            target.scrollIntoView({ block: 'nearest' });
        }

        function renderResults(query) {
            currentMatches = filterCandidates(query);
            resultsDropdown.textContent = '';
            focusedIndex = -1;

            if (currentMatches.length === 0) {
                var emptyEl = document.createElement('div');
                emptyEl.className = 'cf-reg-search-empty';
                emptyEl.textContent = enrollments.length === 0
                    ? 'Nenhuma inscrição registada.'
                    : 'Nenhum candidato encontrado para esta pesquisa.';
                resultsDropdown.appendChild(emptyEl);
            } else {
                currentMatches.forEach(function (candidate) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'cf-reg-search-item';
                    btn.setAttribute('role', 'option');
                    btn.setAttribute('aria-selected', 'false');

                    var titleEl = document.createElement('span');
                    titleEl.className = 'cf-reg-search-item-title';
                    titleEl.textContent = candidate.name;

                    btn.appendChild(titleEl);

                    btn.addEventListener('mousedown', function (e) {
                        // Impede perda de foco antes de aplicar a selecção
                        e.preventDefault();
                        applyCandidate(candidate, { preserveRoom: false, preserveStatus: false });
                    });

                    resultsDropdown.appendChild(btn);
                });
            }

            resultsDropdown.classList.add('is-open');
            searchInput.setAttribute('aria-expanded', 'true');
        }

        searchInput.addEventListener('focus', function () {
            // Ao focar num candidato já seleccionado, mostra a lista completa para facilitar troca rápida
            var queryForList = activeCandidate && searchInput.value === formatCandidateLabel(activeCandidate)
                ? ''
                : searchInput.value;
            renderResults(queryForList);
        });

        searchInput.addEventListener('input', function () {
            if (activeCandidate && searchInput.value !== formatCandidateLabel(activeCandidate)) {
                clearCandidate(false);
            }
            updateClearVisibility();
            renderResults(searchInput.value);
        });

        searchInput.addEventListener('keydown', function (e) {
            var isOpen = resultsDropdown.classList.contains('is-open');

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen) {
                    renderResults(searchInput.value);
                }
                updateFocusedItem(focusedIndex + 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (!isOpen) {
                    renderResults(searchInput.value);
                }
                updateFocusedItem(focusedIndex <= 0 ? 0 : focusedIndex - 1);
            } else if (e.key === 'Enter') {
                if (isOpen && currentMatches.length > 0) {
                    e.preventDefault();
                    var indexToPick = focusedIndex >= 0 ? focusedIndex : (currentMatches.length === 1 ? 0 : -1);
                    if (indexToPick >= 0 && currentMatches[indexToPick]) {
                        applyCandidate(currentMatches[indexToPick], { preserveRoom: false, preserveStatus: false });
                    }
                }
            } else if (e.key === 'Escape') {
                if (isOpen) {
                    e.preventDefault();
                    closeDropdown();
                }
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                clearCandidate(true);
                searchInput.focus();
                renderResults('');
            });
        }

        // Fecha o dropdown ao clicar fora da caixa de pesquisa
        form._closeCandidateSearchDropdown = closeDropdown;
        form._candidateSearchBox = searchBox;

        // Hidrata o candidato inicial (via ?enrollment_id=, old() ou modo de edição)
        var initialCandidate = findCandidateById(enrollmentIdInput.value);
        if (initialCandidate) {
            applyCandidate(initialCandidate, {
                preserveRoom: hasOldRoom,
                preserveStatus: hasOldStatus
            });
        } else {
            syncRoomsForCandidate(null, false);
            updateClearVisibility();
        }
    }

    if (!window.__cfRegistrationModuleBound) {
        window.__cfRegistrationModuleBound = true;
        window.addEventListener('cf:page-loaded', initRegistrationForm);
        document.addEventListener('click', function (e) {
            var form = document.querySelector('form[data-registration-form="1"]');
            if (form && form._candidateSearchBox && !form._candidateSearchBox.contains(e.target)) {
                if (typeof form._closeCandidateSearchDropdown === 'function') {
                    form._closeCandidateSearchDropdown();
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initRegistrationForm);
    } else {
        initRegistrationForm();
    }
})();
