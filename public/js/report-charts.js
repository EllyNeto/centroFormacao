/**
 * Script Externo de Gráficos de Relatórios e Barras de Progresso (public/js/report-charts.js)
 * Centro de Formação Profissional — Compatível com Chart.js v3.8.0
 *
 * Responsabilidades:
 * 1. Inicializar o gráfico de barras comparativo de adesão aos cursos
 *    (Inscrições vs. Matrículas Confirmadas vs. Pendentes) a partir de `#courseAdoptionChartData`,
 *    com suporte reactivo ao Modo Claro e Modo Escuro;
 * 2. Aplicar larguras dinâmicas nas barras de progresso com `data-progress` para eliminar
 *    qualquer atributo `style="width: ...%"` nos ficheiros Blade.
 */

(function () {
    'use strict';

    var courseAdoptionChartInstance = null;

    // Lê uma variável CSS do tema activo com valor de recurso caso não exista.
    function readCssVar(name, fallback) {
        try {
            var val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            return val || fallback;
        } catch (e) {
            return fallback;
        }
    }

    // Resolve a paleta de cores do gráfico de acordo com o tema claro ou escuro.
    function getThemeColors() {
        var isDark = document.body.getAttribute('data-theme-version') === 'dark';
        return {
            primary: isDark ? '#3B82F6' : readCssVar('--primary', '#1D4ED8'),
            emerald: readCssVar('--ac-emerald', '#16A34A'),
            amber: readCssVar('--ac-amber', '#F59E0B'),
            textColor: isDark ? '#cbd5e1' : '#475569',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)',
            tooltipBg: isDark ? '#0B1120' : '#0F172A'
        };
    }

    // Define a largura percentual das barras de progresso a partir de `data-progress` (evita CSS inline).
    function initDynamicProgressBars() {
        var bars = document.querySelectorAll('.progress-bar[data-progress]');
        bars.forEach(function (bar) {
            var pct = parseFloat(bar.getAttribute('data-progress')) || 0;
            var clamped = Math.max(0, Math.min(100, pct));
            bar.style.width = clamped + '%';
        });
    }

    // Constrói ou recria o gráfico comparativo de adesão por curso com Chart.js.
    function initCourseAdoptionChart() {
        var dataEl = document.getElementById('courseAdoptionChartData');
        var canvas = document.getElementById('courseAdoptionBarChart');

        if (!dataEl || !canvas || typeof Chart === 'undefined') {
            return;
        }

        var chartData;
        try {
            chartData = JSON.parse(dataEl.getAttribute('data-chart') || '{}');
        } catch (e) {
            return;
        }

        if (courseAdoptionChartInstance) {
            courseAdoptionChartInstance.destroy();
        }

        var colors = getThemeColors();

        courseAdoptionChartInstance = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: chartData.courseLabels || [],
                datasets: [
                    {
                        label: 'Inscrições',
                        backgroundColor: colors.primary,
                        borderColor: colors.primary,
                        borderWidth: 1,
                        borderRadius: 6,
                        data: chartData.courseEnrollments || []
                    },
                    {
                        label: 'Matrículas Confirmadas',
                        backgroundColor: colors.emerald,
                        borderColor: colors.emerald,
                        borderWidth: 1,
                        borderRadius: 6,
                        data: chartData.courseConfirmed || []
                    },
                    {
                        label: 'Pendentes de Pagamento',
                        backgroundColor: colors.amber,
                        borderColor: colors.amber,
                        borderWidth: 1,
                        borderRadius: 6,
                        data: chartData.coursePending || []
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ? 0 : 750,
                    easing: 'easeOutQuart'
                },
                plugins: {
                    legend: {
                        labels: {
                            color: colors.textColor
                        }
                    },
                    tooltip: {
                        backgroundColor: colors.tooltipBg,
                        cornerRadius: 8
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: colors.textColor
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: colors.gridColor
                        },
                        ticks: {
                            precision: 0,
                            stepSize: 1,
                            color: colors.textColor
                        }
                    }
                }
            }
        });
    }

    function bootstrapReportCharts() {
        initDynamicProgressBars();
        initCourseAdoptionChart();
    }

    if (!window.__cfReportChartsBound) {
        window.__cfReportChartsBound = true;

        window.addEventListener('cf:page-loaded', bootstrapReportCharts);

        window.addEventListener('cf:theme-changed', function () {
            setTimeout(initCourseAdoptionChart, 30);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrapReportCharts);
    } else {
        bootstrapReportCharts();
    }
})();
