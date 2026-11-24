/**
 * Script Externo de Inicialização Analítica do Dashboard (public/js/dashboard-init.js)
 * Design System Academia SaaS — Compatível com Chart.js v3.8.0
 *
 * Responsabilidades:
 * 1. Renderizar o gráfico de linha/área roxo "Receita dos Últimos 6 Meses" com gradiente suave.
 * 2. Renderizar o gráfico circular "Distribuição por Curso" com paleta multicolorida Academia.
 * 3. Animar o anel SVG "Taxa de Ocupação das Salas" com transição fluida.
 * 4. Remover os esqueletos shimmer (.cf-chart-skeleton) após o desenho e reagir ao Modo Escuro.
 */
(function () {
    'use strict';

    var revenueChartInstance = null;
    var courseChartInstance = null;

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function getThemeColors() {
        var isDark = document.body.getAttribute('data-theme-version') === 'dark';
        return {
            textColor: isDark ? '#94A3B8' : '#64748B',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(30, 27, 75, 0.06)',
            tooltipBg: isDark ? '#0F172A' : '#1E1B4B',
            borderBg: isDark ? '#15192B' : '#FFFFFF',
            lineColor: isDark ? '#818CF8' : '#5B4CE6',
            pointBg: isDark ? '#15192B' : '#FFFFFF'
        };
    }

    function formatCompactKz(value) {
        var num = Number(value) || 0;
        if (num >= 1000000) {
            return (num / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
        }
        if (num >= 1000) {
            return Math.round(num / 1000) + 'k';
        }
        return String(num);
    }

    function markChartLoaded(canvas) {
        if (!canvas) {
            return;
        }
        var wrap = canvas.closest('[data-chart-wrap]');
        if (wrap) {
            wrap.classList.add('is-loaded');
        }
    }

    function animateOccupancyRings() {
        var rings = document.querySelectorAll('.cf-occupancy-ring[data-occupancy-pct]');
        var circumference = 2 * Math.PI * 48; // r = 48

        rings.forEach(function (ring) {
            var pct = parseFloat(ring.getAttribute('data-occupancy-pct')) || 0;
            var clamped = Math.max(0, Math.min(100, pct));
            var progressCircle = ring.querySelector('.cf-ring-progress');
            if (!progressCircle) {
                return;
            }
            var offset = circumference - (clamped / 100) * circumference;

            requestAnimationFrame(function () {
                progressCircle.style.strokeDasharray = circumference.toFixed(2);
                progressCircle.style.strokeDashoffset = offset.toFixed(2);
            });
        });
    }

    function initDashboardCharts() {
        var dataEl = document.getElementById('dashboardAnalyticsData');
        if (!dataEl || typeof Chart === 'undefined') {
            return;
        }

        var rawData = dataEl.getAttribute('data-chart');
        if (!rawData) {
            return;
        }

        var chartData;
        try {
            chartData = JSON.parse(rawData);
        } catch (e) {
            return;
        }

        var colors = getThemeColors();
        var isMobile = window.innerWidth < 576;
        var animDuration = prefersReducedMotion() ? 0 : 850;

        // 1. Gráfico de Área Roxo: Receita dos Últimos 6 Meses
        var ctxMain = document.getElementById('enrollmentRevenueChart');
        if (ctxMain) {
            if (revenueChartInstance) {
                revenueChartInstance.destroy();
            }

            var ctx2d = ctxMain.getContext('2d');
            var areaGradient = ctx2d.createLinearGradient(0, 0, 0, 260);
            areaGradient.addColorStop(0, 'rgba(91, 76, 230, 0.26)');
            areaGradient.addColorStop(0.75, 'rgba(91, 76, 230, 0.05)');
            areaGradient.addColorStop(1, 'rgba(91, 76, 230, 0.0)');

            var revenueSeries = chartData.monthlyRevenue || [];
            var hasRevenueData = revenueSeries.some(function (val) { return Number(val) > 0; });

            revenueChartInstance = new Chart(ctx2d, {
                type: 'line',
                data: {
                    labels: chartData.monthsLabels || [],
                    datasets: [
                        {
                            label: 'Receita Confirmada (Kz)',
                            data: revenueSeries,
                            borderColor: colors.lineColor,
                            backgroundColor: areaGradient,
                            fill: true,
                            tension: 0.42,
                            borderWidth: 3,
                            pointRadius: isMobile ? 3.5 : 4.5,
                            pointHoverRadius: 6.5,
                            pointBackgroundColor: colors.pointBg,
                            pointBorderColor: colors.lineColor,
                            pointBorderWidth: 2.5,
                            pointHoverBackgroundColor: colors.lineColor,
                            pointHoverBorderColor: '#FFFFFF'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: animDuration,
                        easing: 'easeOutQuart'
                    },
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: colors.tooltipBg,
                            titleFont: { family: "'Poppins', sans-serif", size: 12, weight: '600' },
                            bodyFont: { family: "'Poppins', sans-serif", size: 12 },
                            cornerRadius: 10,
                            padding: 12,
                            displayColors: false,
                            callbacks: {
                                label: function (context) {
                                    var val = Number(context.parsed.y || 0);
                                    var formatted = val.toLocaleString('pt-PT', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                    });
                                    return 'Receita: ' + formatted + ' Kz';
                                },
                                afterLabel: function (context) {
                                    var idx = context.dataIndex;
                                    var enr = (chartData.monthlyEnrollments && chartData.monthlyEnrollments[idx]) || 0;
                                    var reg = (chartData.monthlyStudents && chartData.monthlyStudents[idx]) || 0;
                                    return ['Inscrições: ' + enr, 'Matrículas: ' + reg];
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false
                            },
                            ticks: {
                                color: colors.textColor,
                                font: {
                                    family: "'Poppins', sans-serif",
                                    size: isMobile ? 10 : 12
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            suggestedMax: hasRevenueData ? undefined : 100000,
                            grid: {
                                color: colors.gridColor,
                                drawBorder: false
                            },
                            ticks: {
                                maxTicksLimit: 5,
                                color: colors.textColor,
                                font: {
                                    family: "'Poppins', sans-serif",
                                    size: isMobile ? 10 : 11
                                },
                                callback: function (val) {
                                    return formatCompactKz(val);
                                }
                            }
                        }
                    }
                }
            });

            markChartLoaded(ctxMain);
        }

        // 2. Gráfico Doughnut: Distribuição por Curso
        var ctxCourse = document.getElementById('courseDistributionChart');
        if (ctxCourse) {
            if (courseChartInstance) {
                courseChartInstance.destroy();
            }

            var courseCounts = chartData.courseCounts || [];
            var courseLabels = chartData.courseLabels || [];
            var courseColors = chartData.courseColors || ['#5B4CE6', '#38BDF8', '#22C55E', '#F59E0B'];
            var totalCourses = courseCounts.reduce(function (a, b) { return a + (Number(b) || 0); }, 0);

            courseChartInstance = new Chart(ctxCourse.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: totalCourses > 0 ? courseLabels : ['Sem registos'],
                    datasets: [
                        {
                            data: totalCourses > 0 ? courseCounts : [1],
                            backgroundColor: totalCourses > 0 ? courseColors : ['#E2E8F0'],
                            borderWidth: 2,
                            borderColor: colors.borderBg,
                            hoverOffset: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '66%',
                    animation: {
                        duration: animDuration,
                        easing: 'easeOutQuart'
                    },
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: colors.tooltipBg,
                            cornerRadius: 8,
                            padding: 10,
                            callbacks: {
                                label: function (context) {
                                    if (totalCourses === 0) {
                                        return ' Sem inscrições registadas';
                                    }
                                    var count = Number(context.parsed || 0);
                                    var pct = Math.round((count / totalCourses) * 100);
                                    return ' ' + context.label + ': ' + count + ' (' + pct + '%)';
                                }
                            }
                        }
                    }
                }
            });

            markChartLoaded(ctxCourse);
        }
    }

    var resizeTimer = null;
    var lastWidth = window.innerWidth;

    function bootstrapDashboard() {
        initDashboardCharts();
        animateOccupancyRings();
    }

    if (!window.__cfDashboardListenersBound) {
        window.__cfDashboardListenersBound = true;

        window.addEventListener('cf:page-loaded', bootstrapDashboard);

        window.addEventListener('cf:theme-changed', function () {
            setTimeout(initDashboardCharts, 30);
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth === lastWidth) {
                return;
            }
            lastWidth = window.innerWidth;
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(initDashboardCharts, 180);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootstrapDashboard);
    } else {
        bootstrapDashboard();
    }
})();
