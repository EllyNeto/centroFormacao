/**
 * Script para accionamento da impressão na página de Lista de Formandos
 * Ficheiro externo de JavaScript para desvincular scripts do Blade.
 */
document.addEventListener('DOMContentLoaded', function () {
    // Dispara a janela de impressão/PDF do navegador ao clicar no botão da lista nominal.
    const btnPrint = document.getElementById('btnPrintDocument');
    if (btnPrint) {
        btnPrint.addEventListener('click', function () {
            window.print();
        });
    }
});
