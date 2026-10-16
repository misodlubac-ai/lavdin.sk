(function () {
    const initDashboardCharts = function () {
        if (!document.getElementById('kpiChart1')) return;
        if (typeof Chart === 'undefined') {
            setTimeout(initDashboardCharts, 100);
            return;
        }
        // Shared options for sparklines
        const sparklineOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    enabled: false
                }
            },
            scales: {
                x: {
                    display: false
                },
                y: {
                    display: false,
                    min: 0
                }
            },
            elements: {
                line: {
                    tension: 0.4,
                    borderWidth: 2
                },
                point: {
                    radius: 0
                }
            }
        };

        const sd = window.LAVDIN_SUPERADMIN_DATA || {};
        const labels = sd.labels || [];
        const data1 = sd.data1 || [];
        const data2 = sd.data2 || [];
        const data3 = sd.data3 || [];
        const data4 = sd.data4 || [];
        const data5 = sd.data5 || [];
        const data6 = sd.data6 || [];

        const renderChart = (id, data, colorHex, r, g, b) => {
            const canvas = document.getElementById(id);
            if (!canvas) return;
            
            const existingChart = Chart.getChart(id);
            if (existingChart) existingChart.destroy();
            
            const ctx = canvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 60);
            gradient.addColorStop(0, `rgba(${r}, ${g}, ${b}, 0.25)`);
            gradient.addColorStop(1, `rgba(${r}, ${g}, ${b}, 0.0)`);

            new Chart(canvas, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        borderColor: colorHex,
                        backgroundColor: gradient,
                        fill: true,
                        borderWidth: 2
                    }]
                },
                options: Object.assign({}, sparklineOptions, {
                    plugins: {
                        filler: { propagate: true },
                        legend: { display: false },
                        tooltip: { enabled: false }
                    }
                })
            });
        };

        renderChart('kpiChart1', data1, '#0d6efd', 13, 110, 253); // Primary
        renderChart('kpiChart2', data2, '#198754', 25, 135, 84);  // Success
        renderChart('kpiChart3', data3, '#0dcaf0', 13, 202, 240); // Info
        renderChart('kpiChart4', data4, '#ffc107', 255, 193, 7);  // Warning
        renderChart('kpiChart5', data5, '#6f42c1', 111, 66, 193); // Purple
        renderChart('kpiChart6', data6, '#dc3545', 220, 53, 69);  // Danger
    };

    const initSuperadminTrendsChart = function () {
        if (typeof LAVDIN !== 'undefined' && LAVDIN.SUPERADMIN_TRENDS && document.getElementById('superadminTrendsChart')) {
            if (typeof Chart === 'undefined') {
                setTimeout(initSuperadminTrendsChart, 100);
                return;
            }

            const existingChart = Chart.getChart('superadminTrendsChart');
            if (existingChart) existingChart.destroy();

            const ctx = document.getElementById('superadminTrendsChart').getContext('2d');
            const data = LAVDIN.SUPERADMIN_TRENDS;
            
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [
                        {
                            label: 'Nové spoločnosti',
                            data: data.companies,
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        },
                        {
                            label: 'Noví užívatelia',
                            data: data.users,
                            borderColor: '#3b82f6',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { precision: 0 }
                        }
                    }
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        window.LavdinDOMReady(() => {
            initDashboardCharts();
            initSuperadminTrendsChart();
        });
    } else {
        initDashboardCharts();
        initSuperadminTrendsChart();
    }
    
    window.addEventListener('lavdin:pageLoaded', function() {
        initDashboardCharts();
        initSuperadminTrendsChart();
    });
})();
