<?php



/**
 * View: Superadmin/google_ads
 * Superadmin Google Ads Performance Dashboard
 *
 * Architectural Role:
 * Google Ads API performance dashboard reporting conversion rates, ad spend, and cost per acquisition.
 *
 * Layout Mode:
 * Layout/master.php (with $is_superadmin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminGoogleAdsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Superadmin_google_ads_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $campaigns             Google Ads active campaigns and performance data
 * @var string         $current_csrf_token    CSRF protection token
 * @var array          $totals                Platform-wide metric totals
 */

if (!defined('IN_LAVDIN')) {
    exit;
} // phpcs:ignore Generic.ControlStructures.InlineControlStructure.NotAllowed
// phpcs:disable Generic.Files.LineLength.TooLong

// Pre-calculate derived metrics
$totalClicks = $totals['total_clicks'] ?? 0;
$totalImpressions = $totals['total_impressions'] ?? 0;
$totalCost = $totals['total_cost'] ?? 0;
$totalConversions = $totals['total_conversions'] ?? 0;
$avgCtr = $totalImpressions > 0 ? ($totalClicks / $totalImpressions) * 100 : 0;
$avgCpc = $totalClicks > 0 ? $totalCost / $totalClicks : 0;
$avgCpa = $totalConversions > 0 ? $totalCost / $totalConversions : 0;
$activeCampaigns = 0;
$pausedCampaigns = 0;
foreach ($campaigns as $c) {
    if ($c['status'] === 'ENABLED') {
        $activeCampaigns++;
    } // phpcs:ignore Generic.ControlStructures.InlineControlStructure.NotAllowed, Generic.Files.LineLength.TooLong
    elseif ($c['status'] === 'PAUSED') {
        $pausedCampaigns++;
    } // phpcs:ignore Generic.ControlStructures.InlineControlStructure.NotAllowed, Generic.Files.LineLength.TooLong
}
?>

<style <?= defined('APP_ARMOR') ? APP_ARMOR : null; ?>>
/* ═══════════════════════════════════════════════════════
GOOGLE ADS MANAGER — PREMIUM DARK THEME STYLES
═══════════════════════════════════════════════════════ */
.gads-hero {
position: relative;
padding: 2.5rem 2rem;
border-radius: 0.5rem;
overflow: hidden;
background: linear-gradient(135deg, rgba(66, 133, 244, 0.12) 0%, rgba(15, 157, 88, 0.08) 35%, rgba(244, 180, 0, 0.06)
65%, rgba(219, 68, 55, 0.1) 100%);
border: 1px solid rgba(66, 133, 244, 0.18);
margin-bottom: 2rem;
}

.gads-hero::before {
content: '';
position: absolute;
top: -50%;
right: -20%;
width: 60%;
height: 200%;
background: radial-gradient(ellipse at center, rgba(66, 133, 244, 0.06) 0%, transparent 70%);
pointer-events: none;
}

.gads-hero-title {
font-size: clamp(1.8rem, 4vw, 2.4rem);
font-weight: 800;
letter-spacing: -1px;
color: var(--color-text-main);
}

.gads-hero-title .google-g {
color: #4285f4;
}

.gads-hero-title .google-o1 {
color: #ea4335;
}

.gads-hero-title .google-o2 {
color: #fbbc05;
}

.gads-hero-title .google-l {
color: #4285f4;
}

.gads-hero-title .google-e {
color: #34a853;
}

.gads-hero-sub {
color: var(--color-text-muted);
font-weight: 400;
font-size: 0.95rem;
max-width: 600px;
}

.text-main {
color: var(--color-text-main) !important;
}

.text-muted {
color: var(--color-text-muted) !important;
}

/* Tabs */
.gads-tabs {
display: flex;
gap: 4px;
background: var(--color-bg-card);
border-radius: 0.5rem;
padding: 4px;
border: 1px solid var(--color-border);
margin-bottom: 2rem;
overflow-x: auto;
}

.gads-tab {
padding: 10px 22px;
border-radius: 0.5rem;
font-size: 0.85rem;
font-weight: 600;
color: var(--color-text-muted);
cursor: pointer;
transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
border: none;
background: transparent;
white-space: nowrap;
display: flex;
align-items: center;
gap: 8px;
}

.gads-tab:hover {
color: var(--color-text-muted);
background: var(--color-bg-subtle);
}

.gads-tab.active {
background: rgba(66, 133, 244, 0.15);
color: #4285f4;
box-shadow: 0 2px 12px rgba(66, 133, 244, 0.15);
}

.gads-tab .tab-count {
background: var(--color-bg-subtle);
border-radius: 0.5rem;
padding: 1px 8px;
font-size: 0.72rem;
font-weight: 700;
}

.gads-tab.active .tab-count {
background: rgba(66, 133, 244, 0.25);
color: #93bbfc;
}

.gads-tab-panel {
display: none;
}

.gads-tab-panel.active {
display: block;
animation: gadsFadeIn 0.4s ease;
}

@keyframes gadsFadeIn {
from {
opacity: 0;
transform: translateY(8px);
}

to {
opacity: 1;
transform: translateY(0);
}
}

/* KPI Cards */
.gads-kpi-grid {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
gap: 1rem;
margin-bottom: 2rem;
}

.gads-kpi {
background: var(--color-bg-card);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
padding: 1.5rem;
position: relative;
overflow: hidden;
transition: all 0.3s ease;
}

.gads-kpi:hover {
border-color: var(--color-border);
transform: translateY(-2px);
box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
}

.gads-kpi::after {
content: '';
position: absolute;
top: 0;
left: 0;
width: 100%;
height: 3px;
border-radius: 0.5rem 0.5rem 0 0;
}

.gads-kpi.kpi-blue::after {
background: linear-gradient(90deg, #4285f4, #93bbfc);
}

.gads-kpi.kpi-green::after {
background: linear-gradient(90deg, #34a853, #81c995);
}

.gads-kpi.kpi-red::after {
background: linear-gradient(90deg, #ea4335, #f28b82);
}

.gads-kpi.kpi-yellow::after {
background: linear-gradient(90deg, #fbbc05, #fdd663);
}

.gads-kpi.kpi-purple::after {
background: linear-gradient(90deg, #a855f7, #d8b4fe);
}

.gads-kpi.kpi-cyan::after {
background: linear-gradient(90deg, #06b6d4, #67e8f9);
}

.gads-kpi.kpi-orange::after {
background: linear-gradient(90deg, #f97316, #fdba74);
}

.gads-kpi-icon {
width: 44px;
height: 44px;
display: flex;
align-items: center;
justify-content: center;
border-radius: 0.5rem;
font-size: 1.1rem;
margin-bottom: 1rem;
}

.gads-kpi-label {
color: var(--color-text-muted);
font-size: 0.72rem;
font-weight: 700;
text-transform: uppercase;
letter-spacing: 1px;
margin-bottom: 6px;
}

.gads-kpi-value {
color: var(--color-text-main);
font-size: 1.6rem;
font-weight: 800;
letter-spacing: -0.5px;
line-height: 1;
}

.gads-kpi-change {
display: inline-flex;
align-items: center;
gap: 3px;
font-size: 0.72rem;
font-weight: 700;
margin-top: 8px;
padding: 2px 8px;
border-radius: 0.5rem;
}

.gads-kpi-change.positive {
background: rgba(52, 168, 83, 0.12);
color: #34a853;
}

.gads-kpi-change.negative {
background: rgba(234, 67, 53, 0.12);
color: #ea4335;
}

.gads-kpi-change.neutral {
background: var(--color-bg-subtle);
color: var(--color-text-muted);
}

/* Chart section */
.gads-chart-card {
background: var(--color-bg-card);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
padding: 1.75rem;
margin-bottom: 2rem;
}

.gads-chart-header {
display: flex;
align-items: center;
justify-content: space-between;
margin-bottom: 1.5rem;
flex-wrap: wrap;
gap: 1rem;
}

.gads-chart-title {
font-size: 1.05rem;
font-weight: 700;
color: var(--color-text-main);
}

.gads-chart-filters {
display: flex;
gap: 4px;
background: var(--color-bg-card);
border-radius: 0.5rem;
padding: 3px;
}

.gads-chart-filter {
padding: 6px 14px;
border-radius: 8px;
font-size: 0.75rem;
font-weight: 600;
color: var(--color-text-muted);
cursor: pointer;
border: none;
background: transparent;
transition: all 0.2s ease;
}

.gads-chart-filter:hover {
color: var(--color-text-muted);
}

.gads-chart-filter.active {
background: rgba(66, 133, 244, 0.15);
color: #4285f4;
}

/* Campaign table */
.gads-table-card {
background: var(--color-bg-card);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
overflow: hidden;
}

.gads-table-header {
padding: 1.5rem 1.75rem;
display: flex;
align-items: center;
justify-content: space-between;
flex-wrap: wrap;
gap: 1rem;
border-bottom: 1px solid var(--color-border);
}

.gads-table {
width: 100%;
border-collapse: separate;
border-spacing: 0;
}

.gads-table thead th {
padding: 12px 16px;
font-size: 0.7rem;
font-weight: 700;
text-transform: uppercase;
letter-spacing: 1px;
color: var(--color-text-muted);
border-bottom: 1px solid var(--color-border);
cursor: pointer;
user-select: none;
transition: color 0.2s;
white-space: nowrap;
}

.gads-table thead th:hover {
color: var(--color-text-muted);
}

.gads-table thead th.sorted {
color: #4285f4;
}

.gads-table tbody tr {
transition: background 0.2s ease;
}

.gads-table tbody tr:hover {
background: var(--color-bg-card);
}

.gads-table tbody td {
padding: 14px 16px;
font-size: 0.85rem;
color: var(--color-text-muted);
border-bottom: 1px solid var(--color-border);
vertical-align: middle;
}

/* Status badges */
.gads-status {
display: inline-flex;
align-items: center;
gap: 5px;
padding: 4px 12px;
border-radius: 0.5rem;
font-size: 0.72rem;
font-weight: 700;
cursor: pointer;
transition: all 0.2s;
}

.gads-status.enabled {
background: rgba(52, 168, 83, 0.12);
color: #34a853;
border: 1px solid rgba(52, 168, 83, 0.2);
}

.gads-status.paused {
background: rgba(251, 188, 5, 0.12);
color: #fbbc05;
border: 1px solid rgba(251, 188, 5, 0.2);
}

.gads-status.removed {
background: rgba(234, 67, 53, 0.12);
color: #ea4335;
border: 1px solid rgba(234, 67, 53, 0.2);
}

.gads-status:hover {
filter: brightness(1.2);
transform: scale(1.02);
}

.gads-status .status-dot {
width: 6px;
height: 6px;
border-radius: 50%;
}

.gads-status.enabled .status-dot {
background: #34a853;
}

.gads-status.paused .status-dot {
background: #fbbc05;
}

.gads-status.removed .status-dot {
background: #ea4335;
}

/* Campaign mini metric bars */
.gads-mini-metric {
display: flex;
flex-direction: column;
gap: 2px;
}

.gads-mini-metric .val {
font-weight: 700;
font-size: 0.88rem;
}

.gads-mini-metric .sub {
font-size: 0.65rem;
color: var(--color-text-muted);
font-weight: 600;
}

/* Micro bar chart in table */
.gads-micro-bar {
width: 60px;
height: 4px;
background: var(--color-bg-subtle);
border-radius: 4px;
overflow: hidden;
margin-top: 4px;
}

.gads-micro-bar .fill {
height: 100%;
border-radius: 4px;
transition: width 0.6s ease;
}

/* Budget progress bar */
.gads-budget-bar {
width: 80px;
height: 6px;
background: var(--color-bg-subtle);
border-radius: 6px;
overflow: hidden;
}

.gads-budget-bar .fill {
height: 100%;
border-radius: 6px;
background: linear-gradient(90deg, #4285f4, #34a853);
}

/* Action buttons */
.gads-action-btn {
width: 32px;
height: 32px;
display: inline-flex;
align-items: center;
justify-content: center;
border-radius: 8px;
border: 1px solid var(--color-border);
background: transparent;
color: var(--color-text-muted);
font-size: 0.78rem;
transition: all 0.2s;
cursor: pointer;
}

.gads-action-btn:hover {
background: rgba(66, 133, 244, 0.1);
color: #4285f4;
border-color: rgba(66, 133, 244, 0.2);
}

/* Summary row */
.gads-summary-row {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
gap: 1rem;
margin-bottom: 2rem;
}

.gads-summary-item {
background: var(--color-bg-card);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
padding: 1.25rem;
display: flex;
align-items: center;
gap: 14px;
}

.gads-summary-icon {
width: 48px;
height: 48px;
border-radius: 0.5rem;
display: flex;
align-items: center;
justify-content: center;
font-size: 1.2rem;
}

/* Modal overrides */
.gads-modal .modal-content {
background: var(--color-bg-surface);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
}

.gads-modal .modal-header {
border-bottom: 1px solid var(--color-border);
padding: 1.5rem 2rem;
}

.gads-modal .modal-body {
padding: 2rem;
}

.gads-modal .modal-footer {
border-top: 1px solid var(--color-border);
padding: 1.25rem 2rem;
}

.gads-input {
background: var(--color-bg-card) !important;
border: 1px solid var(--color-border) !important;
border-radius: 0.5rem !important;
color: var(--color-text-main) !important;
padding: 10px 14px !important;
font-size: 0.88rem !important;
transition: all 0.2s !important;
}

.gads-input:focus {
background: var(--color-bg-subtle) !important;
border-color: rgba(66, 133, 244, 0.4) !important;
box-shadow: 0 0 0 3px rgba(66, 133, 244, 0.08) !important;
}

.gads-input::placeholder {
color: var(--color-text-muted) !important;
}

.gads-label {
color: var(--color-text-muted);
font-weight: 600;
font-size: 0.8rem;
margin-bottom: 6px;
}

/* Google brand button */
.gads-btn-google {
background: linear-gradient(135deg, #4285f4, #356ac3);
color: var(--color-text-main);
border: none;
border-radius: 0.5rem;
padding: 10px 24px;
font-weight: 700;
font-size: 0.88rem;
cursor: pointer;
transition: all 0.3s ease;
display: inline-flex;
align-items: center;
gap: 8px;
}

.gads-btn-google:hover {
transform: translateY(-1px);
box-shadow: 0 6px 20px rgba(66, 133, 244, 0.3);
color: var(--color-text-main);
}

.gads-btn-outline {
background: transparent;
border: 1px solid var(--color-border);
border-radius: 0.5rem;
color: var(--color-text-muted);
padding: 8px 18px;
font-weight: 600;
font-size: 0.82rem;
cursor: pointer;
transition: all 0.2s;
display: inline-flex;
align-items: center;
gap: 6px;
}

.gads-btn-outline:hover {
background: var(--color-bg-card);
border-color: var(--color-border);
color: var(--color-text-main);
}

/* Settings cards */
.gads-settings-grid {
display: grid;
grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
gap: 1.25rem;
}

.gads-settings-card {
background: var(--color-bg-card);
border: 1px solid var(--color-border);
border-radius: 0.5rem;
padding: 1.75rem;
transition: all 0.2s;
}

.gads-settings-card:hover {
border-color: var(--color-border);
}

.gads-settings-card h6 {
color: var(--color-text-main);
font-weight: 700;
font-size: 0.95rem;
margin-bottom: 4px;
}

.gads-settings-card .desc {
color: var(--color-text-muted);
font-size: 0.78rem;
margin-bottom: 1rem;
}

/* Empty state */
.gads-empty {
text-align: center;
padding: 4rem 2rem;
}

.gads-empty-icon {
width: 80px;
height: 80px;
border-radius: 50%;
background: rgba(66, 133, 244, 0.08);
display: flex;
align-items: center;
justify-content: center;
margin: 0 auto 1.5rem;
font-size: 2rem;
color: rgba(66, 133, 244, 0.4);
}

/* Responsive */
@media (max-width: 768px) {
.gads-hero {
padding: 1.5rem 1.25rem;
}

.gads-kpi-grid {
grid-template-columns: repeat(2, 1fr);
}

.gads-table-card {
border-radius: 0.5rem;
}

.gads-table {
font-size: 0.78rem;
}

.gads-tabs {
gap: 2px;
}

.gads-tab {
padding: 8px 14px;
font-size: 0.78rem;
}
}
</style>

<div class="container-fluid pt-4 mt-lg-3 mt-2 pb-5 dash-fade-in" id="googleAdsManager">

    <!-- ═══ HERO HEADER ═══ -->
    <div class="gads-hero">
        <div class="position-relative z-1">
            <div class="d-flex flex-column flex-md-row justify-content-between
           align-items-start align-items-md-center gap-3">
                <div>
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-3" style="background: rgba(66, 133, 244, 0.1); font-size: 0.72rem; font-weight: 700;
                        letter-spacing: 1px; text-transform: uppercase; color: #4285f4;">
                        <i class="fas fa-satellite-dish"></i> Správca kampaní
                    </div>
                    <h1 class="gads-hero-title mb-2">
                        <span class="google-g">G</span><span class="google-o1">o</span>
                        <span class="google-o2">o</span><span class="google-g">g</span>
                        <span class="google-l">l</span><span class="google-e">e</span>
                        Ads Manager
                    </h1>
                    <p class="gads-hero-sub mb-0">
                        Pokročilá správa kampaní, rozpočtov, reklám a výkonnostných metrík. Všetko na jednom mieste.
                    </p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="gads-btn-google" id="btnCreateCampaignNew">
                        <i class="fas fa-plus"></i> Nová kampaň
                    </button>
                    <button class="gads-btn-outline" id="btnSyncMetrics"
                        title="Synchronizovať metriky z Google Ads (posledných 30 dní)">
                        <i class="fas fa-cloud-download-alt"></i> Sync z Google
                    </button>
                    <button class="gads-btn-outline" id="btnReloadPage">
                        <i class="fas fa-sync-alt"></i> Obnoviť
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══ TABS ═══ -->
    <div class="gads-tabs" id="gadsTabs">
        <button class="gads-tab active" data-tab="overview">
            <i class="fas fa-chart-area"></i> Prehľad
        </button>
        <button class="gads-tab" data-tab="campaigns">
            <i class="fas fa-bullhorn"></i> Kampane
            <span class="tab-count"><?= count($campaigns) ?></span>
        </button>
        <button class="gads-tab" data-tab="performance">
            <i class="fas fa-chart-line"></i> Výkonnosť
        </button>
        <button class="gads-tab" data-tab="settings">
            <i class="fas fa-cog"></i> Nastavenia
        </button>
    </div>

    <!-- ═══════════════════════════════════════════════════
         TAB 1: OVERVIEW / PREHĽAD
         ═══════════════════════════════════════════════════ -->
    <div class="gads-tab-panel active" id="panel-overview">

        <!-- KPI Row -->
        <div class="gads-kpi-grid">
            <div class="gads-kpi kpi-blue">
                <div class="gads-kpi-icon" style="background: rgba(66, 133, 244, 0.1); color: #4285f4;">
                    <i class="fas fa-mouse-pointer"></i>
                </div>
                <div class="gads-kpi-label">Celkové kliknutia</div>
                <div class="gads-kpi-value">
                    <?= number_format($totalClicks, 0, ',', ' ') ?>
                </div>
                <div class="gads-kpi-change neutral"><i class="fas fa-minus"></i> Celkovo</div>
            </div>
            <div class="gads-kpi kpi-purple">
                <div class="gads-kpi-icon" style="background: rgba(168, 85, 247, 0.1); color: #a855f7;">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="gads-kpi-label">Zobrazenia</div>
                <div class="gads-kpi-value">
                    <?= number_format($totalImpressions, 0, ',', ' ') ?>
                </div>
                <div class="gads-kpi-change neutral"><i class="fas fa-minus"></i> Celkovo</div>
            </div>
            <div class="gads-kpi kpi-red">
                <div class="gads-kpi-icon" style="background: rgba(234, 67, 53, 0.1); color: #ea4335;">
                    <i class="fas fa-euro-sign"></i>
                </div>
                <div class="gads-kpi-label">Celkové náklady</div>
                <div class="gads-kpi-value">
                    <?= number_format($totalCost, 2, ',', ' ') ?>
                    €</div>
                <div class="gads-kpi-change negative"><i class="fas fa-arrow-down"></i> Náklad</div>
            </div>
            <div class="gads-kpi kpi-green">
                <div class="gads-kpi-icon" style="background: rgba(52, 168, 83, 0.1); color: #34a853;">
                    <i class="fas fa-bullseye"></i>
                </div>
                <div class="gads-kpi-label">Konverzie</div>
                <div class="gads-kpi-value">
                    <?= number_format($totalConversions, 1, ',', ' ') ?>
                </div>
                <div class="gads-kpi-change positive"><i class="fas fa-arrow-up"></i> Ciele</div>
            </div>
            <div class="gads-kpi kpi-cyan">
                <div class="gads-kpi-icon" style="background: rgba(6, 182, 212, 0.1); color: #06b6d4;">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="gads-kpi-label">Priem. CTR</div>
                <div class="gads-kpi-value">
                    <?= number_format($avgCtr, 2, ',', ' ') ?>%
                </div>
                <div class="gads-kpi-change neutral"><i class="fas fa-equals"></i> Priemer</div>
            </div>
            <div class="gads-kpi kpi-yellow">
                <div class="gads-kpi-icon" style="background: rgba(251, 188, 5, 0.1); color: #fbbc05;">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="gads-kpi-label">Priem. CPC</div>
                <div class="gads-kpi-value">
                    <?= number_format($avgCpc, 2, ',', ' ') ?>
                    €</div>
                <div class="gads-kpi-change neutral"><i class="fas fa-equals"></i> Priemer</div>
            </div>
            <div class="gads-kpi kpi-orange">
                <div class="gads-kpi-icon" style="background: rgba(249, 115, 22, 0.1); color: #f97316;">
                    <i class="fas fa-funnel-dollar"></i>
                </div>
                <div class="gads-kpi-label">Priem. CPA</div>
                <div class="gads-kpi-value">
                    <?= number_format($avgCpa, 2, ',', ' ') ?>
                    €</div>
                <div class="gads-kpi-change neutral"><i class="fas fa-equals"></i> Priemer</div>
            </div>
        </div>

        <!-- Summary Counts -->
        <div class="gads-summary-row">
            <div class="gads-summary-item">
                <div class="gads-summary-icon" style="background: rgba(52, 168, 83, 0.1); color: #34a853;">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div>
                    <div class="fw-bold text-main" style="font-size: 1.3rem;">
                        <?= $activeCampaigns ?></div>
                    <div style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Aktívne kampane
                    </div>
                </div>
            </div>
            <div class="gads-summary-item">
                <div class="gads-summary-icon" style="background: rgba(251, 188, 5, 0.1); color: #fbbc05;">
                    <i class="fas fa-pause-circle"></i>
                </div>
                <div>
                    <div class="fw-bold text-main" style="font-size: 1.3rem;">
                        <?= $pausedCampaigns ?></div>
                    <div style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Pozastavené
                        kampane</div>
                </div>
            </div>
            <div class="gads-summary-item">
                <div class="gads-summary-icon" style="background: rgba(66, 133, 244, 0.1); color: #4285f4;">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div>
                    <div class="fw-bold text-main" style="font-size: 1.3rem;">
                        <?= count($campaigns) ?></div>
                    <div style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Celkovo kampaní
                    </div>
                </div>
            </div>
        </div>

        <!-- Chart -->
        <div class="gads-chart-card">
            <div class="gads-chart-header">
                <div>
                    <div class="gads-chart-title"><i class="fas fa-chart-area text-primary me-2"></i>Výkonnosť za
                        posledných 30 dní</div>
                    <div style="color: var(--color-text-muted); font-size: 0.75rem; margin-top: 4px;">Agregované dáta zo
                        všetkých kampaní</div>
                </div>
                <div class="gads-chart-filters" id="chartMetricFilters">
                    <button class="gads-chart-filter active" data-metric="clicks">Kliknutia</button>
                    <button class="gads-chart-filter" data-metric="impressions">Zobrazenia</button>
                    <button class="gads-chart-filter" data-metric="costs">Náklady</button>
                    <button class="gads-chart-filter" data-metric="conversions">Konverzie</button>
                </div>
            </div>
            <div style="position: relative; height: 320px;">
                <canvas id="gadsPerformanceChart"></canvas>
            </div>
        </div>

        <!-- Quick Campaign Table -->
        <div class="gads-table-card">
            <div class="gads-table-header">
                <div>
                    <div class="fw-bold text-main" style="font-size: 1rem;">Top kampane</div>
                    <div style="color: var(--color-text-muted); font-size: 0.75rem;">Zoradené podľa kliknutí</div>
                </div>
                <button class="gads-btn-outline" id="btnViewAllCampaigns">
                    <i class="fas fa-list"></i> Všetky kampane
                </button>
            </div>
            <div class="table-responsive">
                <table class="gads-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 1.75rem;">Kampaň</th>
                            <th>Status</th>
                            <th>Kliknutia</th>
                            <th>Zobrazenia</th>
                            <th>Náklady</th>
                            <th>CTR</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($campaigns)) : ?>
                        <tr>
                            <td colspan="6">
                                <div class="gads-empty">
                                    <div class="gads-empty-icon"><i class="fab fa-google"></i></div>
                                    <h5 class="text-main fw-bold mb-2">Žiadne kampane</h5>
                                    <p style="color: var(--color-text-muted); font-size: 0.85rem;">
                                        Vytvorte svoju prvú Google Ads kampaň a začnite oslovovať zákazníkov.
                                    </p>
                                    <button class="gads-btn-google mt-2" id="btnCreateFirstCampaign">
                                        <i class="fas fa-plus"></i> Vytvoriť kampaň
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php else :
                            // Sort by clicks for overview (top 5)
                            $sortedCampaigns = $campaigns;
                            usort($sortedCampaigns, function ($a, $b) {
                                return ($b['total_clicks'] ?? 0) - ($a['total_clicks'] ?? 0);
                            });
                            $topCampaigns = array_slice($sortedCampaigns, 0, 5);
                            foreach ($topCampaigns as $camp) :
                                $campClicks = $camp['total_clicks'] ?? 0;
                                $campImps = $camp['total_impressions'] ?? 0;
                                $campCost = $camp['total_cost'] ?? 0;
                                $campCtr = $campImps > 0 ? ($campClicks / $campImps) * 100 : 0;
                                $statusClass = strtolower($camp['status']); ?>
                        <tr>
                            <td style="padding-left: 1.75rem;">
                                <div class="fw-bold" style="font-size: 0.88rem;">
                                    <?= htmlspecialchars($camp['name']) ?>
                                </div>
                                <div style="color: var(--color-text-muted); font-size: 0.7rem;">
                                    <?= htmlspecialchars($camp['company_name'] ?? 'Lavdin (Globálna)') ?>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="gads-status <?= $statusClass ?>">
                                    <span class="status-dot"></span>
                                    <?= htmlspecialchars($camp['status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="gads-mini-metric">
                                    <span
                                        class="val"><?= number_format($campClicks, 0, ',', ' ') ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="gads-mini-metric">
                                    <span
                                        class="val"><?= number_format($campImps, 0, ',', ' ') ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="fw-bold"
                                    style="color: #ea4335;"><?= number_format($campCost, 2, ',', ' ') ?>
                                    €</span>
                            </td>
                            <td>
                                <span class="fw-bold"
                                    style="color: #06b6d4;"><?= number_format($campCtr, 2, ',') ?>%</span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         TAB 2: CAMPAIGNS / KAMPANE
         ═══════════════════════════════════════════════════ -->
    <div class="gads-tab-panel" id="panel-campaigns">
        <div class="gads-table-card">
            <div class="gads-table-header">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <div>
                        <div class="fw-bold text-main" style="font-size: 1.05rem;">
                            <i class="fas fa-bullhorn text-primary me-2"></i>Všetky kampane
                        </div>
                        <div style="color: var(--color-text-muted); font-size: 0.75rem;">
                            Kompletný zoznam s detailnými metrikami
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <div class="position-relative">
                        <i class="fas fa-search position-absolute" style="left: 12px; top: 50%; transform: translateY(-50%);
                        color: var(--color-text-muted); font-size: 0.78rem;"></i>
                        <input type="text" class="gads-input" id="campaignSearchInput" placeholder="Hľadať kampaň..."
                            style="padding-left: 34px !important; width: 200px;">
                    </div>
                    <select class="gads-input" id="campaignStatusFilter" style="width: auto; min-width: 130px;">
                        <option value="all">Všetky statusy</option>
                        <option value="ENABLED">Aktívne</option>
                        <option value="PAUSED">Pozastavené</option>
                    </select>
                    <button class="gads-btn-google" id="btnCreateCampaignNew2">
                        <i class="fas fa-plus"></i> Nová kampaň
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="gads-table" id="fullCampaignsTable">
                    <thead>
                        <tr>
                            <th style="padding-left: 1.75rem;" data-sort="name">Kampaň
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="status">Status
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="budget">Denný rozpočet
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="clicks">Kliknutia
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="impressions">Zobrazenia
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="cost">Náklady
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="ctr">CTR
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="cpc">CPC
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="conversions">Konverzie
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th data-sort="date">Dátum
                                <i class="fas fa-sort" style="opacity: 0.3;"></i>
                            </th>
                            <th class="text-end" style="padding-right: 1.75rem;">Akcie</th>
                        </tr>
                    </thead>
                    <tbody id="campaignsTableBody">
                        <?php if (empty($campaigns)) : ?>
                        <tr class="gads-empty-row">
                            <td colspan="11">
                                <div class="gads-empty">
                                    <div class="gads-empty-icon"><i class="fab fa-google"></i></div>
                                    <h5 class="text-main fw-bold mb-2">Žiadne kampane</h5>
                                    <p style="color: var(--color-text-muted);">
                                        Ešte neboli vytvorené žiadne kampane.
                                    </p>
                                </div>
                            </td>
                        </tr>
                        <?php else : ?>
                        <?php
                            // Find max clicks for micro-bar scaling
                            $maxClicks = max(array_column($campaigns, 'total_clicks') ?: [1]);
                            foreach ($campaigns as $camp) :
                                $campClicks = $camp['total_clicks'] ?? 0;
                                $campImps = $camp['total_impressions'] ?? 0;
                                $campCost = $camp['total_cost'] ?? 0;
                                $campConv = $camp['total_conversions'] ?? 0;
                                $campCtr = $campImps > 0 ? ($campClicks / $campImps) * 100 : 0;
                                $campCpc = $campClicks > 0 ? $campCost / $campClicks : 0;
                                $campBudget = $camp['daily_budget_micros'] / 1000000;
                                $statusClass = strtolower($camp['status']);
                                $clicksBarWidth = $maxClicks > 0 ? ($campClicks / $maxClicks) * 100 : 0;
                                ?>
                        <tr class="campaign-row align-middle"
                            data-name="<?= htmlspecialchars(strtolower($camp['name'])) ?>"
                            data-status="<?= htmlspecialchars($camp['status']) ?>"
                            data-clicks="<?= $campClicks ?>"
                            data-impressions="<?= $campImps ?>"
                            data-cost="<?= $campCost ?>"
                            data-ctr="<?= $campCtr ?>"
                            data-cpc="<?= $campCpc ?>"
                            data-conversions="<?= $campConv ?>"
                            data-budget="<?= $campBudget ?>"
                            data-date="<?= $camp['created_at'] ?>"
                            data-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>">
                            <td style="padding-left: 1.75rem;">
                                <div class="fw-bold" style="font-size: 0.88rem;">
                                    <?= htmlspecialchars($camp['name']) ?>
                                </div>
                                <div style="color: var(--color-text-muted); font-size: 0.68rem;">
                                    <?= htmlspecialchars($camp['company_name'] ?? 'Lavdin (Globálna)') ?>
                                    <span class="ms-1" style="opacity: 0.5;">ID:
                                        <?= htmlspecialchars($camp['campaign_id']) ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <span
                                        class="gads-status <?= $statusClass ?>"
                                        data-bs-toggle="dropdown">
                                        <span class="status-dot"></span>
                                        <?= htmlspecialchars($camp['status']) ?>
                                        <i class="fas fa-chevron-down ms-1" style="font-size: 0.55rem;"></i>
                                    </span>
                                    <ul class="dropdown-menu " style="
                                            border: 1px solid var(--color-border);">
                                        <li>
                                            <a class="dropdown-item btn-change-status" href="#"
                                                data-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>"
                                                data-status="ENABLED">
                                                <i class="fas fa-play text-success me-2"></i>
                                                Aktivovať
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item btn-change-status" href="#" d
                                                ata-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>"
                                                data-status="PAUSED">
                                                <i class="fas fa-pause text-warning me-2"></i>
                                                Pozastaviť
                                            </a>
                                        </li>
                                        <li>
                                            <hr class="dropdown-divider border-secondary">
                                        </li>
                                        <li><a class="dropdown-item btn-change-status text-danger" href="#"
                                                data-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>"
                                                data-status="REMOVED"><i class="fas fa-trash me-2"></i> Odstrániť</a>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                            <td>
                                <div class="fw-medium">
                                    <?= number_format($campBudget, 2, ',', ' ') ?>
                                    €</div>
                                <div class="gads-budget-bar mt-1">
                                    <div class="fill"
                                        style="width: <?= min(100, ($campCost / max(0.01, $campBudget)) * 100) ?>%;">
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="gads-mini-metric">
                                    <span
                                        class="val"><?= number_format($campClicks, 0, ',', ' ') ?></span>
                                    <div class="gads-micro-bar">
                                        <div class="fill"
                                            style="width: <?= $clicksBarWidth ?>%; background: #4285f4;">
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="fw-medium"><?= number_format($campImps, 0, ',', ' ') ?></span>
                            </td>
                            <td>
                                <span class="fw-bold"
                                    style="color: #ea4335;"><?= number_format($campCost, 2, ',', ' ') ?>
                                    €</span>
                            </td>
                            <td>
                                <span class="fw-bold"
                                    style="color: <?= $campCtr > 2 ? '#34a853' : ($campCtr > 0.5 ? '#fbbc05' : '#ea4335') ?>;">
                                    <?= number_format($campCtr, 2, ',') ?>%
                                </span>
                            </td>
                            <td>
                                <span
                                    class="fw-medium"><?= number_format($campCpc, 2, ',', ' ') ?>
                                    €</span>
                            </td>
                            <td>
                                <span class="fw-bold"
                                    style="color: #34a853;"><?= number_format($campConv, 1, ',', ' ') ?></span>
                            </td>
                            <td>
                                <span
                                    style="color: var(--color-text-muted); font-size: 0.78rem;"><?= date('d.m.Y', strtotime($camp['created_at'])) ?></span>
                            </td>
                            <td class="text-end" style="padding-right: 1.75rem;">
                                <div class="d-flex gap-1 justify-content-end">
                                    <button class="gads-action-btn btn-view-ads" title="Zobraziť reklamy"
                                        data-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>"
                                        data-campaign-name="<?= htmlspecialchars($camp['name']) ?>">
                                        <i class="fas fa-ad"></i>
                                    </button>
                                    <button class="gads-action-btn btn-view-metrics" title="Detailné metriky"
                                        data-campaign-id="<?= htmlspecialchars($camp['campaign_id']) ?>"
                                        data-campaign-name="<?= htmlspecialchars($camp['name']) ?>">
                                        <i class="fas fa-chart-bar"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         TAB 3: PERFORMANCE / VÝKONNOSŤ
         ═══════════════════════════════════════════════════ -->
    <div class="gads-tab-panel" id="panel-performance">
        <!-- Dual Chart Area -->
        <div class="row g-4 mb-4">
            <div class="col-lg-8">
                <div class="gads-chart-card" style="height: 100%;">
                    <div class="gads-chart-header">
                        <div class="gads-chart-title">
                            <i class="fas fa-chart-line text-primary me-2"></i>
                            Trendy kliknutí a zobrazení
                        </div>
                    </div>
                    <div style="position: relative; height: 300px;">
                        <canvas id="gadsTrendChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="gads-chart-card" style="height: 100%;">
                    <div class="gads-chart-header">
                        <div class="gads-chart-title">
                            <i class="fas fa-chart-pie text-success me-2"></i>
                            Rozdelenie nákladov
                        </div>
                    </div>
                    <div style="position: relative; height: 300px;">
                        <canvas id="gadsCostPieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cost chart -->
        <div class="gads-chart-card">
            <div class="gads-chart-header">
                <div>
                    <div class="gads-chart-title"><i class="fas fa-euro-sign text-danger me-2"></i>Náklady a konverzie v
                        čase</div>
                    <div style="color: var(--color-text-muted); font-size: 0.75rem; margin-top: 4px;">Porovnanie denných
                        nákladov s konverziami</div>
                </div>
            </div>
            <div style="position: relative; height: 280px;">
                <canvas id="gadsCostConvChart"></canvas>
            </div>
        </div>

        <!-- Per-campaign breakdown -->
        <div class="gads-table-card">
            <div class="gads-table-header">
                <div>
                    <div class="fw-bold text-main" style="font-size: 1.05rem;"><i
                            class="fas fa-trophy text-warning me-2"></i>Výkonnosť podľa kampaní</div>
                    <div style="color: var(--color-text-muted); font-size: 0.75rem;">Porovnanie efektivity jednotlivých
                        kampaní</div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="gads-table">
                    <thead>
                        <tr>
                            <th style="padding-left: 1.75rem;">Kampaň</th>
                            <th>Kliknutia</th>
                            <th>Zobrazenia</th>
                            <th>CTR</th>
                            <th>CPC</th>
                            <th>Náklady</th>
                            <th>Konverzie</th>
                            <th>CPA</th>
                            <th>Konverzný pomer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($campaigns)) : ?>
                        <tr>
                            <td colspan="9" class="text-center py-5" style="color: var(--color-text-muted);">Žiadne dáta
                            </td>
                        </tr>
                        <?php else : ?>
                        <?php foreach ($campaigns as $camp) :
                            $campClicks = $camp['total_clicks'] ?? 0;
                            $campImps = $camp['total_impressions'] ?? 0;
                            $campCost = $camp['total_cost'] ?? 0;
                            $campConv = $camp['total_conversions'] ?? 0;
                            $campCtr = $campImps > 0 ? ($campClicks / $campImps) * 100 : 0;
                            $campCpc = $campClicks > 0 ? $campCost / $campClicks : 0;
                            $campCpa = $campConv > 0 ? $campCost / $campConv : 0;
                            $convRate = $campClicks > 0 ? ($campConv / $campClicks) * 100 : 0;
                            ?>
                        <tr>
                            <td style="padding-left: 1.75rem;">
                                <div class="fw-bold" style="font-size: 0.88rem;">
                                    <?= htmlspecialchars($camp['name']) ?>
                                </div>
                                <span
                                    class="gads-status <?= strtolower($camp['status']) ?>"
                                    style="font-size: 0.62rem; padding: 2px 8px; margin-top: 4px;">
                                    <span class="status-dot" style="width: 4px; height: 4px;"></span>
                                    <?= $camp['status'] ?>
                                </span>
                            </td>
                            <td class="fw-bold">
                                <?= number_format($campClicks, 0, ',', ' ') ?>
                            </td>
                            <td><?= number_format($campImps, 0, ',', ' ') ?>
                            </td>
                            <td
                                style="color: <?= $campCtr > 2 ? '#34a853' : ($campCtr > 0.5 ? '#fbbc05' : '#ea4335') ?>; font-weight: 700;">
                                <?= number_format($campCtr, 2, ',') ?>%
                            </td>
                            <td><?= number_format($campCpc, 2, ',', ' ') ?>
                                €</td>
                            <td style="color: #ea4335; font-weight: 700;">
                                <?= number_format($campCost, 2, ',', ' ') ?>
                                €
                            </td>
                            <td style="color: #34a853; font-weight: 700;">
                                <?= number_format($campConv, 1, ',', ' ') ?>
                            </td>
                            <td><?= number_format($campCpa, 2, ',', ' ') ?>
                                €</td>
                            <td
                                style="color: <?= $convRate > 5 ? '#34a853' : ($convRate > 1 ? '#fbbc05' : '#ea4335') ?>; font-weight: 700;">
                                <?= number_format($convRate, 2, ',') ?>%
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════
         TAB 4: SETTINGS / NASTAVENIA
         ═══════════════════════════════════════════════════ -->
    <div class="gads-tab-panel" id="panel-settings">
        <div class="mb-4">
            <h4 class="fw-bold text-main mb-1"><i class="fas fa-cog text-primary me-2"></i>Nastavenia Google Ads</h4>
            <p style="color: var(--color-text-muted); font-size: 0.85rem;">Konfigurácia integrácie, API kľúčov a
                predvolených hodnôt.</p>
        </div>

        <div class="gads-settings-grid">
            <div class="gads-settings-card">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div
                        style="width: 36px; height: 36px;  background: rgba(66, 133, 244, 0.1); color: #4285f4; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-key"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">API Prihlásenie</h6>
                        <div class="desc mb-0">Google Ads API credentials</div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="gads-label">Developer Token</label>
                    <input type="password" class="form-control gads-input" value="••••••••••••" disabled>
                </div>
                <div class="mb-3">
                    <label class="gads-label">Customer ID</label>
                    <input type="text" class="form-control gads-input"
                        value="<?= htmlspecialchars($_ENV['GOOGLE_ADS_CUSTOMER_ID'] ?? 'Nenastavené') ?>"
                        disabled>
                </div>
                <div class="d-flex align-items-center gap-2 mt-3">
                    <div style="width: 8px; height: 8px;  background: #34a853;"></div>
                    <span style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Prepojené</span>
                </div>
            </div>

            <div class="gads-settings-card">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div
                        style="width: 36px; height: 36px;  background: rgba(52, 168, 83, 0.1); color: #34a853; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Konverzie</h6>
                        <div class="desc mb-0">Offline conversion tracking</div>
                    </div>
                </div>
                <p style="color: var(--color-text-muted); font-size: 0.82rem; line-height: 1.6;">
                    Offline konverzie sú automaticky nahrávané cez CRON job. Konverzie z nákupov a rezervácií sú
                    sledované a odosielané do Google Ads.
                </p>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <div style="width: 8px; height: 8px;  background: #34a853;"></div>
                    <span style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">CRON
                        aktívny</span>
                </div>
            </div>

            <div class="gads-settings-card">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div
                        style="width: 36px; height: 36px;  background: rgba(251, 188, 5, 0.1); color: #fbbc05; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-sync"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Synchronizácia metrík</h6>
                        <div class="desc mb-0">Automatický import dát</div>
                    </div>
                </div>
                <p style="color: var(--color-text-muted); font-size: 0.82rem; line-height: 1.6;">
                    Metriky kampaní (kliknutia, zobrazenia, náklady, konverzie) sú synchronizované každých 6 hodín
                    pomocou CRON jobu.
                </p>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <div style="width: 8px; height: 8px;  background: #34a853;"></div>
                    <span style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Synchronizácia
                        aktívna</span>
                </div>
            </div>

            <div class="gads-settings-card">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div
                        style="width: 36px; height: 36px;  background: rgba(168, 85, 247, 0.1); color: #a855f7; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <h6 class="mb-0">Publiká</h6>
                        <div class="desc mb-0">Customer match & audiences</div>
                    </div>
                </div>
                <p style="color: var(--color-text-muted); font-size: 0.82rem; line-height: 1.6;">
                    Automatické vytváranie publík z registrovaných zákazníkov pre remarketing a lookalike kampane v
                    Google Ads.
                </p>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <div style="width: 8px; height: 8px;  background: #fbbc05;"></div>
                    <span style="color: var(--color-text-muted); font-size: 0.78rem; font-weight: 600;">Vyžaduje
                        konfiguráciu</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════
     MODALS
     ═══════════════════════════════════════════════════ -->

<?php include dirname(__DIR__) . '/Modals/Superadmin_google_ads_modals.php'; ?>