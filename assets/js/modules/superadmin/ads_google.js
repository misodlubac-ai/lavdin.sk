/**
 * Advanced Google Ads Manager — JavaScript Module
 * Handles: Tabs, Charts, Sorting, Filtering, Modals, API Interactions
 */
(function () {
    'use strict';

    if (window.__gadsManagerInit) return;
    window.__gadsManagerInit = true;

    // ═══════════════════════════════════════════════════════
    // UTILITIES
    // ═══════════════════════════════════════════════════════
    const csrfToken = () => (document.querySelector('meta[name="csrf-token"]')?.content || '') || '';
    const qs = (sel, ctx) => (ctx || document).querySelector(sel);
    const qsa = (sel, ctx) => Array.from((ctx || document).querySelectorAll(sel));

    function showToast(msg, type) {
        if (typeof window.showToast === 'function') { window.showToast(msg, type); return; }
        alert(msg);
    }

    // ═══════════════════════════════════════════════════════
    // TAB NAVIGATION
    // ═══════════════════════════════════════════════════════
    function initTabs() {
        document.addEventListener('click', (e) => {
            const tab = e.target.closest('.gads-tab');
            if (!tab) return;
            const target = tab.dataset.tab;
            const tabs = qsa('.gads-tab');
            const panels = qsa('.gads-tab-panel');
            tabs.forEach(t => t.classList.remove('active'));
            panels.forEach(p => p.classList.remove('active'));
            tab.classList.add('active');
            const panel = qs('#panel-' + target);
            if (panel) panel.classList.add('active');

            // Lazy-init charts when performance tab is first shown
            if (target === 'performance' && !window.__gadsPerfChartsInit) {
                initPerformanceCharts();
                window.__gadsPerfChartsInit = true;
            }
        });
    }

    // ═══════════════════════════════════════════════════════
    // CHART.JS — MAIN OVERVIEW CHART
    // ═══════════════════════════════════════════════════════
    let mainChart = null;
    let chartData = null;

    function initMainChart() {
        const canvas = qs('#gadsPerformanceChart');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');

        // Show loading state
        ctx.fillStyle = 'rgba(255,255,255,0.15)';
        ctx.textAlign = 'center';
        ctx.font = '14px Inter, sans-serif';
        ctx.fillText('Načítavam dáta...', canvas.width / 2, canvas.height / 2);

        fetch('/api/superadmin/google_ads/chart_data', {
            headers: { 'X-CSRF-Token': csrfToken() }
        })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    chartData = data.data || data;
                    renderMainChart('clicks');
                    setupChartFilters();
                } else {
                    renderEmptyChart(ctx, canvas, 'Nepodarilo sa načítať dáta');
                }
            })
            .catch(() => renderEmptyChart(ctx, canvas, 'Chyba spojenia'));
    }

    function renderEmptyChart(ctx, canvas, msg) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = 'rgba(255,255,255,0.2)';
        ctx.textAlign = 'center';
        ctx.font = '14px Inter, sans-serif';
        ctx.fillText(msg, canvas.width / 2, canvas.height / 2);
    }

    function getChartConfig(metric) {
        if (!chartData) return null;
        const labels = chartData.labels || [];
        const dataMap = {
            clicks: { data: chartData.clicks || [], color: '#4285f4', label: 'Kliknutia' },
            impressions: { data: chartData.impressions || [], color: '#a855f7', label: 'Zobrazenia' },
            costs: { data: chartData.costs || [], color: '#ea4335', label: 'Náklady (€)' },
            conversions: { data: chartData.conversions || [], color: '#34a853', label: 'Konverzie' }
        };
        const m = dataMap[metric] || dataMap.clicks;

        return {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: m.label,
                    data: m.data,
                    borderColor: m.color,
                    backgroundColor: m.color + '18',
                    borderWidth: 2.5,
                    pointRadius: 3,
                    pointHoverRadius: 6,
                    pointBackgroundColor: m.color,
                    pointBorderColor: '#1a1d23',
                    pointBorderWidth: 2,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { intersect: false, mode: 'index' },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#1a1d23',
                        titleColor: '#fff',
                        bodyColor: 'rgba(255,255,255,0.7)',
                        borderColor: 'rgba(255,255,255,0.1)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        displayColors: true,
                        callbacks: {
                            label: function (ctx) {
                                let val = ctx.parsed.y;
                                if (metric === 'costs') return m.label + ': ' + val.toFixed(2) + ' €';
                                return m.label + ': ' + val.toLocaleString('sk-SK');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(255,255,255,0.04)', drawBorder: false },
                        ticks: { color: 'rgba(255,255,255,0.3)', font: { size: 11 }, maxRotation: 0 }
                    },
                    y: {
                        grid: { color: 'rgba(255,255,255,0.04)', drawBorder: false },
                        ticks: { color: 'rgba(255,255,255,0.3)', font: { size: 11 } },
                        beginAtZero: true
                    }
                }
            }
        };
    }

    function renderMainChart(metric) {
        const canvas = qs('#gadsPerformanceChart');
        if (!canvas || !chartData) return;
        if (mainChart) mainChart.destroy();
        const config = getChartConfig(metric);
        if (config) mainChart = new Chart(canvas, config);
    }

    function setupChartFilters() {
        // Prevent multiple bindings if called multiple times
        if (window.__gadsChartFiltersInit) return;
        window.__gadsChartFiltersInit = true;
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('#chartMetricFilters .gads-chart-filter');
            if (!btn) return;
            const filters = qsa('#chartMetricFilters .gads-chart-filter');
            filters.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            renderMainChart(btn.dataset.metric);
        });
    }

    // ═══════════════════════════════════════════════════════
    // CHART.JS — PERFORMANCE TAB CHARTS
    // ═══════════════════════════════════════════════════════
    function initPerformanceCharts() {
        if (!chartData) {
            // Fetch if not already loaded
            fetch('/api/superadmin/google_ads/chart_data', {
                headers: { 'X-CSRF-Token': csrfToken() }
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        chartData = data.data || data;
                        buildPerformanceCharts();
                    }
                })
                .catch(() => { });
        } else {
            buildPerformanceCharts();
        }
    }

    function buildPerformanceCharts() {
        if (!chartData) return;

        // Trend Chart (clicks + impressions dual axis)
        const trendCanvas = qs('#gadsTrendChart');
        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: 'line',
                data: {
                    labels: chartData.labels || [],
                    datasets: [
                        {
                            label: 'Kliknutia',
                            data: chartData.clicks || [],
                            borderColor: '#4285f4',
                            backgroundColor: 'rgba(66,133,244,0.08)',
                            borderWidth: 2,
                            pointRadius: 2,
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Zobrazenia',
                            data: chartData.impressions || [],
                            borderColor: '#a855f7',
                            backgroundColor: 'rgba(168,85,247,0.08)',
                            borderWidth: 2,
                            pointRadius: 2,
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: {
                            labels: { color: 'rgba(255,255,255,0.5)', usePointStyle: true, pointStyle: 'circle', font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: '#1a1d23',
                            titleColor: '#fff',
                            bodyColor: 'rgba(255,255,255,0.7)',
                            borderColor: 'rgba(255,255,255,0.1)',
                            borderWidth: 1,
                            padding: 12,
                            cornerRadius: 10
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: 'rgba(255,255,255,0.3)', font: { size: 10 } } },
                        y: {
                            type: 'linear', position: 'left',
                            grid: { color: 'rgba(255,255,255,0.04)' },
                            ticks: { color: '#4285f4', font: { size: 10 } },
                            beginAtZero: true
                        },
                        y1: {
                            type: 'linear', position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: { color: '#a855f7', font: { size: 10 } },
                            beginAtZero: true
                        }
                    }
                }
            });
        }

        // Cost Pie Chart (per-campaign breakdown using campaign rows from DOM)
        const pieCanvas = qs('#gadsCostPieChart');
        if (pieCanvas) {
            const rows = qsa('#campaignsTableBody .campaign-row');
            const pieLabels = [];
            const pieData = [];
            const pieColors = ['#4285f4', '#ea4335', '#fbbc05', '#34a853', '#a855f7', '#06b6d4', '#f97316', '#ec4899'];
            rows.forEach((row, i) => {
                const name = row.querySelector('td:first-child .fw-bold');
                const cost = parseFloat(row.dataset.cost) || 0;
                if (name && cost > 0) {
                    pieLabels.push(name.textContent.substring(0, 25));
                    pieData.push(cost);
                }
            });

            if (pieData.length > 0) {
                new Chart(pieCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: pieLabels,
                        datasets: [{
                            data: pieData,
                            backgroundColor: pieColors.slice(0, pieData.length),
                            borderWidth: 0,
                            hoverOffset: 8
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: 'rgba(255,255,255,0.5)', usePointStyle: true, pointStyle: 'circle', padding: 12, font: { size: 10 } }
                            },
                            tooltip: {
                                backgroundColor: '#1a1d23',
                                titleColor: '#fff',
                                bodyColor: 'rgba(255,255,255,0.7)',
                                borderColor: 'rgba(255,255,255,0.1)',
                                borderWidth: 1,
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (ctx) => ctx.label + ': ' + ctx.parsed.toFixed(2) + ' €'
                                }
                            }
                        }
                    }
                });
            }
        }

        // Cost + Conversions bar+line combo
        const costConvCanvas = qs('#gadsCostConvChart');
        if (costConvCanvas) {
            new Chart(costConvCanvas, {
                type: 'bar',
                data: {
                    labels: chartData.labels || [],
                    datasets: [
                        {
                            type: 'bar',
                            label: 'Náklady (€)',
                            data: chartData.costs || [],
                            backgroundColor: 'rgba(234, 67, 53, 0.25)',
                            borderColor: '#ea4335',
                            borderWidth: 1,
                            borderRadius: 6,
                            yAxisID: 'y'
                        },
                        {
                            type: 'line',
                            label: 'Konverzie',
                            data: chartData.conversions || [],
                            borderColor: '#34a853',
                            backgroundColor: 'rgba(52, 168, 83, 0.08)',
                            borderWidth: 2.5,
                            pointRadius: 3,
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: {
                            labels: { color: 'rgba(255,255,255,0.5)', usePointStyle: true, font: { size: 11 } }
                        },
                        tooltip: {
                            backgroundColor: '#1a1d23',
                            titleColor: '#fff',
                            bodyColor: 'rgba(255,255,255,0.7)',
                            borderColor: 'rgba(255,255,255,0.1)',
                            borderWidth: 1,
                            padding: 12,
                            cornerRadius: 10
                        }
                    },
                    scales: {
                        x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: 'rgba(255,255,255,0.3)', font: { size: 10 } } },
                        y: {
                            type: 'linear', position: 'left',
                            grid: { color: 'rgba(255,255,255,0.04)' },
                            ticks: { color: '#ea4335', font: { size: 10 }, callback: (v) => v.toFixed(0) + ' €' },
                            beginAtZero: true
                        },
                        y1: {
                            type: 'linear', position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: { color: '#34a853', font: { size: 10 } },
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }

    // ═══════════════════════════════════════════════════════
    // TABLE SORTING
    // ═══════════════════════════════════════════════════════
    function initTableSorting() {
        document.addEventListener('click', (e) => {
            const th = e.target.closest('#fullCampaignsTable thead th[data-sort]');
            if (!th) return;
            const table = th.closest('#fullCampaignsTable');
            const headers = qsa('thead th[data-sort]', table);
            
            let currentSort = table.dataset.currentSortField ? 
                { field: table.dataset.currentSortField, dir: table.dataset.currentSortDir } : 
                { field: null, dir: 'asc' };

            const field = th.dataset.sort;
            if (currentSort.field === field) {
                currentSort.dir = currentSort.dir === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.field = field;
                currentSort.dir = 'asc';
            }
            table.dataset.currentSortField = currentSort.field;
            table.dataset.currentSortDir = currentSort.dir;

            // Update header styles
            headers.forEach(h => {
                h.classList.remove('sorted');
                const icon = h.querySelector('i');
                if (icon) icon.className = 'fas fa-sort';
            });
            th.classList.add('sorted');
            const icon = th.querySelector('i');
            if (icon) icon.className = currentSort.dir === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';

            // Sort rows
            const tbody = qs('#campaignsTableBody', table);
            if (!tbody) return;
            const rows = qsa('.campaign-row', tbody);
            rows.sort((a, b) => {
                let va, vb;
                if (field === 'name') {
                    va = a.dataset.name;
                    vb = b.dataset.name;
                    return currentSort.dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                } else if (field === 'status') {
                    va = a.dataset.status;
                    vb = b.dataset.status;
                    return currentSort.dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                } else if (field === 'date') {
                    va = new Date(a.dataset.date).getTime();
                    vb = new Date(b.dataset.date).getTime();
                } else {
                    va = parseFloat(a.dataset[field]) || 0;
                    vb = parseFloat(b.dataset[field]) || 0;
                }
                return currentSort.dir === 'asc' ? va - vb : vb - va;
            });
            rows.forEach(row => tbody.appendChild(row));
        });
    }

    // ═══════════════════════════════════════════════════════
    // TABLE FILTERING (Search + Status)
    // ═══════════════════════════════════════════════════════
    function initTableFiltering() {
        function applyFilters() {
            const searchInput = qs('#campaignSearchInput');
            const statusFilter = qs('#campaignStatusFilter');
            const searchTerm = (searchInput ? searchInput.value : '').toLowerCase();
            const statusTerm = statusFilter ? statusFilter.value : 'all';
            const rows = qsa('#campaignsTableBody .campaign-row');

            rows.forEach(row => {
                const name = row.dataset.name || '';
                const status = row.dataset.status || '';
                const matchSearch = !searchTerm || name.includes(searchTerm);
                const matchStatus = statusTerm === 'all' || status === statusTerm;
                row.style.display = (matchSearch && matchStatus) ? '' : 'none';
            });
        }
        
        document.addEventListener('input', (e) => {
            if (e.target.matches('#campaignSearchInput')) applyFilters();
        });
        document.addEventListener('change', (e) => {
            if (e.target.matches('#campaignStatusFilter')) applyFilters();
        });
    }

    // ═══════════════════════════════════════════════════════
    // CREATE CAMPAIGN (Modal)
    // ═══════════════════════════════════════════════════════
    function initCreateCampaign() {
        document.addEventListener('click', (e) => {
            const openBtn = e.target.closest('#btnCreateCampaignNew, #btnCreateCampaignNew2, #btnCreateFirstCampaign');
            if (openBtn) {
                const modalEl = qs('#createCampaignModal');
                if (modalEl) {
                    const modal = new bootstrap.Modal(modalEl);
                    modal.show();
                }
                return;
            }

            const submitBtn = e.target.closest('#btnSubmitCreateCampaign');
            if (submitBtn) {
                const name = qs('#newCampaignName').value.trim();
                const budget = parseFloat(qs('#newCampaignBudget').value) || 5;
                const keywords = qs('#newCampaignKeywords').value.trim();
                const finalUrl = qs('#newCampaignFinalUrl').value.trim();

                if (!name) { showToast('Zadajte názov kampane.', 'error'); return; }
                if (!keywords) { showToast('Zadajte kľúčové slová.', 'error'); return; }
                if (!finalUrl) { showToast('Zadajte cieľovú URL adresu.', 'error'); return; }

                const budgetMicros = budget * 1000000;
                const origText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Vytváram...';
                submitBtn.disabled = true;

                fetch('/api/superadmin/google_ads/create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken() },
                    body: JSON.stringify({ campaign_name: name, keywords: keywords, daily_budget: budgetMicros, final_url: finalUrl })
                })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            showToast('Kampaň bola úspešne vytvorená!', 'success');
                            const campaignId = data.campaign_id || (data.data && data.data.campaign_id);
                            if (campaignId) localStorage.setItem('lavdin_pending_ad_' + campaignId, Date.now());
                            setTimeout(() => location.reload(), 800);
                        } else {
                            showToast('Chyba: ' + (data.error || data.message), 'error');
                            submitBtn.innerHTML = origText;
                            submitBtn.disabled = false;
                        }
                    })
                    .catch(() => {
                        showToast('Chyba spojenia.', 'error');
                        submitBtn.innerHTML = origText;
                        submitBtn.disabled = false;
                    });
            }
        });
    }

    // ═══════════════════════════════════════════════════════
    // VIEW ADS (Modal)
    // ═══════════════════════════════════════════════════════
    function initViewAds() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-view-ads');
            if (!btn) return;

            const campaignId = btn.dataset.campaignId;
            const campaignName = btn.dataset.campaignName;

            qs('#adsModalCampaignName').textContent = campaignName;
            const contentDiv = qs('#adsModalContent');
            contentDiv.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3" style="color:rgba(255,255,255,0.5)">Načítavam reklamy z Google Ads...</p></div>';

            const modal = new bootstrap.Modal(qs('#adsModal'));
            modal.show();

            fetch('/api/superadmin/google_ads/campaign_ads?campaign_id=' + encodeURIComponent(campaignId), {
                headers: { 'X-CSRF-Token': csrfToken() }
            })
                .then(r => r.json())
                .then(data => {
                    const ads = (data.data && data.data.ads) || data.ads || [];
                    if (data.success && ads.length > 0) {
                        let html = '<div class="row g-3">';
                        ads.forEach(ad => {
                            html += `
                            <div class="col-md-6">
                                <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 14px; padding: 1.25rem;">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span style="background: rgba(66,133,244,0.12); color: #4285f4; padding: 3px 10px; border-radius: 20px; font-size: 0.68rem; font-weight: 700;">
                                            <i class="fas fa-search me-1"></i>RSA
                                        </span>
                                    </div>
                                    <h6 class="fw-bold text-white mb-1" style="font-size: 0.9rem;">${(ad.headlines || []).join(' | ')}</h6>
                                    <p style="color: rgba(255,255,255,0.5); font-size: 0.78rem; margin-bottom: 1rem;">${(ad.descriptions || []).join(' ')}</p>
                                    <div class="d-flex gap-3">
                                        <div><div style="color: rgba(255,255,255,0.35); font-size: 0.65rem;">Zobrazenia</div><div class="fw-bold" style="color: #a855f7;">${(ad.impressions || 0).toLocaleString('sk-SK')}</div></div>
                                        <div><div style="color: rgba(255,255,255,0.35); font-size: 0.65rem;">Kliknutia</div><div class="fw-bold" style="color: #4285f4;">${(ad.clicks || 0).toLocaleString('sk-SK')}</div></div>
                                        <div><div style="color: rgba(255,255,255,0.35); font-size: 0.65rem;">Náklady</div><div class="fw-bold" style="color: #ea4335;">${parseFloat(ad.cost || 0).toFixed(2)} €</div></div>
                                    </div>
                                    <div class="mt-2 text-end"><span style="color: rgba(255,255,255,0.2); font-size: 0.62rem;">ID: ${ad.id}</span></div>
                                </div>
                            </div>`;
                        });
                        html += '</div>';
                        contentDiv.innerHTML = html;
                    } else if (data.success) {
                        // Check pending state
                        const pendingTime = localStorage.getItem('lavdin_pending_ad_' + campaignId);
                        if (pendingTime && (Date.now() - parseInt(pendingTime)) < 15 * 60 * 1000) {
                            contentDiv.innerHTML = `
                            <div style="background: rgba(52,168,83,0.06); border: 1px solid rgba(52,168,83,0.15); border-radius: 14px; padding: 2rem; text-align: center;">
                                <i class="fas fa-clock" style="font-size: 2rem; color: #34a853; margin-bottom: 1rem;"></i>
                                <h6 class="text-white fw-bold">Reklama bola vytvorená</h6>
                                <p style="color: rgba(255,255,255,0.5); font-size: 0.82rem;">Čaká na indexáciu v systéme Google Ads. Tento proces zvyčajne trvá niekoľko minút.</p>
                            </div>`;
                        } else {
                            contentDiv.innerHTML = `
                            <div class="gads-empty">
                                <div class="gads-empty-icon"><i class="fas fa-ad"></i></div>
                                <h5 class="text-white fw-bold mb-2">Žiadne reklamy</h5>
                                <p style="color: rgba(255,255,255,0.4); font-size: 0.85rem;">Kampaň zatiaľ neobsahuje žiadne reklamy.</p>
                                <button class="gads-btn-google mt-2 btn-create-ad-inline" data-campaign-id="${campaignId}" data-campaign-name="${campaignName}">
                                    <i class="fas fa-plus"></i> Vytvoriť reklamu
                                </button>
                            </div>`;
                        }
                    } else {
                        contentDiv.innerHTML = '<div class="text-center py-4"><i class="fas fa-exclamation-triangle text-danger fs-2 mb-2"></i><p style="color:rgba(255,255,255,0.5)">Chyba: ' + (data.error || data.message) + '</p></div>';
                    }
                })
                .catch(() => {
                    contentDiv.innerHTML = '<div class="text-center py-4"><i class="fas fa-wifi text-danger fs-2 mb-2"></i><p style="color:rgba(255,255,255,0.5)">Chyba spojenia pri načítaní reklám.</p></div>';
                });
        });
    }

    // ═══════════════════════════════════════════════════════
    // VIEW METRICS (Modal)
    // ═══════════════════════════════════════════════════════
    function initViewMetrics() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-view-metrics');
            if (!btn) return;

            const campaignId = btn.dataset.campaignId;
            const campaignName = btn.dataset.campaignName;

            qs('#metricsModalCampaignName').textContent = campaignName;
            const contentDiv = qs('#metricsModalContent');
            contentDiv.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><p class="mt-3" style="color:rgba(255,255,255,0.5)">Načítavam metriky...</p></div>';

            const modal = new bootstrap.Modal(qs('#metricsModal'));
            modal.show();

            fetch('/api/superadmin/google_ads/metrics', {
                headers: { 'X-CSRF-Token': csrfToken() }
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const metrics = (data.data || []).filter(m => m.campaign_id === campaignId);

                        if (metrics.length === 0) {
                            contentDiv.innerHTML = '<div class="text-center py-5"><i class="fas fa-chart-bar" style="font-size:2rem; color: rgba(255,255,255,0.15); margin-bottom: 1rem;"></i><p style="color:rgba(255,255,255,0.4)">Zatiaľ žiadne dáta pre túto kampaň.</p></div>';
                            return;
                        }

                        // Build metrics table
                        let html = '<div class="table-responsive"><table class="gads-table"><thead><tr>';
                        html += '<th>Dátum</th><th>Kliknutia</th><th>Zobrazenia</th><th>Náklady</th><th>Konverzie</th><th>CTR</th></tr></thead><tbody>';
                        metrics.forEach(m => {
                            const clicks = parseInt(m.clicks) || 0;
                            const imps = parseInt(m.impressions) || 0;
                            const cost = (parseInt(m.cost_micros) || 0) / 1000000;
                            const conv = parseFloat(m.conversions) || 0;
                            const ctr = imps > 0 ? (clicks / imps * 100) : 0;

                            html += `<tr>
                                <td>${m.date}</td>
                                <td class="fw-bold">${clicks.toLocaleString('sk-SK')}</td>
                                <td>${imps.toLocaleString('sk-SK')}</td>
                                <td style="color: #ea4335; font-weight: 700;">${cost.toFixed(2)} €</td>
                                <td style="color: #34a853; font-weight: 700;">${conv.toFixed(1)}</td>
                                <td style="color: #06b6d4; font-weight: 700;">${ctr.toFixed(2)}%</td>
                            </tr>`;
                        });
                        html += '</tbody></table></div>';
                        contentDiv.innerHTML = html;
                    } else {
                        contentDiv.innerHTML = '<div class="text-center py-4 text-danger">Chyba: ' + (data.error || data.message) + '</div>';
                    }
                })
                .catch(() => {
                    contentDiv.innerHTML = '<div class="text-center py-4 text-danger">Chyba spojenia.</div>';
                });
        });
    }

    // ═══════════════════════════════════════════════════════
    // CHANGE STATUS (Dropdown)
    // ═══════════════════════════════════════════════════════
    function initStatusChange() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-change-status');
            if (!btn) return;
            e.preventDefault();

            const campaignId = btn.dataset.campaignId;
            const newStatus = btn.dataset.status;
            const statusLabels = { ENABLED: 'Aktivovať', PAUSED: 'Pozastaviť', REMOVED: 'Odstrániť' };

            if (!confirm(`Naozaj chcete ${statusLabels[newStatus] || 'zmeniť'} túto kampaň?`)) return;

            const row = btn.closest('tr') || btn.closest('.campaign-row');
            const statusBadge = row ? row.querySelector('.gads-status') : null;
            let origBadgeHtml;
            if (statusBadge) {
                origBadgeHtml = statusBadge.innerHTML;
                statusBadge.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 0.7rem;"></i>';
            }

            fetch('/api/superadmin/google_ads/update_status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken() },
                body: JSON.stringify({ campaign_id: campaignId, status: newStatus })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Status kampane bol aktualizovaný.', 'success');
                        setTimeout(() => location.reload(), 600);
                    } else {
                        showToast('Chyba: ' + (data.error || data.message), 'error');
                        if (statusBadge) statusBadge.innerHTML = origBadgeHtml;
                    }
                })
                .catch(() => {
                    showToast('Chyba spojenia.', 'error');
                    if (statusBadge) statusBadge.innerHTML = origBadgeHtml;
                });
        });
    }

    // ═══════════════════════════════════════════════════════
    // CREATE AD (Inline from Ads Modal)
    // ═══════════════════════════════════════════════════════
    function initCreateAdInline() {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-create-ad-inline');
            if (!btn) return;

            const campaignId = btn.dataset.campaignId;
            const campaignName = btn.dataset.campaignName;
            const keywords = prompt("Zadajte kľúčové slová (oddelené čiarkou):", "online rezervácie, rezervačný systém, lavdin");
            if (!keywords) return;

            const origText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Vytváram...';
            btn.disabled = true;

            fetch('/api/superadmin/google_ads/create_ad', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken() },
                body: JSON.stringify({ campaign_id: campaignId, campaign_name: campaignName, keywords: keywords })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showToast('Reklama bola vytvorená!', 'success');
                        localStorage.setItem('lavdin_pending_ad_' + campaignId, Date.now());
                        // Update the modal content
                        const contentDiv = qs('#adsModalContent');
                        if (contentDiv) {
                            contentDiv.innerHTML = `
                            <div style="background: rgba(52,168,83,0.06); border: 1px solid rgba(52,168,83,0.15); border-radius: 14px; padding: 2rem; text-align: center;">
                                <i class="fas fa-check-circle" style="font-size: 2rem; color: #34a853; margin-bottom: 1rem;"></i>
                                <h6 class="text-white fw-bold">Reklama bola úspešne vytvorená</h6>
                                <p style="color: rgba(255,255,255,0.5); font-size: 0.82rem;">Bude zobrazená po indexácii v systéme Google Ads.</p>
                            </div>`;
                        }
                    } else {
                        showToast('Chyba: ' + (data.error || data.message), 'error');
                        btn.innerHTML = origText;
                        btn.disabled = false;
                    }
                })
                .catch(() => {
                    showToast('Chyba spojenia.', 'error');
                    btn.innerHTML = origText;
                    btn.disabled = false;
                });
        });
    }

    // ═══════════════════════════════════════════════════════
    // SYNC METRICS FROM GOOGLE ADS
    // ═══════════════════════════════════════════════════════
    function initSyncMetrics() {
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('#btnSyncMetrics');
            if (!btn) return;

            const origHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Synchronizujem...';
            btn.disabled = true;

            fetch('/api/superadmin/google_ads/sync_metrics', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken() }
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        const count = (data.data && data.data.synced) || 0;
                        showToast('Synchronizácia dokončená! (' + count + ' záznamov)', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast('Chyba: ' + (data.error || data.message), 'error');
                        btn.innerHTML = origHtml;
                        btn.disabled = false;
                    }
                })
                .catch(() => {
                    showToast('Chyba spojenia pri synchronizácii.', 'error');
                    btn.innerHTML = origHtml;
                    btn.disabled = false;
                });
        });
    }

    // ═══════════════════════════════════════════════════════
    // MISC BUTTONS
    // ═══════════════════════════════════════════════════════
    function initMiscButtons() {
        document.addEventListener('click', (e) => {
            const btnReload = e.target.closest('#btnReloadPage');
            if (btnReload) {
                location.reload();
                return;
            }

            const btnViewAll = e.target.closest('#btnViewAllCampaigns');
            if (btnViewAll) {
                const tab = qs('[data-tab=campaigns]');
                if (tab) tab.click();
            }
        });
    }

    // ═══════════════════════════════════════════════════════
    // INITIALIZATION
    // ═══════════════════════════════════════════════════════
    function init() {
        // Observers for AJAX reloads
        const observer = new MutationObserver((mutations) => {
            for (const m of mutations) {
                if (m.addedNodes.length) {
                    const canvas = document.getElementById('gadsPerformanceChart');
                    if (canvas && !canvas.classList.contains('chart-initialized')) {
                        canvas.classList.add('chart-initialized');
                        initMainChart();
                        window.__gadsPerfChartsInit = false; // reset so performance charts can re-init
                    }
                }
            }
        });
        observer.observe(document.body, { childList: true, subtree: true });

        // Only run charts initially if on the Google Ads page
        if (qs('#googleAdsManager')) {
            const canvas = document.getElementById('gadsPerformanceChart');
            if (canvas) canvas.classList.add('chart-initialized');
            initMainChart();
        }

        // Initialize all delegated events
        initTabs();
        initTableSorting();
        initTableFiltering();
        initCreateCampaign();
        initViewAds();
        initViewMetrics();
        initStatusChange();
        initCreateAdInline();
        initSyncMetrics();
        initMiscButtons();
    }

    // Run on DOM ready or immediately if already ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    window.addEventListener("lavdin:pageLoaded", () => {
        window.__gadsPerfChartsInit = false;
        if (document.querySelector("#googleAdsManager")) initMainChart();
    });
})();
