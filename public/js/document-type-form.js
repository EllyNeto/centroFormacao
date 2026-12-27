/**
 * Script de Sincronização do Tipo de Documento de Identificação (`document-type-form.js`)
 * Utilizado nos formulários de Inscrições e Formadores para actualizar dinamicamente
 * o placeholder do número do documento conforme o tipo seleccionado.
 */
(function () {
    'use strict';

    function initDocumentTypeForm() {
        var typeSelect = document.getElementById('document_type');
        var numberInput = document.getElementById('number_of_identify');

        if (!typeSelect || !numberInput) {
            return;
        }

        if (typeSelect.dataset.cfDocTypeBound === '1') {
            return;
        }
        typeSelect.dataset.cfDocTypeBound = '1';

        var placeholders = {
            bi: 'Ex.: 007654321LA045',
            passaporte: 'Ex.: N1234567',
            cartao_residencia: 'Ex.: CR00123456',
            cedula_pessoal: 'Ex.: CP123456/2024',
            carta_conducao: 'Ex.: CC12345678'
        };

        function syncPlaceholder() {
            numberInput.placeholder = placeholders[typeSelect.value] || placeholders.bi;
        }

        typeSelect.addEventListener('change', syncPlaceholder);
        syncPlaceholder();
    }

    if (!window.__cfDocumentTypeModuleBound) {
        window.__cfDocumentTypeModuleBound = true;
        window.addEventListener('cf:page-loaded', initDocumentTypeForm);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDocumentTypeForm);
    } else {
        initDocumentTypeForm();
    }
})();
