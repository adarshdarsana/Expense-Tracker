import Chart from 'chart.js/auto';

function formatInr(value) {
    const num = Number(value || 0);
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
}

function getThemeColors() {
    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    return {
        textColor: isDark ? '#dee2e6' : '#495057',
        gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)',
    };
}

let categoryChartInstance = null;
let trendChartInstance = null;

function renderDashboardCharts() {
    const categoryCanvas = document.getElementById('categoryDonutChart');
    const trendCanvas = document.getElementById('monthlyTrendBarChart');
    const colors = getThemeColors();

    if (categoryCanvas && categoryCanvas.dataset.chart) {
        const payload = JSON.parse(categoryCanvas.dataset.chart);
        if (categoryChartInstance) {
            categoryChartInstance.destroy();
        }
        if (payload.labels && payload.labels.length > 0) {
            categoryChartInstance = new Chart(categoryCanvas, {
                type: 'doughnut',
                data: {
                    labels: payload.labels,
                    datasets: [
                        {
                            data: payload.values,
                            backgroundColor: payload.colors,
                            borderWidth: 2,
                            hoverOffset: 6,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                color: colors.textColor,
                                padding: 14,
                                usePointStyle: true,
                            },
                        },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => `${ctx.label}: ${formatInr(ctx.parsed)}`,
                            },
                        },
                    },
                },
            });
        }
    }

    if (trendCanvas && trendCanvas.dataset.chart) {
        const payload = JSON.parse(trendCanvas.dataset.chart);
        if (trendChartInstance) {
            trendChartInstance.destroy();
        }
        trendChartInstance = new Chart(trendCanvas, {
            type: 'bar',
            data: {
                labels: payload.labels,
                datasets: [
                    {
                        label: 'Monthly Spending (₹)',
                        data: payload.values,
                        backgroundColor: 'rgba(79, 70, 229, 0.85)',
                        borderColor: '#4f46e5',
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 44,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `Spent: ${formatInr(ctx.parsed.y)}`,
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: colors.textColor },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: colors.gridColor },
                        ticks: {
                            color: colors.textColor,
                            callback: (val) => `₹${Number(val).toLocaleString('en-IN')}`,
                        },
                    },
                },
            },
        });
    }
}

document.addEventListener('DOMContentLoaded', renderDashboardCharts);
window.addEventListener('theme:changed', renderDashboardCharts);
