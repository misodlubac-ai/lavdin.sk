<?php

/**
 * View: Public/ECommerce/service_detail
 * Service Treatment Landing Page
 *
 * Architectural Role:
 * Dedicated landing page for a single service treatment displaying procedure steps, benefits, contraindications, and book CTA.
 *
 * Layout Mode:
 * Layout/master.php (with $is_service_detail_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\ServiceDetailController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_service_detail_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $service               Detailed service offering record
 * @var array          $company               Tenant salon details
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Core\Classes\Database;

include dirname(__DIR__) . '/shared_styles.php';
?>
<!-- Content Start -->
<?php


/**
 * @var array $service
 * @var mixed $theme_color
 * @var string $banner
 * @var string $opt_sd_hero_title
 * @var string $opt_sd_hero_subtitle
 * @var Countable|array $reviews
 * @var string $booking_url
 * @var string $company_url
 * @var int $company_id
 * @var bool $opt_sd_show_related
 * @var bool $opt_sd_show_reviews
 * @var bool $opt_sd_show_addons
 * @var bool $opt_sd_show_showcase
 * @var bool $is_contact
 * @var int $avg_rating
 */
?>
<!-- ══════════════════════ HERO ══════════════════════ -->
<section class="sd-hero">
    <div class="sd-hero-bg" style="background-image: url('<?= htmlspecialchars($banner); ?>');"></div>
    <div class="sd-hero-overlay"></div>
    <div class="container">
        <!-- Breadcrumb -->
        <nav class="sd-breadcrumb reveal-up">
            <a href="/katalog">Katalóg</a>
            <span>/</span>
            <a href="<?= $company_url; ?>"><?= htmlspecialchars($company['name'] ?? ''); ?></a>
            <span>/</span>
            <span class="current"><?= htmlspecialchars($service['name']); ?></span>
        </nav>

        <div class="row g-5 align-items-start">
            <!-- Left: Title + info -->
            <div class="col-lg-7 reveal-up" style="transition-delay:.05s">
                <div class="sd-badge">
                    <i class="fas fa-tag"></i> <?= htmlspecialchars($service['category_name'] ?? 'Služba'); ?>
                </div>
                <h1 class="fw-bold mb-3"
                    style="font-size:clamp(1.8rem, 5vw, 3.2rem); letter-spacing:-1px; word-wrap: break-word; overflow-wrap: break-word; word-break: break-word; hyphens: auto; line-height: 1.55; text-shadow: 0 2px 10px rgba(0,0,0,0.3);">
                    <?= htmlspecialchars($service['name']); ?>
                </h1>

                <?php if (!empty($company['name'])): ?>
                <a href="<?= $company_url; ?>" class="sd-company-bar reveal-up" style="transition-delay:.08s">
                    <?php if (!empty($company['about_image_primary'])): ?>
                    <img src="<?= \App\Models\Media::getUrl($company['about_image_primary']); ?>" alt="Logo" class="sd-company-logo"
                        style="width:44px;height:44px;object-fit:cover;">
                    <?php else: ?>
                    <div class="sd-company-logo"
                        style="width:44px;height:44px;background:var(--sd-primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;">
                        <?= strtoupper(substr($company['name'], 0, 1)); ?>
                    </div>
                    <?php endif; ?>
                    <div>
                        <div class="sd-company-name"><?= htmlspecialchars($company['name']); ?></div>
                        <?php if (!empty($company['city'])): ?>
                        <div class="sd-company-city"><i class="fas fa-map-marker-alt me-1"
                                style="color:var(--sd-primary)"></i><?= htmlspecialchars($company['city']); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <i class="fas fa-external-link-alt ms-auto" style="color:var(--sd-primary);font-size:0.8rem"></i>
                </a>
                <?php endif; ?>

                <h4 class="mb-3"
                    style="color:rgba(255,255,255,0.8); font-weight:600; font-size:1.1rem; letter-spacing:0.5px;">
                    <?= htmlspecialchars($opt_sd_hero_title); ?>
                </h4>
                <!-- UPDATE 2 [DETAIL-001]: CTA subtitle and service description are independent settings; never use one as fallback for the other. -->
                <?php if (trim((string) $opt_sd_hero_subtitle) !== ''): ?>
                <p class="mb-3"
                    style="font-size:1.05rem; color: rgba(255,255,255,0.85); line-height:1.75; max-width:580px">
                    <?= htmlspecialchars($opt_sd_hero_subtitle); ?>
                </p>
                <?php endif; ?>
                <?php if (!empty($service['description'])): ?>
                <p class="mb-4"
                    style="font-size:0.95rem; color: rgba(255,255,255,0.72); line-height:1.75; max-width:580px">
                    <?= nl2br(htmlspecialchars($service['description'])); ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($service['warning'])): ?>
                <div class="sd-warning reveal-up">
                    <i class="fas fa-exclamation-triangle"></i>
                    <p><?= nl2br(htmlspecialchars($service['warning'])); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Right: Price card -->
            <div class="col-lg-5 reveal-up" style="transition-delay:.1s">
                <div class="card-modern shadow-lg">
                    <!-- UPDATE 3 [UX-SERVICE-PRICE]: make 0/null service prices understandable on the public detail. -->
                    <?php /* OLD CODE (Update 3)
                    <div class="text-muted small fw-bold text-uppercase mb-2"
                        style="letter-spacing:1px;font-size:0.68rem">Cena od</div>
                    <div class="sd-price-big"><?= number_format($service['price'], 2, ',', ' '); ?> <span
                        style="font-size:1.5rem">€</span>
                </div>
                DÔVOD: „Cena od 0,00 €“ je nejednoznačná. Verejná vrstva má rozlíšiť bezplatnú službu a prípadnú
                neuvedenú cenu.
                KEDY VRÁTIŤ: Ak sa zavedie price_type/price_on_request, nahradiť túto podmienku kanonickým stavom z
                backendu.
                */ ?>
                <?php $servicePrice = $service['price'] ?? null; ?>
                <div class="text-muted small fw-bold text-uppercase mb-2" style="letter-spacing:1px;font-size:0.68rem">
                    Cena</div>
                <div class="sd-price-big">
                    <?php if ($servicePrice === null || $servicePrice === ''): ?>
                    <span style="font-size:1.5rem">Na vyžiadanie</span>
                    <?php elseif ((float) $servicePrice === 0.0): ?>
                    <span style="font-size:1.5rem">Zdarma</span>
                    <?php else: ?>
                    <?= number_format((float) $servicePrice, 2, ',', ' '); ?> <span style="font-size:1.5rem">€</span>
                    <?php endif; ?>
                </div>
                <div class="sd-time-chip"><i class="far fa-clock"></i> <?= (int) $service['duration']; ?> min
                </div>

                <?php if (!empty($avg_rating)): ?>
                <div class="d-flex align-items-center gap-2 mt-3">
                    <span
                        style="color:#3b82f6;font-size:0.85rem"><?= str_repeat('★', (int) round($avg_rating)) . str_repeat('☆', 5 - (int) round($avg_rating)); ?></span>
                    <span class="fw-bold" style="font-size:0.88rem;color:#fff"><?= $avg_rating; ?></span>
                    <span style="font-size:0.78rem;color:var(--sd-text)">(<?= count($reviews); ?>
                        hodnotení)</span>
                </div>
                <?php endif; ?>

                <hr style="border-color:var(--sd-border);margin:22px 0">

                <!-- Row: duration + price -->
                <div class="d-flex justify-content-between mb-3" style="font-size:0.9rem">
                    <span style="color:var(--sd-text)">Trvanie</span>
                    <span class="fw-bold"><?= (int) $service['duration']; ?> min</span>
                </div>
                <div class="d-flex justify-content-between mb-4" style="font-size:0.9rem">
                    <span style="color:var(--sd-text)">Platba</span>
                    <span class="fw-bold">Na prevádzke</span>
                </div>

                <?php if ($has_booking ?? true): ?>
                <a href="<?= $booking_url; ?>" id="mainBookingButton" class="btn-modern w-100">
                    <?= !empty($employees) ? "Rezervovať termín" : "Poslať dopyt" ?> <i class="fas fa-arrow-right"></i>
                </a>
                <?php else: ?>
                <a href="<?= !empty($company['subdomain']) ? '/podnik/' . urlencode($company['subdomain']) . '#contact-section' : '#kontakt'; ?>" id="mainBookingButton" class="btn-modern w-100">
                    <i class="fas fa-envelope me-2"></i> Napísať správu / Mám záujem
                </a>
                <?php endif; ?>

                <div class="mt-4 d-flex flex-column gap-3">
                    <?php if (!empty($employees)): ?>
                    <div class="d-flex align-items-center gap-2 justify-content-center"
                        style="font-size:0.82rem;color:var(--sd-text)">
                        <div class="d-flex" style="margin-right:4px">
                            <?php foreach (array_slice($employees, 0, 3) as $e): ?>
                            <div class="sd-emp-avatar-sm">
                                <?php if ($e['profile_image']): ?><img src="<?= \App\Models\Media::getUrl($e['profile_image']) ?>"
                                    alt=""><?php else: ?><?= substr($e['firstname'], 0, 1) ?><?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        Dostupní špecialisti
                    </div>
                    <?php endif; ?>

                    <?php if (!$is_contact && isset($_SESSION['user_id'])): ?>
                    <a href="/api/crm/add-contact?company_id=<?= $company_id; ?>"
                        class="btn btn-modern-outline w-100 py-3 d-flex align-items-center justify-content-center gap-2"
                        style=" font-weight:700; font-size:0.9rem">
                        <i class="fas fa-heart"></i> Uložiť do obľúbených
                    </a>
                    <?php endif; ?>

                    <?php if (!empty($company_admin_username) && isset($_SESSION['user_id'])): ?>
                    <a href="/chat?user_name=<?= urlencode($company_admin_username); ?>"
                        class="btn btn-modern w-100 py-3 d-flex align-items-center justify-content-center gap-2"
                        style=" font-weight:700; font-size:0.9rem; background:rgba(37,99,235,0.1); border:1px solid var(--sd-primary); color:var(--sd-primary)">
                        <i class="fas fa-comment-dots"></i> Napísať správu
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container" style="padding-bottom:80px">

    <!-- ══ SHOWCASE / GALLERY ═════════════════════════ -->
    <?php if ($opt_sd_show_showcase === '1'): ?>
    <?php
        try {
            $showcase_items = Database::getInstance()->fetchAll("SELECT image_url, title FROM company_showcase_services WHERE company_id = ? ORDER BY is_top DESC, sort_order ASC LIMIT 6", [$company_id]);
        } catch (Throwable $e) {
            $showcase_items = [];
        }

        if (!empty($showcase_items)):
            ?>
    <div class="sd-section reveal-up">
        <div class="sd-section-title"><i class="fas fa-images"></i> Ukážky našej práce</div>
        <p style="font-size:0.88rem;color:var(--sd-text);margin-bottom:20px">Pozrite si výsledky a atmosféru z našej
            prevádzky.</p>
        <div class="row g-3">
            <?php foreach ($showcase_items as $i => $item): ?>
            <div class="col-6 col-md-4">
                <div style=" overflow:hidden; border:1px solid var(--sd-border); aspect-ratio: 4/3; position: relative;"
                    class="reveal-up">
                    <img src="<?= \App\Models\Media::getUrl($item['image_url']); ?>"
                        style="width:100%; height:100%; object-fit:cover; filter:brightness(0.9);"
                        alt="<?= htmlspecialchars($item['title']); ?>">
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- ══ EMPLOYEES ══════════════════════════════════ -->
    <?php if (!empty($employees)): ?>
    <div class="sd-section reveal-up">
        <div class="sd-section-title"><i class="fas fa-users"></i> Vyberte si špecialistu</div>
        <div class="row g-3">
            <?php foreach ($employees as $i => $emp): ?>
            <div class="col-6 col-sm-4 col-lg-3">
                <a href="<?= "$booking_url&employee=" . $emp['id']; ?>" style="text-decoration:none">
                    <div class="sd-emp-card reveal-up" style="transition-delay:<?= $i * 0.06; ?>s">
                        <div class="sd-emp-avatar">
                            <?php if (!empty($emp['profile_image'])): ?>
                            <img src="<?= \App\Models\Media::getUrl($emp['profile_image']); ?>"
                                alt="<?= htmlspecialchars($emp['firstname']); ?>">
                            <?php else: ?>
                            <?= strtoupper(substr($emp['firstname'], 0, 1) . substr($emp['lastname'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div class="sd-emp-name">
                            <?= htmlspecialchars($emp['firstname'] . ' ' . $emp['lastname']); ?>
                        </div>
                        <div class="sd-emp-role">Odborník</div>
                        <div style="margin-top:10px;font-size:0.73rem;color:var(--sd-blue);font-weight:700">
                            Rezervovať →
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══ ADDONS ══════════════════════════════════════ -->
    <?php if (!empty($addons) && $opt_sd_show_addons === '1'): ?>
    <div class="sd-section reveal-up">
        <div class="sd-section-title"><i class="fas fa-plus-circle"></i> Vylepšite si rezerváciu</div>
        <p style="font-size:0.88rem;color:var(--sd-text);margin-bottom:20px">Pridajte si ďalšie služby a doprajte si
            viac.</p>
        <?php foreach ($addons as $addon): ?>
        <div class="sd-addon-item">
            <div style="flex:1">
                <div class="sd-addon-name"><?= htmlspecialchars($addon['name']); ?></div>
                <div class="sd-addon-meta"><i class="far fa-clock me-1"></i><?= (int) $addon['duration']; ?> min
                </div>
            </div>
            <div class="sd-addon-price">+<?= number_format($addon['price'], 2, ',', ' '); ?> €</div>
        </div>
        <?php endforeach; ?>
        <div class="mt-3">
            <?php if ($has_booking ?? true): ?>
            <a href="<?= $booking_url; ?>" class="btn-modern w-100"
                style="display:inline-flex;align-items:center;gap:10px;width:auto;padding:12px 28px">
                <i class="fas fa-calendar-check"></i> <?= !empty($employees) ? "Pridať k rezervácii" : "Pridať k dopytu" ?>
            </a>
            <?php else: ?>
            <a href="<?= !empty($company['subdomain']) ? '/podnik/' . urlencode($company['subdomain']) . '#contact-section' : '#kontakt'; ?>" class="btn-modern w-100"
                style="display:inline-flex;align-items:center;gap:10px;width:auto;padding:12px 28px">
                <i class="fas fa-envelope"></i> Mám záujem o službu
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══ REVIEWS ════════════════════════════════════ -->
    <?php if (!empty($reviews) && $opt_sd_show_reviews === '1'): ?>
    <div class="sd-section reveal-up">
        <div class="sd-section-title"><i class="fas fa-star"></i> Čo hovoria klienti</div>
        <div class="sd-rating-summary">
            <div class="sd-rating-num"><?= $avg_rating; ?></div>
            <div>
                <div class="sd-stars">
                    <?php for ($s = 1; $s <= 5; $s++) {
                        echo $s <= round($avg_rating) ? '★' : '☆';
                    } ?>
                </div>
                <div style="font-size:0.82rem;color:var(--sd-text);margin-top:4px"><?= count($reviews); ?>
                    hodnotení firmy <?= htmlspecialchars($company['name'] ?? ''); ?></div>
            </div>
        </div>
        <div class="row g-3">
            <?php foreach ($reviews as $i => $rev): ?>
            <div class="col-md-6 col-lg-4">
                <div class="sd-review-card reveal-up" style="transition-delay:<?= $i * 0.06; ?>s">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="sd-stars">
                            <?php for ($s = 1; $s <= 5; $s++) {
                                echo $s <= (int) $rev['rating'] ? '★' : '☆';
                            } ?>
                        </div>
                        <div class="sd-review-date"><?= date('d.m.Y', strtotime($rev['created_at'])); ?></div>
                    </div>
                    <?php if (!empty($rev['comment'])): ?>
                    <div class="sd-review-text">"<?= htmlspecialchars($rev['comment']); ?>"</div>
                    <?php endif; ?>
                    <div class="sd-reviewer">— <?= htmlspecialchars($rev['user_name'] ?? 'Zákazník'); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ══ RELATED SERVICES ══════════════════════════ -->
    <?php if (!empty($related) && $opt_sd_show_related === '1'): ?>
    <div class="sd-section reveal-up">
        <div class="sd-section-title"><i class="fas fa-layer-group"></i> Mohlo by sa vám páčiť</div>
        <div class="row g-3">
            <?php foreach ($related as $i => $rel): ?>
            <div class="col-sm-6 col-lg-3">
                <a href="/sluzba/<?= $rel['id']; ?>" class="sd-related-card reveal-up"
                    style="transition-delay:<?= $i * 0.06; ?>s">
                    <div class="sd-related-name"><?= htmlspecialchars($rel['name']); ?></div>
                    <div class="sd-related-dur mb-2"><i class="far fa-clock me-1"></i><?= (int) $rel['duration']; ?> min
                    </div>
                    <!-- UPDATE 3 [UX-SERVICE-PRICE]: related services use the same price semantics. -->
                    <?php /* OLD CODE (Update 3)
                            sd-related-price: unified with main detail view
                            DÔVOD: Zjednotenie s hlavným detailom; 0 € = Zdarma, NULL/empty = Cena na vyžiadanie.
                    */ ?>
            <div class="sd-related-price">
                <?php if (!array_key_exists('price', $rel) || $rel['price'] === null || $rel['price'] === ''): ?>
                Cena na vyžiadanie
                <?php elseif ((float) $rel['price'] === 0.0): ?>
                Zdarma
                <?php else: ?>
                <?= number_format((float) $rel['price'], 2, ',', ' '); ?> €
                <?php endif; ?>
            </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
</div>