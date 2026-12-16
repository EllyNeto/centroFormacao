/**
 * Script Externo de Suporte: Módulo de Pagamentos e Recibos (public/js/payment-form.js)
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Fornecer pesquisa instantânea de candidatos (nome, BI, código, contacto, email ou curso)
 *    idêntica à do formulário de Matrícula, sem dependência do Select2;
 * 2. Preencher automaticamente o saldo da propina, exigir descrição em taxas adicionais,
 *    gerar referências e evitar dupla submissão.
 */

(function () {
    'use strict';

    var MAX_VISIBLE_RESULTS = 25;
    var TYPE_TUITION = 'Propina do Curso';
    var TYPE_OTHER = 'Outro / Valor Adicional';

    // Remove acentos e normaliza o texto para pesquisa tolerante.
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

    function initPaymentForm() {
        var form = document.querySelector('form[data-payment-form="1"]');
        if (!form || form.dataset.cfPaymentBound === '1') {
            return;
        }
        form.dataset.cfPaymentBound = '1';

        var dataEl = form.querySelector('#paymentEnrollmentsData');
        var searchBox = form.querySelector('[data-candidate-search-box]');
        var searchInput = form.querySelector('#candidate_search');
        var clearBtn = form.querySelector('#candidate_search_clear');
        var resultsDropdown = form.querySelector('#candidate_search_results');
        var enrollmentIdInput = form.querySelector('#enrollment_id');
        var registrationIdInput = form.querySelector('#registration_id');

        var paymentTypeSelect = form.querySelector('#payment_type');
        var descriptionInput = form.querySelector('#description');
        var descriptionRequiredMark = form.querySelector('#descriptionRequiredMark');
        var amountInput = form.querySelector('#amount');
        var btnFillBalance = form.querySelector('#btnFillBalance');

        var btnGenerateRef = form.querySelector('#btnGenerateReference');
        var referenceInput = form.querySelector('#reference');

        if (!searchInput || !resultsDropdown || !enrollmentIdInput) {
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

        var hasOldAmount = form.getAttribute('data-has-old-amount') === '1';
        var hasOldRegistration = form.getAttribute('data-has-old-registration') === '1';
        var activeCandidate = null;
        var currentMatches = [];
        var focusedIndex = -1;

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

        function isTuitionSelected() {
            return !paymentTypeSelect || paymentTypeSelect.value === TYPE_TUITION;
        }

        // Exige descrição apenas quando a categoria seleccionada for "Outro / Valor Adicional".
        function syncDescriptionRequirement() {
            if (!paymentTypeSelect || !descriptionInput) {
                return;
            }
            var isOther = paymentTypeSelect.value === TYPE_OTHER;
            descriptionInput.required = isOther;
            if (descriptionRequiredMark) {
                descriptionRequiredMark.classList.toggle('d-none', !isOther);
            }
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

            if (registrationIdInput && !options.preserveRegistration) {
                registrationIdInput.value = candidate.registration_id ? String(candidate.registration_id) : '';
            }

            if (amountInput) {
                var balance = parseFloat(candidate.balance) || 0;
                if (isTuitionSelected() && (!options.preserveAmount && (options.autofillAmount || !amountInput.value))) {
                    amountInput.value = balance > 0 ? balance.toFixed(2) : '';
                }
                amountInput.removeAttribute('max');
            }

            updateClearVisibility();
            closeDropdown();
        }

        function clearCandidate(clearSearchText) {
            activeCandidate = null;
            enrollmentIdInput.value = '';
            if (registrationIdInput) {
                registrationIdInput.value = '';
            }
            if (clearSearchText) {
                searchInput.value = '';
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
                        applyCandidate(candidate, {
                            autofillAmount: true,
                            preserveAmount: false,
                            preserveRegistration: false
                        });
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
                        applyCandidate(currentMatches[indexToPick], {
                            autofillAmount: true,
                            preserveAmount: false,
                            preserveRegistration: false
                        });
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

        if (paymentTypeSelect) {
            paymentTypeSelect.addEventListener('change', syncDescriptionRequirement);
        }

        if (btnFillBalance && amountInput) {
            btnFillBalance.addEventListener('click', function () {
                var balance = activeCandidate ? (parseFloat(activeCandidate.balance) || 0) : 0;
                if (balance > 0) {
                    amountInput.value = balance.toFixed(2);
                }
            });
        }

        if (btnGenerateRef && referenceInput) {
            btnGenerateRef.addEventListener('click', function () {
                var dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
                var randomNum = Math.floor(1000 + Math.random() * 9000);
                referenceInput.value = 'REC-' + dateStr + '-' + randomNum;
            });
        }

        // Fecha o dropdown ao clicar fora da caixa de pesquisa
        form._closeCandidateSearchDropdown = closeDropdown;
        form._candidateSearchBox = searchBox;

        syncDescriptionRequirement();

        // Hidrata o candidato inicial (via ?enrollment_id=, ?registration_id= ou old())
        var initialCandidate = findCandidateById(enrollmentIdInput.value);
        if (initialCandidate) {
            applyCandidate(initialCandidate, {
                autofillAmount: false,
                preserveAmount: hasOldAmount,
                preserveRegistration: hasOldRegistration
            });
        } else {
            updateClearVisibility();
        }
    }

    // Bloqueia cliques duplicados no botão de submissão após validação nativa do formulário.
    function initAntiDoubleSubmit() {
        var forms = document.querySelectorAll('form');
        forms.forEach(function (form) {
            if (form.dataset.cfDoubleSubmitBound === '1') {
                return;
            }
            form.dataset.cfDoubleSubmitBound = '1';
            form.addEventListener('submit', function () {
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }
                var submitBtn = form.querySelector('button[type="submit"][id^="btnSubmit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> A processar...';
                }
            });
        });
    }

    function bootstrapPaymentModule() {
        initPaymentForm();
        initAntiDoubleSubmit();
    }

    if (!window.__cfPaymentModuleBound) {
        window.__cfPaymentModuleBound = true;
        window.addEventListener('cf:page-loaded', bootstrapPaymentModule);
        document.addEventListener('click', function (e) {
            var form = document.querySelector('form[data-payment-form="1"]');
            if (form && form._candidateSearchBox && !form._candidateSearchBox.contains(e.target)) {
                if (typeof form._closeCandidateSearchDropdown === 'function') {
                    form._closeCandidateSearchDropdown();
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrapPaymentModule);
    } else {
        bootstrapPaymentModule();
    }
})();
