/**
 * Script Externo de Suporte: Módulo de Pagamentos, Saldos e Recibos (public/js/payment-form.js)
 * Centro de Formação Profissional
 */

(function () {
    'use strict';

    var TYPE_TUITION = 'Propina do Curso';
    var TYPE_OTHER = 'Outro / Valor Adicional';

    // Formata um valor numérico no padrão monetário angolano (ex.: 50 000,00 Kz).
    function formatKz(value) {
        var num = parseFloat(value) || 0;
        return num.toLocaleString('pt-PT', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' Kz';
    }

    // Converte para cêntimos inteiros para evitar imprecisões de ponto flutuante na simulação.
    function toCents(value) {
        var num = parseFloat(value);
        if (isNaN(num)) {
            return 0;
        }
        return Math.round(num * 100);
    }

    // Remove acentos e espaços para pesquisa tolerante no Select2.
    function normalizeSearchText(str) {
        return String(str || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function initPaymentForm() {
        var enrollmentSelect = document.getElementById('enrollment_id');
        var paymentTypeSelect = document.getElementById('payment_type');
        var descriptionInput = document.getElementById('description');
        var descriptionRequiredMark = document.getElementById('descriptionRequiredMark');
        var amountInput = document.getElementById('amount');
        var registrationIdInput = document.getElementById('registration_id');
        var btnFillBalance = document.getElementById('btnFillBalance');
        var previewBox = document.getElementById('candidatePreviewBox');
        var previewPlaceholder = document.getElementById('candidatePreviewPlaceholder');
        var previewContent = document.getElementById('candidatePreviewContent');

        var overpaymentBox = document.getElementById('overpaymentConfirmBox');
        var overpaymentCheckbox = document.getElementById('confirm_overpayment');
        var overpaymentExcessLabel = document.getElementById('overpaymentExcessLabel');

        // Painel lateral de conta corrente
        var previewName = document.getElementById('previewCandidateName');
        var previewBi = document.getElementById('previewCandidateBi');
        var previewPhone = document.getElementById('previewCandidatePhone');
        var previewCourse = document.getElementById('previewCourseName');
        var previewRegistrationLabel = document.getElementById('previewRegistrationLabel');
        var previewCoursePrice = document.getElementById('previewCoursePrice');
        var previewDiscountRow = document.getElementById('previewDiscountRow');
        var previewDiscount = document.getElementById('previewDiscount');
        var previewNetFee = document.getElementById('previewNetFee');
        var previewTotalPaid = document.getElementById('previewTotalPaid');
        var previewExtrasRow = document.getElementById('previewExtrasRow');
        var previewExtrasPaid = document.getElementById('previewExtrasPaid');
        var previewBalance = document.getElementById('previewBalance');
        var previewCreditRow = document.getElementById('previewCreditRow');
        var previewCredit = document.getElementById('previewCredit');
        var previewAvatar = document.getElementById('previewCandidateAvatar');
        var previewAvatarIcon = document.getElementById('previewCandidateAvatarIcon');

        // Simulação pós-lançamento
        var previewAfterBalance = document.getElementById('previewAfterBalance');
        var previewAfterCreditRow = document.getElementById('previewAfterCreditRow');
        var previewAfterCredit = document.getElementById('previewAfterCredit');
        var previewExtraNote = document.getElementById('previewExtraNote');

        var btnGenerateRef = document.getElementById('btnGenerateReference');
        var referenceInput = document.getElementById('reference');

        if (!enrollmentSelect || !previewBox || enrollmentSelect.dataset.cfPaymentBound === '1') {
            return;
        }
        enrollmentSelect.dataset.cfPaymentBound = '1';

        function getSelectedOption() {
            return enrollmentSelect.options[enrollmentSelect.selectedIndex] || null;
        }

        function getSelectedBalance() {
            var opt = getSelectedOption();
            if (!opt || !opt.value) {
                return 0;
            }
            return parseFloat(opt.getAttribute('data-balance')) || 0;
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

        // Recalcula o saldo pós-lançamento e exibe a confirmação de excedente (crédito) quando necessário.
        function updateSimulation() {
            var opt = getSelectedOption();
            if (!opt || !opt.value) {
                if (overpaymentBox) {
                    overpaymentBox.classList.add('d-none');
                }
                if (overpaymentCheckbox) {
                    overpaymentCheckbox.required = false;
                }
                return;
            }

            var balanceCents = toCents(opt.getAttribute('data-balance'));
            var existingCreditCents = toCents(opt.getAttribute('data-credit'));
            var enteredCents = toCents(amountInput ? amountInput.value : 0);
            var tuition = isTuitionSelected();

            var newBalanceCents = balanceCents;
            var newCreditCents = existingCreditCents;
            var excessCents = 0;

            if (tuition && enteredCents > 0) {
                if (enteredCents > balanceCents) {
                    excessCents = enteredCents - balanceCents;
                    newBalanceCents = 0;
                    newCreditCents = existingCreditCents + excessCents;
                } else {
                    newBalanceCents = balanceCents - enteredCents;
                }
            }

            if (previewAfterBalance) {
                previewAfterBalance.textContent = formatKz(newBalanceCents / 100);
                previewAfterBalance.className = newBalanceCents > 0 ? 'text-danger' : 'text-success';
            }

            if (previewAfterCreditRow && previewAfterCredit) {
                previewAfterCreditRow.classList.toggle('d-none', newCreditCents <= 0);
                previewAfterCredit.textContent = formatKz(newCreditCents / 100);
            }

            if (previewExtraNote) {
                previewExtraNote.classList.toggle('d-none', tuition);
            }

            if (overpaymentBox && overpaymentCheckbox) {
                var needsConfirm = tuition && excessCents > 0;
                overpaymentBox.classList.toggle('d-none', !needsConfirm);
                overpaymentCheckbox.required = needsConfirm;
                if (!needsConfirm) {
                    overpaymentCheckbox.checked = false;
                }
                if (overpaymentExcessLabel) {
                    overpaymentExcessLabel.textContent = formatKz(excessCents / 100);
                }
            }
        }

        // Actualiza o cartão lateral de conta corrente do candidato ao trocar de inscrição.
        function updateCandidatePreview(shouldAutofillAmount) {
            var selectedOption = getSelectedOption();

            if (!selectedOption || !selectedOption.value) {
                if (previewPlaceholder) previewPlaceholder.classList.remove('d-none');
                if (previewContent) previewContent.classList.add('d-none');
                if (previewBox) previewBox.classList.remove('is-active');
                if (registrationIdInput) registrationIdInput.value = '';
                updateSimulation();
                return;
            }

            var name = selectedOption.getAttribute('data-name') || '';
            var bi = selectedOption.getAttribute('data-bi') || '';
            var phone = selectedOption.getAttribute('data-phone') || '';
            var course = selectedOption.getAttribute('data-course') || 'Não atribuído';
            var courseValue = parseFloat(selectedOption.getAttribute('data-course-value')) || 0;
            var discount = parseFloat(selectedOption.getAttribute('data-discount')) || 0;
            var netFee = parseFloat(selectedOption.getAttribute('data-net-fee')) || courseValue;
            var paid = parseFloat(selectedOption.getAttribute('data-paid')) || 0;
            var extras = parseFloat(selectedOption.getAttribute('data-extras')) || 0;
            var balance = parseFloat(selectedOption.getAttribute('data-balance')) || 0;
            var credit = parseFloat(selectedOption.getAttribute('data-credit')) || 0;
            var regId = selectedOption.getAttribute('data-registration-id') || '';
            var regLabel = selectedOption.getAttribute('data-registration-label') || 'Sem matrícula associada';
            var image = selectedOption.getAttribute('data-image') || '';

            if (previewName) previewName.textContent = name;
            if (previewBi) previewBi.textContent = bi;
            if (previewPhone) previewPhone.textContent = phone;
            if (previewCourse) previewCourse.textContent = course;
            if (previewRegistrationLabel) previewRegistrationLabel.textContent = regLabel;
            if (previewCoursePrice) previewCoursePrice.textContent = formatKz(courseValue);
            if (previewDiscountRow && previewDiscount) {
                previewDiscountRow.classList.toggle('d-none', discount <= 0);
                previewDiscount.textContent = '- ' + formatKz(discount);
            }
            if (previewNetFee) previewNetFee.textContent = formatKz(netFee);
            if (previewTotalPaid) previewTotalPaid.textContent = formatKz(paid);
            if (previewExtrasRow && previewExtrasPaid) {
                previewExtrasRow.classList.toggle('d-none', extras <= 0);
                previewExtrasPaid.textContent = formatKz(extras);
            }
            if (previewBalance) {
                previewBalance.textContent = formatKz(balance);
                previewBalance.className = balance > 0 ? 'text-danger fs-5' : 'text-success fs-5';
            }
            if (previewCreditRow && previewCredit) {
                previewCreditRow.classList.toggle('d-none', credit <= 0);
                previewCredit.textContent = formatKz(credit);
            }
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

            if (amountInput && isTuitionSelected() && (shouldAutofillAmount || !amountInput.value)) {
                amountInput.value = balance > 0 ? balance.toFixed(2) : '';
            }
            if (amountInput) {
                amountInput.removeAttribute('max');
            }

            updateSimulation();
        }

        enrollmentSelect.addEventListener('change', function () {
            updateCandidatePreview(true);
        });

        if (paymentTypeSelect) {
            paymentTypeSelect.addEventListener('change', function () {
                syncDescriptionRequirement();
                updateSimulation();
            });
        }

        if (amountInput) {
            amountInput.addEventListener('input', updateSimulation);
            amountInput.addEventListener('change', updateSimulation);
        }

        // Suporte completo ao Select2 (pesquisa acento-insensível por Nome, BI, Telefone, Código e Curso).
        if (window.jQuery) {
            var $enrollmentSelect = window.jQuery(enrollmentSelect);
            if (window.jQuery.fn.select2) {
                if ($enrollmentSelect.data('select2')) {
                    $enrollmentSelect.select2('destroy');
                }
                $enrollmentSelect.select2({
                    placeholder: 'Pesquisar formando por nome, BI, telefone ou curso...',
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

        if (btnFillBalance && amountInput) {
            btnFillBalance.addEventListener('click', function () {
                var balance = getSelectedBalance();
                if (balance > 0) {
                    amountInput.value = balance.toFixed(2);
                    updateSimulation();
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

        syncDescriptionRequirement();
        updateCandidatePreview(false);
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
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrapPaymentModule);
    } else {
        bootstrapPaymentModule();
    }
})();
