<?php

/**
 * View: Layout/tenant/components/knowledges
 * Tenant Storefront Knowledge Articles Widget
 *
 * Architectural Role:
 * Educational blog and care guides widget sharing beauty tips, post-treatment advice, and FAQs.
 *
 * Layout Mode:
 * Tenant component partial.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantIndexController::index().
 *
 * Layout & Partial Dependencies:
 * - Theme Master: app/Views/Layout/tenant/theme_master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $articles              Published knowledge base articles
 */
 if (!empty($company['knowledges'])) : ?>
<div class="pm-card reveal-up p-4 p-lg-5" id="knowledges" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <div>
            <p class="pm-section-label mb-1 text-primary fw-bold" style="font-size: 0.85rem; letter-spacing: 1px; text-transform: uppercase; color: #0d6efd !important;">Vzdelávanie</p>
            <h3 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #111827;">Vzdelávanie a Kurzy</h3>
        </div>
        <a href="/kurzy" class="btn-lnd-outline btn btn-sm px-3" style="font-size: 0.85rem; border-radius: 8px !important; white-space: nowrap;">
            <i class="fas fa-graduation-cap me-1"></i> Všetky Kurzy
        </a>
    </div>
    <div class="row g-4">
        <?php $preview_knowledges = array_slice($company['knowledges'], 0, 4); ?>
        <?php foreach ($preview_knowledges as $k) :
            $instructor = !empty($k['instructor_name']) ? $k['instructor_name'] : (!empty($k['instructor']) ? $k['instructor'] : (!empty($k['author_name']) ? $k['author_name'] : null));
            $duration = !empty($k['duration_hours']) ? $k['duration_hours'] . ' hod.' : (!empty($k['duration']) ? $k['duration'] . ' min' : null);
            ?>
            <div class="col-md-6">
                <div class="p-4 h-100 rounded-4 d-flex flex-column justify-content-between" style="background: #ffffff; border: 1px solid #e5e7eb; box-shadow: 0 2px 4px rgba(0,0,0,0.03); transition: transform 0.25s ease, box-shadow 0.25s ease;">
                    <div>
                        <div class="d-flex align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary p-2 rounded-circle me-2" style="background: #eff6ff !important; color: #0d6efd !important;">
                                <i class="fas fa-graduation-cap"></i>
                            </span>
                            <h5 class="fw-bold mb-0" style="font-family: 'Outfit', sans-serif; font-size: 1.15rem; color: #111827;"><?= htmlspecialchars($k['name'] ?? '') ?></h5>
                        </div>
                        <?php if (!empty($instructor) || !empty($duration)): ?>
                        <div class="d-flex flex-wrap gap-3 small text-muted my-2" style="font-family: 'Inter', sans-serif; font-size: 0.82rem;">
                            <?php if (!empty($instructor)): ?>
                            <span><i class="fas fa-chalkboard-teacher me-1 text-primary" style="color: #0d6efd !important;"></i> <?= htmlspecialchars($instructor); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($duration)): ?>
                            <span><i class="far fa-clock me-1 text-primary" style="color: #0d6efd !important;"></i> <?= htmlspecialchars($duration); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <p class="small mb-3 text-muted" style="font-family: 'Inter', sans-serif; color: #64748b; line-height: 1.55;">
                            <?= nl2br(htmlspecialchars($k['description'] ?? '')) ?>
                        </p>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 pt-3" style="border-top: 1px solid #f1f5f9;">
                        <div class="fs-5 fw-bold" style="font-family: 'Outfit', sans-serif; color: #0d6efd;">
                            <?= number_format((float)$k['price'], 2, ',', ' ') ?> €
                        </div>
                        <button type="button" class="btn-lnd-primary btn btn-sm js-enroll-course"
                            data-action="enroll-course"
                            data-id="<?= htmlspecialchars((string)($k['id'] ?? '')) ?>"
                            data-course-id="<?= htmlspecialchars((string)($k['id'] ?? '')) ?>"
                            data-knowledge-id="<?= htmlspecialchars((string)($k['id'] ?? '')) ?>"
                            data-enroll-knowledge="<?= htmlspecialchars((string)($k['id'] ?? '')) ?>"
                            style="font-size: 0.85rem; padding: 7px 18px; border-radius: 8px !important; text-decoration: none;">
                            <i class="fas fa-user-graduate me-1"></i> Zápis
                        </button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($company['knowledges']) > 4): ?>
        <div class="text-center mt-4">
            <a href="/kurzy" class="btn-lnd-outline btn px-4 py-2" style="border-radius: 8px !important; font-weight: 600;">
                Zobraziť všetkých <?= count($company['knowledges']) ?> kurzov <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="pm-card reveal-up text-center p-5" id="knowledges" style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
    <i class="fas fa-graduation-cap fa-3x mb-3 text-muted opacity-50"></i>
    <p class="text-muted mb-0 fw-medium">Kurzy sa pripravujú.</p>
</div>
<?php endif; ?>

