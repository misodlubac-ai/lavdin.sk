<?php



/**
 * View: Public/ECommerce/company_profile
 * Public Salon Profile & Marketplace Storefront
 *
 * Architectural Role:
 * Public business profile showcasing salon cover photo, service menu, photo portfolio, verified reviews, and staff roster.
 *
 * Layout Mode:
 * Layout/master.php (with $is_tenant_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CompanyProfileController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_booking_modals.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant company profile entity
 * @var array          $services              List of salon service treatments
 * @var array          $reviews               Verified customer reviews
 * @var string         $current_csrf_token    CSRF protection token
 * @var string         $slug                  Context variable
 * @var bool           $is_open_now           Context variable
 * @var string         $todayHoursText        Context variable
 * @var bool           $has_booking           Context variable
 * @var bool           $has_website           Context variable
 * @var array          $dayNames              Context variable
 * @var bool|string    $todayDow              Context variable
 * @var array          $team                  Context variable
 * @var string         $city                  Context variable
 * @var string         $compName              Context variable
 * @var string         $banner                Context variable
 * @var string         $logo                  Context variable
 * @var string         $catName               Context variable
 * @var string         $rating                Context variable
 * @var int            $totalReviewsCount     Context variable
 * @var string         $address               Context variable
 * @var string         $subdomainUrl          Context variable
 * @var string         $phone                 Context variable
 * @var string         $email                 Context variable
 */
?>

<style>
.list-group-item {
    background: #ffffffff;
}
.card-body { background:#ffffffff; }
.row {
    margin-top: 2rem !important;
}
</style>

<div class="lnd-profile-marketplace py-4" style="background-color: #f8fafc; min-height: 85vh;">
    <div class="container py-2">
        <!-- Breadcrumbs -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="/" class="text-decoration-none text-muted">Domov</a></li>
                <li class="breadcrumb-item"><a href="/katalog" class="text-decoration-none text-muted">Katalóg</a></li>
                <?php if ($city): ?>
                <li class="breadcrumb-item"><a href="/katalog/<?= urlencode(strtolower($city)) ?>"
                        class="text-decoration-none text-muted"><?= $city ?></a>
                </li>
                <?php endif; ?>
                <li class="breadcrumb-item active text-dark fw-medium" aria-current="page">
                    <?= $compName ?></li>
            </ol>
        </nav>

        <!-- Main Header Card -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden" style="background: #ffffff;">
            <?php if ($banner): ?>
            <div
                style="height: 180px; background: url('<?= e($banner) ?>') center/cover no-repeat; position: relative;">
                <div
                    style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.4) 100%);">
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex flex-column gap-4 align-items-start">
                <!-- Logo / Avatar -->
                <div class="flex-shrink-0"
                    style="<?= $banner ? 'margin-top: -60px; position: relative; z-index: 2;' : '' ?>">
                    <img src="<?= e($logo) ?>" alt="<?= $compName ?>"
                        class="rounded-4 border border-3 border-white shadow-sm object-fit-cover"
                        style="width: 110px; height: 110px; background: #fff;">
                </div>

                <!-- Title & Details -->
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h1 class="h2 mb-0 fw-bold text-dark">
                            <?= $compName ?></h1>
                        <?php if (!empty($company['is_verified'])): ?>
                        <span
                            class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-1 small">
                            <i class="fas fa-check-circle me-1"></i> Overený podnik
                        </span>
                        <?php endif; ?>
                        <span
                            class="badge bg-light text-secondary border rounded-pill px-2 py-1 small"><?= $catName ?></span>
                    </div>

                    <!-- Rating & Location -->
                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted small mb-3">
                        <div class="d-flex align-items-center gap-1">
                            <span class="text-warning"><i class="fas fa-star"></i></span>
                            <span class="fw-bold text-dark"><?= number_format($rating, 1) ?></span>
                            <span>(<?= $totalReviewsCount ?>
                                <?= $totalReviewsCount === 1 ? 'hodnotenie' : ($totalReviewsCount < 5 ? 'hodnotenia' : 'hodnotení') ?>)</span>
                        </div>
                        <?php if ($address): ?>
                        <div class="d-flex align-items-center gap-1">
                            <i class="fas fa-map-marker-alt text-primary"></i>
                            <span><?= $address ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex align-items-center gap-1">
                            <span
                                class="badge rounded-pill <?= $is_open_now ? 'bg-success bg-opacity-10 text-success' : 'bg-secondary bg-opacity-10 text-secondary' ?> px-2 py-1">
                                <i class="fas fa-circle me-1" style="font-size: 0.5rem;"></i>
                                <?= $is_open_now ? 'Otvorené teraz' : 'Zatvorené' ?>
                                (<?= $todayHoursText ?>)
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($company['hero_description'])): ?>
                    <p class="text-muted small mb-0" style="max-width: 800px;">
                        <?= nl2br(e($company['hero_description'])) ?>
                    </p>
                    <?php endif; ?>
                </div>

                <!-- Dynamic Action CTAs -->
                <div
                    class="d-flex flex-row flex-md-column gap-2 flex-shrink-0 w-100 w-md-auto align-self-stretch align-self-md-start">
                    <?php if ($has_booking): ?>
                    <a href="/book/<?= urlencode((string)$slug) ?>"
                        class="btn btn-primary px-4 py-2 fw-semibold rounded-3 text-center flex-grow-1 flex-md-grow-0 shadow-sm"
                        style="background-color: #0d6efd; border-color: #0d6efd;">
                        <i class="fas fa-calendar-check me-2"></i> Rezervovať termín
                    </a>
                    <?php else: ?>
                    <a href="#contact-section"
                        class="btn btn-primary px-4 py-2 fw-semibold rounded-3 text-center flex-grow-1 flex-md-grow-0 shadow-sm"
                        style="background-color: #0d6efd; border-color: #0d6efd;">
                        <i class="fas fa-envelope me-2"></i> Napísať správu
                    </a>
                    <?php endif; ?>

                    <?php if ($has_website): ?>
                    <a href="<?= e($subdomainUrl) ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-primary px-3 py-2 fw-medium rounded-3 text-center flex-grow-1 flex-md-grow-0">
                        <i class="fas fa-globe me-2"></i> Navštíviť webstránku
                    </a>
                    <?php elseif (!empty($website)): ?>
                    <a href="<?= e($website) ?>" target="_blank" rel="nofollow noopener noreferrer"
                        class="btn btn-outline-secondary px-3 py-2 fw-medium rounded-3 text-center flex-grow-1 flex-md-grow-0">
                        <i class="fas fa-external-link-alt me-2"></i> Web podniku
                    </a>
                    <?php endif; ?>

                    <?php if ($phone): ?>
                    <a href="tel:<?= e($phone) ?>"
                        class="btn btn-light border px-3 py-2 fw-medium rounded-3 text-center text-muted flex-grow-0 d-md-none">
                        <i class="fas fa-phone"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="row g-4">
            <!-- Left Column: Details, Services, Team, Gallery, Reviews -->
            <div class="col-lg-8">
                <!-- Navigation Tabs -->
                <ul class="nav nav-pills p-1  rounded-3 shadow-sm mb-4 border" id="profileTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active px-4 py-2 rounded-3 fw-medium" id="services-tab"
                            data-bs-toggle="pill" data-bs-target="#services-pane" type="button" role="tab">
                            <i class="fas fa-list-ul me-2"></i> Služby a Cenník
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-3 fw-medium" id="about-tab" data-bs-toggle="pill"
                            data-bs-target="#about-pane" type="button" role="tab">
                            <i class="fas fa-info-circle me-2"></i> O nás
                        </button>
                    </li>
                    <?php if (!empty($gallery)): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-3 fw-medium" id="gallery-tab" data-bs-toggle="pill"
                            data-bs-target="#gallery-pane" type="button" role="tab">
                            <i class="fas fa-images me-2"></i> Galéria
                            (<?= count($gallery) ?>)
                        </button>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link px-4 py-2 rounded-3 fw-medium" id="reviews-tab" data-bs-toggle="pill"
                            data-bs-target="#reviews-pane" type="button" role="tab">
                            <i class="fas fa-star me-2"></i> Recenzie
                            (<?= $totalReviewsCount ?>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="profileTabContent">
                    <!-- Tab: Services -->
                    <div class="tab-pane fade show active" id="services-pane" role="tabpanel">
                        <?php if (empty($services_by_cat)): ?>
                        <div class="card border-0 shadow-sm rounded-4 p-5 text-center ">
                            <div class="text-muted mb-3"><i class="fas fa-spa fs-1 opacity-25"></i></div>
                            <h5 class="fw-bold">Podnik zatiaľ nemá zverejnený cenník</h5>
                            <p class="text-muted small">Pre informácie o službách a cenách kontaktujte prevádzku priamo.
                            </p>
                            <?php if ($phone): ?>
                            <a href="tel:<?= e($phone) ?>" class="btn btn-outline-primary rounded-pill px-4 mx-auto"><i
                                    class="fas fa-phone me-2"></i>Zavolať
                                <?= $phone ?></a>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <?php foreach ($services_by_cat as $categoryName => $catServices): ?>
                        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden ">
                            <div class="card-header  py-3 px-4 border-bottom">
                                <h5 class="mb-0 fw-bold text-dark"><i class="fas fa-tag text-primary me-2"></i>
                                    <?= e($categoryName) ?></h5>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($catServices as $srv):
                                    $srvPrice = (float) ($srv['price'] ?? 0);
                                    $srvDur = (int) ($srv['duration'] ?? 0);
                                    ?>
                                <div
                                    class="list-group-item p-4 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                                    <div class="flex-grow-1">
                                        <h6 class="fw-bold text-dark mb-1">
                                            <?= e($srv['name'] ?? '') ?>
                                        </h6>
                                        <?php if (!empty($srv['description'])): ?>
                                        <p class="text-muted small mb-2">
                                            <?= nl2br(e($srv['description'])) ?>
                                        </p>
                                        <?php endif; ?>
                                        <div class="d-flex align-items-center gap-3 small text-muted">
                                            <?php if ($srvDur > 0): ?>
                                            <span><i class="far fa-clock me-1 text-primary"></i>
                                                <?= $srvDur ?>
                                                min</span>
                                            <?php endif; ?>
                                            <span
                                                class="fw-bold text-dark fs-6"><?= number_format($srvPrice, 2, ',', ' ') ?>
                                                €</span>
                                        </div>
                                    </div>

                                    <div class="flex-shrink-0">
                                        <?php if ($has_booking): ?>
                                        <a href="/book/<?= urlencode((string)$slug) ?>?service=<?= (int)($srv['id'] ?? 0) ?>"
                                            class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-medium">
                                            <i class="fas fa-calendar-check me-1"></i> Rezervovať
                                        </a>
                                        <?php else: ?>
                                        <a href="#contact-section"
                                            class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1">
                                            <i class="fas fa-info-circle me-1"></i> Mám záujem
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Tab: About -->
                    <div class="tab-pane fade" id="about-pane" role="tabpanel">
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 ">
                            <h5 class="fw-bold text-dark mb-3">O podniku
                                <?= $compName ?></h5>
                            <?php if (!empty($company['about_text'])): ?>
                            <div class="text-muted leading-relaxed mb-4">
                                <?= nl2br(e($company['about_text'])) ?>
                            </div>
                            <?php elseif (!empty($company['hero_description'])): ?>
                            <div class="text-muted leading-relaxed mb-4">
                                <?= nl2br(e($company['hero_description'])) ?>
                            </div>
                            <?php else: ?>
                            <p class="text-muted">Podnik zatiaľ nepridal podrobný popis.</p>
                            <?php endif; ?>

                            <?php if (!empty($team)): ?>
                            <h6 class="fw-bold text-dark mt-4 mb-3"><i class="fas fa-users text-primary me-2"></i>Náš
                                tím špecialistov</h6>
                            <div class="row g-3">
                                <?php foreach ($team as $member):
                                    $mAvatar = !empty($member['avatar']) ? $member['avatar'] : '/assets/img/default-avatar.png';
                                    ?>
                                <div class="col-sm-6">
                                    <div
                                        class="d-flex align-items-center gap-3 p-3 border rounded-3 bg-light bg-opacity-50">
                                        <img src="<?= e($mAvatar) ?>" alt="<?= e($member['name'] ?? '') ?>"
                                            class="rounded-circle object-fit-cover" style="width: 50px; height: 50px;">
                                        <div>
                                            <div class="fw-bold text-dark small">
                                                <?= e($member['name'] ?? '') ?>
                                            </div>
                                            <div class="text-muted small">
                                                <?= e($member['position'] ?? 'Špecialista') ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Tab: Gallery -->
                    <?php if (!empty($gallery)): ?>
                    <div class="tab-pane fade" id="gallery-pane" role="tabpanel">
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 ">
                            <h5 class="fw-bold text-dark mb-3"><i
                                    class="fas fa-camera text-primary me-2"></i>Fotogaléria prác</h5>
                            <div class="row g-3">
                                <?php foreach ($gallery as $img): ?>
                                <div class="col-sm-6 col-md-4">
                                    <div class="rounded-3 overflow-hidden shadow-sm" style="height: 180px;">
                                        <img src="<?= e($img['image_path'] ?? '') ?>"
                                            alt="<?= e($img['title'] ?? $compName) ?>"
                                            class="w-100 h-100 object-fit-cover"
                                            style="transition: transform 0.3s ease;">
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Tab: Reviews -->
                    <div class="tab-pane fade" id="reviews-pane" role="tabpanel">
                        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 ">
                            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                                <div>
                                    <h5 class="fw-bold text-dark mb-1"><i
                                            class="fas fa-star text-warning me-2"></i>Hodnotenia zákazníkov</h5>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fs-4 fw-bold text-dark"><?= number_format($rating, 1) ?></span>
                                        <div class="text-warning small">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i
                                                class="fas fa-star<?= $i <= round($rating) ? '' : ' text-black-50' ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <span class="text-muted small ms-1">(<?= $totalReviewsCount ?>)</span>
                                    </div>
                                </div>
                                <div>
                                    <button type="button" id="addReviewBtn"
                                        class="btn btn-sm btn-outline-primary px-3 rounded-pill fw-semibold openReviewModalBtn">
                                        <i class="fas fa-plus me-1"></i> Pridať recenziu
                                    </button>
                                </div>
                            </div>

                            <?php if (empty($reviews)): ?>
                            <div class="text-center py-5">
                                <div class="text-muted mb-2"><i class="far fa-comment-dots fs-1 opacity-25"></i></div>
                                <h6 class="fw-bold text-dark">Zatiaľ žiadne recenzie</h6>
                                <p class="text-muted small mb-3">Buďte prvý, kto ohodnotí tento podnik po návšteve!</p>
                                <button type="button"
                                    class="btn btn-sm btn-primary rounded-pill px-4 py-2 openReviewModalBtn">
                                    <i class="fas fa-star me-1"></i> Napísať recenziu
                                </button>
                            </div>
                            <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($reviews as $rev):
                                    $revUser = trim(($rev['firstname'] ?? '') . ' ' . ($rev['lastname'] ?? ''));
                                    if (!$revUser && !empty($rev['user_name'])) {
                                        $revUser = trim((string)$rev['user_name']);
                                    }
                                    if (!$revUser && !empty($rev['guest_name'])) {
                                        $revUser = trim((string)$rev['guest_name']);
                                    }
                                    if (!$revUser) {
                                        $revUser = 'Zákazník';
                                    }
                                    $revStars = max(1, min(5, (int) ($rev['rating'] ?? 5)));
                                    $revDate = !empty($rev['created_at']) ? date('d.m.Y', strtotime((string)$rev['created_at'])) : '';
                                    $revAvatar = !empty($rev['avatar']) ? $rev['avatar'] : null;
                                    ?>
                                <div class="p-3 border rounded-3 bg-light bg-opacity-50">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($revAvatar): ?>
                                            <img src="<?= e($revAvatar) ?>" alt="<?= e($revUser) ?>"
                                                class="rounded-circle object-fit-cover"
                                                style="width: 32px; height: 32px;">
                                            <?php else: ?>
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold"
                                                style="width: 32px; height: 32px; font-size: 0.8rem;">
                                                <?= mb_substr($revUser, 0, 1) ?>
                                            </div>
                                            <?php endif; ?>
                                            <span class="fw-bold text-dark small"><?= e($revUser) ?></span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="text-warning small">
                                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <i class="fas fa-star<?= $s <= $revStars ? '' : ' text-black-50' ?>"
                                                    style="font-size: 0.75rem;"></i>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="text-muted" style="font-size: 0.75rem;"><?= $revDate ?></span>
                                        </div>
                                    </div>
                                    <?php if (!empty($rev['comment'])): ?>
                                    <p class="text-muted small mb-0">
                                        <?= nl2br(e($rev['comment'])) ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Sidebar (Hours, Map, Contact) -->
            <div class="col-lg-4" id="contact-section">
                <!-- Opening Hours Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4  overflow-hidden">
                    <div class="card-header  py-3 px-4 border-bottom">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-clock text-primary me-2"></i> Otváracie
                            hodiny</h6>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-borderless table-sm mb-0">
                            <tbody>
                                <?php foreach ($dayNames as $dowNum => $dayName):
                                    $hr = $opening_hours[$dowNum] ?? null;
                                    $isToday = $dowNum === $todayDow;
                                    $isClosed = empty($hr) || !empty($hr['is_closed']) || empty($hr['open_time']);
                                    $hoursFormatted = $isClosed
                                        ? 'Zatvorené'
                                        : substr((string)$hr['open_time'], 0, 5) . ' - ' . substr((string)$hr['close_time'], 0, 5);
                                    ?>
                                <tr class="<?= $isToday ? 'table-primary bg-primary bg-opacity-10 fw-bold' : '' ?>">
                                    <td class="ps-4 py-2 text-dark small">
                                        <?= e($dayName) ?></td>
                                    <td
                                        class="pe-4 py-2 text-end text-muted small <?= $isToday ? 'text-primary fw-bold' : '' ?>">
                                        <?= e($hoursFormatted) ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Contact & Location Card -->
                <div class="card border-0 shadow-sm rounded-4 mb-4 ">
                    <div class="card-header  py-3 px-4 border-bottom">
                        <h6 class="mb-0 fw-bold text-dark"><i class="fas fa-map-marker-alt text-primary me-2"></i>
                            Kontakt a lokalita</h6>
                    </div>
                    <div class="card-body p-4 d-flex flex-column gap-3">
                        <?php if ($address): ?>
                        <div class="d-flex align-items-start gap-3">
                            <i class="fas fa-location-dot text-primary mt-1"></i>
                            <div>
                                <div class="fw-bold text-dark small">Adresa</div>
                                <div class="text-muted small">
                                    <?= $address ?></div>
                                <a href="https://maps.google.com/?q=<?= urlencode((string)$address) ?>" target="_blank"
                                    rel="noopener noreferrer" class="small text-primary text-decoration-none">
                                    <i class="fas fa-diamond-turn-right me-1"></i> Navigovať cez Google Maps
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($phone): ?>
                        <div class="d-flex align-items-start gap-3">
                            <i class="fas fa-phone text-primary mt-1"></i>
                            <div>
                                <div class="fw-bold text-dark small">Telefón</div>
                                <a href="tel:<?= e($phone) ?>"
                                    class="text-decoration-none text-muted small"><?= $phone ?></a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($email): ?>
                        <div class="d-flex align-items-start gap-3">
                            <i class="fas fa-envelope text-primary mt-1"></i>
                            <div>
                                <div class="fw-bold text-dark small">E-mail</div>
                                <a href="mailto:<?= e($email) ?>"
                                    class="text-decoration-none text-muted small"><?= $email ?></a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Social Links -->
                        <?php
                        $hasSocials = !empty($company['social_instagram']) || !empty($company['social_facebook']) || !empty($company['social_tiktok']);
if ($hasSocials):
    ?>
                        <div class="border-top pt-3 mt-1">
                            <div class="fw-bold text-dark small mb-2">Sociálne siete</div>
                            <div class="d-flex gap-2">
                                <?php if (!empty($company['social_instagram'])): ?>
                                <a href="<?= e($company['social_instagram']) ?>" target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-light border text-danger rounded-circle d-flex align-items-center justify-content-center"
                                    style="width: 36px; height: 36px;">
                                    <i class="fab fa-instagram"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (!empty($company['social_facebook'])): ?>
                                <a href="<?= e($company['social_facebook']) ?>" target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-light border text-primary rounded-circle d-flex align-items-center justify-content-center"
                                    style="width: 36px; height: 36px;">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (!empty($company['social_tiktok'])): ?>
                                <a href="<?= e($company['social_tiktok']) ?>" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-sm btn-light border text-dark rounded-circle d-flex align-items-center justify-content-center"
                                    style="width: 36px; height: 36px;">
                                    <i class="fab fa-tiktok"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Web / Subdomain Link Card (if Website active) -->
                <?php if ($has_website): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 text-center ">
                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                        style="width: 48px; height: 48px;">
                        <i class="fas fa-globe fs-5"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">Oficiálna webstránka</h6>
                    <p class="text-muted small mb-3">Navštívte vlastnú webstránku podniku na subdoméne.</p>
                    <a href="<?= e($subdomainUrl) ?>" target="_blank" rel="noopener noreferrer"
                        class="btn btn-outline-primary rounded-pill px-4 btn-sm fw-medium">
                        <i class="fas fa-external-link-alt me-1"></i>
                        <?= e($slug) ?>.lavdin.sk
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>