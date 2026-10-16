<?php


/**
 * View: Public/Legal/index
 * Platform Legal Documentation Hub
 *
 * Architectural Role:
 * Legal index hub providing links to Terms of Service, Privacy Policy, Cookies Policy, DPA, and Community Guidelines.
 *
 * Layout Mode:
 * Layout/master.php (with $is_gdpr_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $documents             Whitelist of approved platform legal documents
 */
?>
<div class="lnd-doc-hero">
    <div class="lnd-doc-hero-grid" aria-hidden="true"></div>
    <div class="container">
        <div class="lnd-doc-hero-content reveal-up">
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-balance-scale"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-file-contract" aria-hidden="true"></i> Lavdin</div>
            <h1 class="lnd-doc-hero-title">Právne dokumenty</h1>
        </div>
    </div>
</div>

<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active">
            <div class="lnd-doc-badge"><i class="fas fa-folder-open"></i> Dokumenty</div>
            <h2 class="lnd-doc-title">Podmienky a zásady</h2>
            <p class="text-muted mt-3 mb-4">Vyberte dokument, ktorý si chcete zobraziť.</p>

            <div class="row g-3">
                <?php foreach ($documents as $key => $doc): ?>
                    <div class="col-12 col-md-6">
                        <a href="<?= htmlspecialchars((string)$doc['url']); ?>"
                           class="card h-100 p-4 text-decoration-none border shadow-sm">
                            <div class="d-flex align-items-start gap-3">
                                <i class="fas fa-<?= htmlspecialchars((string)$doc['icon']); ?> text-primary fs-4 mt-1"></i>
                                <div>
                                    <strong class="d-block text-main mb-1"><?= htmlspecialchars((string)$doc['title']); ?></strong>
                                    <?php if (!empty($doc['version']) || !empty($doc['effective'])): ?>
                                        <span class="small text-muted">
                                            <?php if (!empty($doc['version'])): ?>Verzia <?= htmlspecialchars((string)$doc['version']); ?><?php endif; ?>
                                            <?php if (!empty($doc['version']) && !empty($doc['effective'])): ?> · <?php endif; ?>
                                            <?php if (!empty($doc['effective'])): ?>účinnosť od <?= htmlspecialchars((string)$doc['effective']); ?><?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
                <div class="col-12 col-md-6">
                    <a href="/nahlasit-obsah"
                       class="card h-100 p-4 text-decoration-none border shadow-sm border-danger-subtle">
                        <div class="d-flex align-items-start gap-3">
                            <i class="fas fa-flag text-danger fs-4 mt-1"></i>
                            <div>
                                <strong class="d-block text-main mb-1">Nahlásiť nezákonný obsah (DSA)</strong>
                                <span class="small text-muted">
                                    Nariadenie (EÚ) 2022/2065 · Oznamovací mechanizmus
                                </span>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="mt-4 pt-4 border-top">
                <p class="mb-1"><strong>Kontakt:</strong> <a href="mailto:info@lavdin.sk">info@lavdin.sk</a></p>
                <p class="small text-muted mb-0">Na tejto adrese je dostupná priama komunikácia s Lavdinom.</p>
            </div>
        </div>
    </div>
</div>
