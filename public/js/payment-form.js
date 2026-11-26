/**
 * Script Externo de Suporte: Módulo de Pagamentos (public/js/payment-form.js)
 * Centro de Formação Profissional
 *
 * Responsabilidades:
 * 1. Actualizar em tempo real o cartão lateral de resumo financeiro ao escolher um candidato;
 * 2. Preencher automaticamente o campo de montante com o saldo em dívida (suportando também valores parciais);
 * 3. Sincronizar o campo oculto `registration_id` com a matrícula activa/pendente do candidato;
 * 4. Gerar referências de pagamento (`REC-AAAAMMDD-XXXX`) com um clique;
 * 5. Prevenir submissão dupla acidental (anti double-submit);
 * 6. Mostrar/ocultar o campo de motivo de anulação ao mudar o estado para `Anulado` na edição.
 */

(function () {
    'use strict';

    /**
     * Formata um número para apresentação monetária angolana (ex: 45.000,00 Kz).
     *
     * @param {number|string} value
     * @returns {string}
     */
    function formatKz(value) {
        var num = parseFloat(value) || 0;
        return num.toLocaleString('pt-PT', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' Kz';
    }

    /**
     * Inicializa toda a interactividade do formulário de criação de pagamentos.
     */
    function initPaymentForm() {
        var enrollmentSelect = document.getElementById('enrollment_id');
        var amountInput = document.getElementById('amount');
        var registrationIdInput = document.getElementById('registration_id');
        var btnFillBalance = document.getElementById('btnFillBalance');
        var previewBox = document.getElementById('candidatePreviewBox');
        var previewPlaceholder = document.getElementById('candidatePreviewPlaceholder');
        var previewContent = document.getElementById('candidatePreviewContent');

        // Elementos do painel lateral de pré-visualização financeira
        var previewName = document.getElementById('previewCandidateName');
        var previewBi = document.getElementById('previewCandidateBi');
        var previewPhone = document.getElementById('previewCandidatePhone');
        var previewCourse = document.getElementById('previewCourseName');
        var previewRegistrationLabel = document.getElementById('previewRegistrationLabel');
        var previewCoursePrice = document.getElementById('previewCoursePrice');
        var previewTotalPaid = document.getElementById('previewTotalPaid');
        var previewBalance = document.getElementById('previewBalance');
        var previewAvatar = document.getElementById('previewCandidateAvatar');
        var previewAvatarIcon = document.getElementById('previewCandidateAvatarIcon');

        // Controlos de geração automática da referência
        var btnGenerateRef = document.getElementById('btnGenerateReference');
        var referenceInput = document.getElementById('reference');

        // Executa apenas no formulário de criação de pagamentos (evita conflito com #enrollment_id das matrículas).
        if (!enrollmentSelect || !previewBox || enrollmentSelect.dataset.cfPaymentBound === '1') {
            return;
        }
        enrollmentSelect.dataset.cfPaymentBound = '1';

        /**
         * Lê o saldo em dívida (`data-balance`) da opção de candidato actualmente seleccionada.
         */
        function getSelectedBalance() {
            var selectedOption = enrollmentSelect.options[enrollmentSelect.selectedIndex];
            if (!selectedOption || !selectedOption.value) {
                return 0;
            }
            return parseFloat(selectedOption.getAttribute('data-balance')) || 0;
        }

        /**
         * Actualiza o cartão de resumo financeiro e, quando indicado, pré-preenche o montante.
         *
         * @param {boolean} shouldAutofillAmount Define se substitui o valor actual do input de montante.
         */
        function updateCandidatePreview(shouldAutofillAmount) {
            var selectedOption = enrollmentSelect.options[enrollmentSelect.selectedIndex];

            // Quando nenhum candidato está seleccionado, repõe o estado inicial do cartão.
            if (!selectedOption || !selectedOption.value) {
                if (previewPlaceholder) previewPlaceholder.classList.remove('d-none');
                if (previewContent) previewContent.classList.add('d-none');
                if (previewBox) previewBox.classList.remove('is-active');
                if (registrationIdInput) registrationIdInput.value = '';
                return;
            }

            // Lê todos os metadados injectados pelo Blade nos atributos data-* da <option>.
            var name = selectedOption.getAttribute('data-name') || '';
            var bi = selectedOption.getAttribute('data-bi') || '';
            var phone = selectedOption.getAttribute('data-phone') || '';
            var course = selectedOption.getAttribute('data-course') || 'Não atribuído';
            var courseValue = parseFloat(selectedOption.getAttribute('data-course-value')) || 0;
            var paid = parseFloat(selectedOption.getAttribute('data-paid')) || 0;
            var balance = parseFloat(selectedOption.getAttribute('data-balance')) || 0;
            var regId = selectedOption.getAttribute('data-registration-id') || '';
            var regLabel = selectedOption.getAttribute('data-registration-label') || 'Sem matrícula associada';
            var image = selectedOption.getAttribute('data-image') || '';

            if (previewName) previewName.textContent = name;
            if (previewBi) previewBi.textContent = bi;
            if (previewPhone) previewPhone.textContent = phone;
            if (previewCourse) previewCourse.textContent = course;
            if (previewRegistrationLabel) previewRegistrationLabel.textContent = regLabel;
            if (previewCoursePrice) previewCoursePrice.textContent = formatKz(courseValue);
            if (previewTotalPaid) previewTotalPaid.textContent = formatKz(paid);
            if (previewBalance) previewBalance.textContent = formatKz(balance);
            if (registrationIdInput) registrationIdInput.value = regId;

            if (previewAvatar && previewAvatarIcon) {
                if (image) {
                    previewAvatar.src = image;
                    previewAvatar.classList.remove('d-none');
                    previewAvatarIcon.classList.add('d-none');
                } else {
                    previewAvatar.classList.add('d-none');
                    previewAvatarIcon.classList.remove('d-none');
                }
            }

            if (previewPlaceholder) previewPlaceholder.classList.add('d-none');
            if (previewContent) previewContent.classList.remove('d-none');
            if (previewBox) previewBox.classList.add('is-active');

            // Preenche o montante sugerido com o saldo restante e define o atributo max no campo.
            if (amountInput && (shouldAutofillAmount || !amountInput.value)) {
                amountInput.value = balance > 0 ? balance.toFixed(2) : '';
            }
            if (amountInput) {
                if (balance > 0) {
                    amountInput.max = balance.toFixed(2);
                } else {
                    amountInput.removeAttribute('max');
                }
            }
        }

        enrollmentSelect.addEventListener('change', function () {
            updateCandidatePreview(true);
        });

        /**
         * Normaliza texto removendo acentos para pesquisa insensível a diacríticos.
         */
        function normalizeSearchText(str) {
            return String(str || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .trim();
        }

        // Suporte completo ao plugin Select2 (pesquisa acento-insensível por Nome, BI, Telefone, Código e Curso).
        if (window.jQuery) {
            var $enrollmentSelect = window.jQuery(enrollmentSelect);
            if (window.jQuery.fn.select2) {
                if ($enrollmentSelect.data('select2')) {
                    $enrollmentSelect.select2('destroy');
                }
                $enrollmentSelect.select2({
                    placeholder: 'Pesquisar aluno por nome, BI, telefone ou curso...',
                    allowClear: true,
                    width: '100%',
                    minimumResultsForSearch: 0,
                    language: {
                        noResults: function () {
                            return 'Nenhum formando encontrado';
                        },
                        searching: function () {
                            return 'A pesquisar...';
                        }
                    },
                    matcher: function (params, data) {
                        if (!params.term || !params.term.trim()) {
                            return data;
                        }
                        if (!data.element) {
                            return null;
                        }
                        var el = data.element;
                        var haystack = normalizeSearchText([
                            data.text,
                            el.getAttribute('data-name'),
                            el.getAttribute('data-bi'),
                            el.getAttribute('data-phone'),
                            el.getAttribute('data-course')
                        ].join(' '));
                        var terms = normalizeSearchText(params.term).split(/\s+/);
                        for (var i = 0; i < terms.length; i++) {
                            if (terms[i] && haystack.indexOf(terms[i]) === -1) {
                                return null;
                            }
                        }
                        return data;
                    }
                });

                // Corrige o foco automático no campo de pesquisa (bug conhecido Select2 4.0.x + jQuery 3.6+).
                $enrollmentSelect.off('select2:open.cfFocus').on('select2:open.cfFocus', function () {
                    setTimeout(function () {
                        var searchField = document.querySelector('.select2-container--open .select2-search__field');
                        if (searchField) {
                            searchField.focus();
                        }
                    }, 0);
                });
            }
            $enrollmentSelect.off('change.cfPay select2:select.cfPay select2:clear.cfPay').on('change.cfPay select2:select.cfPay select2:clear.cfPay', function () {
                updateCandidatePreview(true);
            });
        }

        // Botão de atalho "Preencher Saldo" para repor rapidamente o valor total em dívida.
        if (btnFillBalance && amountInput) {
            btnFillBalance.addEventListener('click', function () {
                var balance = getSelectedBalance();
                if (balance > 0) {
                    amountInput.value = balance.toFixed(2);
                }
            });
        }

        // Gera uma referência aleatória formatada (ex: REC-20261123-4821).
        if (btnGenerateRef && referenceInput) {
            btnGenerateRef.addEventListener('click', function () {
                var dateStr = new Date().toISOString().slice(0, 10).replace(/-/g, '');
                var randomNum = Math.floor(1000 + Math.random() * 9000);
                referenceInput.value = 'REC-' + dateStr + '-' + randomNum;
            });
        }

        // Executa na carga inicial caso o candidato já venha pré-seleccionado via query string.
        updateCandidatePreview(false);
    }

    /**
     * Desactiva o botão de submissão após o primeiro clique para evitar lançamentos duplicados.
     */
    function initAntiDoubleSubmit() {
        var forms = document.querySelectorAll('form');
        forms.forEach(function (form) {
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

    /**
     * Associa o botão de impressão directa nos detalhes do recibo (quando presente).
     */
    function initReceiptActions() {
        var btnPrint = document.getElementById('btnPrintReceipt');
        if (btnPrint) {
            btnPrint.addEventListener('click', function (e) {
                e.preventDefault();
                window.print();
            });
        }
    }

    function bootstrapPaymentModule() {
        initPaymentForm();
        initAntiDoubleSubmit();
        initReceiptActions();
    }

    if (!window.__cfPaymentModuleBound) {
        window.__cfPaymentModuleBound = true;
        window.addEventListener('cf:page-loaded', bootstrapPaymentModule);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrapPaymentModule);
    } else {
        bootstrapPaymentModule();
    }
})();
