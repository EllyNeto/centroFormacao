/**
 * Script Externo de Inicialização Analítica do Dashboard (public/js/dashboard-init.js)
 * Design System Academia Institucional — Lê tokens CSS dinamicamente (sem cores duplicadas).
 */
(function () {
    'use strict';

    var mainChartInstance = null;
    var courseChartInstance = null;
    var currentChartMode = 'academic';

    function prefersReducedMotion() {
        return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function readCssVar(name, fallback) {
        try {
            var val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
            return val || fallback;
        } catch (e) {
            return fallback;
        }
    }

    function getThemeColors() {
        var isDark = document.body.getAttribute('data-theme-version') === 'dark';
        var primary = readCssVar('--primary', '#1D4ED8');
        var sky = readCssVar('--ac-sky', '#0EA5E9');
        var emerald = readCssVar('--ac-emerald', '#16A34A');
        var amber = readCssVar('--ac-amber', '#F59E0B');

        return {
            primary: isDark ? '#3B82F6' : primary,
            sky: sky,
            emerald: emerald,
            amber: amber,
            textColor: isDark ? '#94A3B8' : '#475569',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(15, 23, 42, 0.06)',
            tooltipBg: isDark ? '#0B1120' : '#0F172A',
            borderBg: isDark ? '#111827' : '#FFFFFF',
            pointBg: isDark ? '#111827' : '#FFFFFF'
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
        var circumference = 2 * Math.PI * 48;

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

    function renderMainChart(chartData, mode) {
        var ctxMain = document.getElementById('enrollmentRevenueChart');
        if (!ctxMain || typeof Chart === 'undefined') {
            return;
        }

        if (mainChartInstance) {
            mainChartInstance.destroy();
        }

        var colors = getThemeColors();
        var isMobile = window.innerWidth < 576;
        var animDuration = prefersReducedMotion() ? 0 : 750;
        var ctx2d = ctxMain.getContext('2d');

        var titleEl = document.getElementById('mainDashboardChartTitle');
        if (titleEl) {
            titleEl.textContent = 'Balanço dos Últimos 6 Meses';
        }

        var subtitleEl = document.getElementById('mainDashboardChartSubtitle');
        if (subtitleEl) {
            subtitleEl.textContent = mode === 'finance'
                ? 'Receita de pagamentos confirmados (Kz) por mês'
                : 'Inscrições e matrículas registadas por mês';
        }

        var iconEl = document.getElementById('mainDashboardChartIcon');
        if (iconEl) {
            iconEl.className = mode === 'finance'
                ? 'fa fa-money-bill-wave'
                : 'fa fa-chart-column';
        }

        if (mode === 'finance') {
            var areaGradient = ctx2d.createLinearGradient(0, 0, 0, 260);
            areaGradient.addColorStop(0, 'rgba(29, 78, 216, 0.24)');
            areaGradient.addColorStop(0.75, 'rgba(29, 78, 216, 0.05)');
            areaGradient.addColorStop(1, 'rgba(29, 78, 216, 0.0)');

            var revenueSeries = chartData.monthlyRevenue || [];
            var hasRevenueData = revenueSeries.some(function (val) { return Number(val) > 0; });

            mainChartInstance = new Chart(ctx2d, {
                type: 'line',
                data: {
                    labels: chartData.monthsLabels || [],
                    datasets: [
                        {
                            label: 'Receita Confirmada (Kz)',
                            data: revenueSeries,
                            borderColor: colors.primary,
                            backgroundColor: areaGradient,
                            fill: true,
                            tension: 0.38,
                            borderWidth: 3,
                            pointRadius: isMobile ? 3.5 : 4.5,
                            pointBackgroundColor: colors.pointBg,
                            pointBorderColor: colors.primary,
                            pointBorderWidth: 2.5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: animDuration, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            labels: { color: colors.textColor, usePointStyle: true, boxWidth: 8 }
                        },
                        tooltip: {
                            backgroundColor: colors.tooltipBg,
                            cornerRadius: 10,
                            padding: 12,
                            callbacks: {
                                label: function (context) {
                                    var val = Number(context.parsed.y || 0);
                                    return 'Receita confirmada: ' + val.toLocaleString('pt-PT', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' Kz';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false, drawBorder: false }, ticks: { color: colors.textColor } },
                        y: {
                            beginAtZero: true,
                            suggestedMax: hasRevenueData ? undefined : 100000,
                            grid: { color: colors.gridColor, drawBorder: false },
                            ticks: {
                                maxTicksLimit: 5,
                                color: colors.textColor,
                                callback: function (val) { return formatCompactKz(val); }
                            }
                        }
                    }
                }
            });
        } else {
            mainChartInstance = new Chart(ctx2d, {
                type: 'bar',
                data: {
                    labels: chartData.monthsLabels || [],
                    datasets: [
                        {
                            label: 'Inscrições',
                            data: chartData.monthlyEnrollments || [],
                            backgroundColor: colors.primary,
                            borderRadius: 6,
                            maxBarThickness: 26
                        },
                        {
                            label: 'Matrículas',
                            data: chartData.monthlyStudents || [],
                            backgroundColor: colors.emerald,
                            borderRadius: 6,
                            maxBarThickness: 26
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: animDuration, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: {
                            display: true,
                            labels: { color: colors.textColor, usePointStyle: true, boxWidth: 8 }
                        },
                        tooltip: {
                            backgroundColor: colors.tooltipBg,
                            cornerRadius: 10,
                            padding: 12,
                            callbacks: {
                                label: function (context) {
                                    var val = Number(context.parsed.y || 0);
                                    var unit = val === 1 ? 'registo' : 'registos';
                                    return context.dataset.label + ': ' + val + ' ' + unit;
                                }
                            }
                        }
                    },
                    scales: {
                        x: { grid: { display: false, drawBorder: false }, ticks: { color: colors.textColor } },
                        y: {
                            beginAtZero: true,
                            grid: { color: colors.gridColor, drawBorder: false },
                            ticks: { precision: 0, stepSize: 1, color: colors.textColor }
                        }
                    }
                }
            });
        }

        markChartLoaded(ctxMain);
    }

    function initDashboardCharts() {
        var dataEl = document.getElementById('dashboardAnalyticsData');
        if (!dataEl || typeof Chart === 'undefined') {
            return;
        }

        var chartData;
        try {
            chartData = JSON.parse(dataEl.getAttribute('data-chart') || '{}');
        } catch (e) {
            return;
        }

        var colors = getThemeColors();
        var animDuration = prefersReducedMotion() ? 0 : 750;

        renderMainChart(chartData, currentChartMode);

        // Alternador Académico / Financeiro
        document.querySelectorAll('[data-chart-mode]').forEach(function (btn) {
            if (btn.dataset.cfModeBound === '1') {
                return;
            }
            btn.dataset.cfModeBound = '1';
            btn.addEventListener('click', function () {
                var targetMode = btn.getAttribute('data-chart-mode') || 'academic';
                currentChartMode = targetMode;
                document.querySelectorAll('[data-chart-mode]').forEach(function (other) {
                    var active = other.getAttribute('data-chart-mode') === targetMode;
                    other.classList.toggle('btn-primary', active);
                    other.classList.toggle('btn-outline-primary', !active);
                });
                renderMainChart(chartData, targetMode);
            });
        });

        // 2. Gráfico Doughnut: Distribuição por Curso
        var ctxCourse = document.getElementById('courseDistributionChart');
        if (ctxCourse) {
            if (courseChartInstance) {
                courseChartInstance.destroy();
            }

            var courseCounts = chartData.courseCounts || [];
            var courseLabels = chartData.courseLabels || [];
            var courseColors = [colors.primary, colors.sky, colors.emerald, colors.amber];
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
                    animation: { duration: animDuration, easing: 'easeOutQuart' },
                    plugins: {
                        legend: { display: false },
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
