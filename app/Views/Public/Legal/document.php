<?php


/**
 * View: Public/Legal/document
 * Dynamic Canonical Legal Policy Viewer
 *
 * Architectural Role:
 * Dynamic legal document viewer rendering canonical policy text verified from approved document sources.
 *
 * Layout Mode:
 * Layout/master.php (with $is_gdpr_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::document() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Document Whitelist: app/Resources/Legal/documents.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $doc                   Legal document metadata schema
 * @var string         $content               Rendered HTML legal text
 */
?>
<div class="lnd-doc-hero">
    <div class="lnd-doc-hero-grid" aria-hidden="true"></div>
    <div class="container">
        <div class="lnd-doc-hero-content reveal-up">
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-<?= htmlspecialchars((string)$document['icon']); ?>"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-file-contract" aria-hidden="true"></i> Právne dokumenty</div>
            <h1 class="lnd-doc-hero-title"><?= htmlspecialchars((string)$document['title']); ?></h1>
        </div>
    </div>
</div>

<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active">
            <div class="lnd-doc-badge">
                <i class="fas fa-<?= htmlspecialchars((string)$document['icon']); ?>"></i> 
                <?= htmlspecialchars((string)$document['title']); ?>
                <?php if (!empty($document['version'])): ?>
                    <span class="ms-2">| Verzia <?= htmlspecialchars((string)$document['version']); ?></span>
                <?php endif; ?>
            </div>
            
            <h2 class="lnd-doc-title"><?= htmlspecialchars((string)$document['title']); ?></h2>

            <div class="lnd-doc-content mt-4">
                <?= $legal_html; ?>
            </div>

            <div class="lnd-doc-footer">
                <a href="/legal" class="lnd-btn-primary"><i class="fas fa-arrow-left" aria-hidden="true"></i> Všetky dokumenty</a>
                <?php if (!empty($document['effective'])): ?>
                    <span class="lnd-doc-footer-note"><i class="fas fa-calendar-alt me-1"></i> Platné od <?= htmlspecialchars((string)$document['effective']); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
