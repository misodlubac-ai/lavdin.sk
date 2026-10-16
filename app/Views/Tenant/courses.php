<?php

/**
 * View: Tenant/courses
 * Tenant Courses & Workshops Catalog
 *
 * Architectural Role:
 * Tenant courses and workshops catalog page. Displays available training courses,
 * curriculum details, pricing, instructor information, and direct booking triggers.
 *
 * Layout Mode:
 * Layout/master.php (with $is_tenant_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Tenant\TenantCoursesController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Modals: app/Views/Modals/Public_tenant_modals.php
 * - Shared Styles: /assets/css/pages/katalog_modern.css
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant business profile, settings, and branding
 * @var array          $courses               Active course listings and curriculum data
 * @var string|null    $page_title            Page header title string
 * @var bool|null      $is_tenant_page        Flag indicating tenant storefront scope
 */
if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Tenant Courses Page
 * Fully redesigned to Lavdin's modern light visual language.
 *
 * @var array $company
 * @var array $courses
 * @var string|null $page_title
 * @var bool|null $is_tenant_page
 */

// Strictly preserve courses data and extract categories
$courses = is_array($courses ?? null) ? $courses : [];
$categories = [];
foreach ($courses as $c) {
    $cat = trim((string)($c['category_name'] ?? $c['category'] ?? $c['level'] ?? ''));
    if ($cat !== '' && !in_array($cat, $categories, true)) {
        $categories[] = $cat;
    }
}

$activeSearch = trim((string)($_GET['q'] ?? ''));
$companyName = (string)($company['name'] ?? 'Naša Prevádzka');
?>

<link rel="stylesheet" href="/assets/css/pages/katalog_modern.css?v=<?= defined('APP_VERSION') ? APP_VERSION : time() ?>">

<style>
/* ─────────────────────────────────────────────────────────────
   Lavdin Light Visual Language — Tenant Courses Scoped Styles
   ───────────────────────────────────────────────────────────── */
.lnd-courses-wrapper {
    background-color: #f8fafc;
    min-height: 100vh;
    padding: 130px 0 90px;
    color: #111827;
    font-family: 'Inter', system-ui, -apple-system, sans-serif;
}

.lnd-courses-header-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px !important;
    padding: 2.5rem 2rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
}

.lnd-courses-badge {
    background-color: #eff6ff;
    color: #0d6efd;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 0.4rem 0.9rem;
    border-radius: 9999px !important;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.lnd-courses-title {
    font-family: 'Outfit', 'Inter', sans-serif;
    font-size: clamp(2rem, 3.5vw, 2.75rem);
    font-weight: 800;
    color: #111827;
    letter-spacing: -0.03em;
    line-height: 1.15;
}

.lnd-courses-subtitle {
    font-size: 1.05rem;
    color: #4b5563;
    max-width: 650px;
    line-height: 1.55;
}

/* Category Tabs & Chips */
.courses-cat-chips-wrap {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}

.courses-cat-chip {
    background: #ffffff !important;
    color: #374151 !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 9999px !important;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.5rem 1.15rem !important;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}

.courses-cat-chip:hover {
    color: #0d6efd !important;
    border-color: #0d6efd !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 8px -2px rgba(13, 110, 253, 0.2) !important;
}

.courses-cat-chip.active {
    background-color: #0d6efd !important;
    border-color: #0d6efd !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.25) !important;
}

/* Search input */
.courses-search-input {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 9999px !important;
    padding: 0.75rem 1.25rem 0.75rem 3rem !important;
    font-size: 0.95rem;
    color: #111827 !important;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    transition: all 0.2s ease;
}

.courses-search-input:focus {
    border-color: #0d6efd !important;
    box-shadow: 0 0 0 4px rgba(13, 110, 253, 0.12) !important;
    outline: none;
}

/* Course Cards */
.course-item-card {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.course-item-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 24px -8px rgba(0, 0, 0, 0.15) !important;
}

.course-icon-bubble {
    width: 54px;
    height: 54px;
    border-radius: 14px !important;
    background-color: #eff6ff;
    color: #0d6efd;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 1.35rem;
}

.course-item-title {
    font-size: 1.35rem;
    font-weight: 700;
    color: #111827;
    line-height: 1.3;
}

.course-item-desc {
    font-size: 0.925rem;
    color: #4b5563;
    line-height: 1.6;
}

.course-price-tag {
    font-family: 'Outfit', 'Inter', sans-serif;
    font-size: 1.5rem;
    font-weight: 800;
    color: #0d6efd;
}

/* Enroll CTA Button */
.btn-enroll-primary {
    background-color: #0d6efd !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 9999px !important;
    padding: 0.7rem 1.6rem !important;
    font-size: 0.95rem;
    font-weight: 600 !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 4px 12px rgba(13, 110, 253, 0.2);
    text-decoration: none;
    cursor: pointer;
}

.btn-enroll-primary:hover {
    background-color: #0b5ed7 !important;
    color: #ffffff !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(13, 110, 253, 0.3);
}

/* Curriculum Accordion */
.course-curriculum-accordion {
    border: 1px solid #e5e7eb;
    border-radius: 12px !important;
    overflow: hidden;
    background: #ffffff;
}

.course-curriculum-accordion .accordion-button {
   ;
    color: #111827;
    font-size: 0.9rem;
    font-weight: 600;
    padding: 0.85rem 1.15rem;
    box-shadow: none !important;
}

.course-curriculum-accordion .accordion-button:not(.collapsed) {
    background: #eff6ff;
    color: #0d6efd;
}

.course-curriculum-accordion .accordion-button::after {
    background-size: 0.85rem;
}

.course-curriculum-accordion .accordion-body {
    padding: 1.15rem;
    background: #ffffff;
    color: #4b5563;
    font-size: 0.875rem;
}

.curriculum-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.55rem 0;
    border-bottom: 1px dashed #e5e7eb;
}

.curriculum-item-row:last-child {
    border-bottom: none;
}

/* Empty State Card */
.courses-empty-card {
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 20px !important;
    padding: 4rem 2rem;
    text-align: center;
    max-width: 680px;
    margin: 2rem auto;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
}

.courses-empty-icon-bubble {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background-color: #eff6ff;
    color: #0d6efd;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.5rem;
}

/* Modal styling */
.modal-content.lnd-modal {
    border-radius: 20px !important;
    border: 1px solid #e5e7eb;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}
</style>

<?php require_once dirname(__DIR__) . '/Layout/tenant/tenant_navbar.php'; ?>

<main class="lnd-courses-wrapper">
    <div class="container">
        <!-- Breadcrumb / Back Navigation -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="/" class="text-decoration-none d-inline-flex align-items-center gap-2 text-muted fw-semibold fs-sm">
                <i class="fas fa-arrow-left"></i> Späť na profil prevádzky
            </a>
            
            <div class="text-muted fs-sm">
                <i class="fas fa-graduation-cap text-primary me-1"></i> Ponuka kurzov a workshopov
            </div>
        </div>

        <!-- Courses Header Card -->
        <div class="lnd-courses-header-card">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <div class="lnd-courses-badge mb-3">
                        <i class="fas fa-certificate"></i> Akreditované a Odborné Kurzy
                    </div>
                    <h1 class="lnd-courses-title mb-2">Vzdelávanie a Kurzy</h1>
                    <p class="lnd-courses-subtitle mb-0">
                        Získajte nové zručnosti a certifikácie priamo od expertov z <strong><?= htmlspecialchars($companyName) ?></strong>.
                    </p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <div class="d-inline-flex align-items-center gap-3 p-3 rounded-4 bg-body-tertiary border" style="border-color: #e5e7eb !important;">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-primary" style="width: 48px; height: 48px; background-color: #eff6ff;">
                            <i class="fas fa-user-graduate fs-4"></i>
                        </div>
                        <div class="text-start">
                            <div class="fw-bold fs-sm text-dark">Odborné vedenie</div>
                            <div class="text-muted fs-xs">Prax priamo v prevádzke</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <div class="row g-3 align-items-center mb-4">
            <div class="col-md-5 col-lg-4">
                <div class="position-relative">
                    <i class="fas fa-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text"
                        id="courseSearchInput"
                        class="form-control courses-search-input"
                        placeholder="Hľadať kurz podľa názvu..."
                        value="<?= htmlspecialchars($activeSearch) ?>"
                        aria-label="Hľadať kurz">
                </div>
            </div>
            
            <div class="col-md-7 col-lg-8">
                <div class="courses-cat-chips-wrap justify-content-md-end">
                    <button type="button" class="courses-cat-chip active" data-category="all">
                        <i class="fas fa-th-large me-1"></i> Všetky kurzy (<?= count($courses) ?>)
                    </button>
                    <?php foreach ($categories as $cat): ?>
                        <button type="button" class="courses-cat-chip" data-category="<?= htmlspecialchars($cat) ?>">
                            <?= htmlspecialchars($cat) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if (empty($courses)): ?>
            <!-- Strictly preserved Empty State -->
            <div class="courses-empty-card">
                <div class="courses-empty-icon-bubble">
                    <i class="fas fa-graduation-cap fa-3x"></i>
                </div>
                <h3 class="fw-bold mb-2" style="color: #111827;">Zatiaľ nie sú dostupné žiadne kurzy</h3>
                <p class="text-muted mb-4">Táto prevádzka momentálne nemá vypísané žiadne otvorené kurzy ani prednášky.</p>
                <a href="/" class="btn-enroll-primary">
                    <i class="fas fa-home me-1"></i> Návrat na profil
                </a>
            </div>
        <?php else: ?>
            <!-- Courses List Grid -->
            <div class="row g-4" id="coursesListGrid">
                <?php foreach ($courses as $c):
                    $cId = (int)($c['id'] ?? 0);
                    $cName = (string)($c['name'] ?? $c['title'] ?? '');
                    $cDesc = (string)($c['description'] ?? '');
                    $cPrice = (float)($c['price'] ?? 0.0);
                    $cCat = trim((string)($c['category_name'] ?? $c['category'] ?? $c['level'] ?? ''));

                    // Optional practice lections lookup if not pre-populated
                    $lections = $c['lections'] ?? [];
                    if (empty($lections) && $cId > 0 && class_exists('\App\Core\Classes\Database')) {
                        try {
                            $lections = \App\Core\Classes\Database::getInstance()->fetchAll(
                                "SELECT id, title, order_num, duration_minutes FROM practice_lections WHERE knowledge_id = ? ORDER BY order_num ASC",
                                [$cId]
                            );
                        } catch (\Throwable $e) {
                            $lections = [];
                        }
                    }
                    ?>
                    <div class="col-lg-6 course-item-col"
                        data-course-id="<?= $cId ?>"
                        data-name="<?= htmlspecialchars(mb_strtolower($cName)) ?>"
                        data-desc="<?= htmlspecialchars(mb_strtolower($cDesc)) ?>"
                        data-category="<?= htmlspecialchars($cCat) ?>">
                        
                        <div class="course-item-card p-4 p-md-5">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="course-icon-bubble">
                                        <i class="fas fa-book-open"></i>
                                    </div>
                                    <div>
                                        <h3 class="course-item-title mb-1"><?= htmlspecialchars($cName) ?></h3>
                                        <?php if (!empty($cCat)): ?>
                                            <span class="badge rounded-pill bg-light text-dark border px-3 py-1 fs-xs fw-semibold">
                                                <?= htmlspecialchars($cCat) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <p class="course-item-desc mb-3">
                                <?= nl2br(htmlspecialchars($cDesc)) ?>
                            </p>

                            <!-- Curriculum Accordion View -->
                            <div class="accordion course-curriculum-accordion my-3" id="courseAccordion_<?= $cId ?>">
                                <div class="accordion-item border-0">
                                    <h4 class="accordion-header" id="heading_<?= $cId ?>">
                                        <button class="accordion-button collapsed"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#collapse_<?= $cId ?>"
                                            aria-expanded="false"
                                            aria-controls="collapse_<?= $cId ?>">
                                            <i class="fas fa-list-ul me-2"></i> Osnova a detaily kurzu
                                            <?php if (!empty($lections)): ?>
                                                <span class="badge bg-primary text-white rounded-pill ms-2" style="font-size: 0.75rem;"><?= count($lections) ?> lekcií</span>
                                            <?php endif; ?>
                                        </button>
                                    </h4>
                                    <div id="collapse_<?= $cId ?>"
                                        class="accordion-collapse collapse"
                                        aria-labelledby="heading_<?= $cId ?>"
                                        data-bs-parent="#courseAccordion_<?= $cId ?>">
                                        <div class="accordion-body">
                                            <!-- Feature highlights -->
                                            <div class="d-flex flex-wrap gap-2 mb-3">
                                                <span class="badge bg-light text-dark border"><i class="fas fa-certificate text-warning me-1"></i> Certifikát</span>
                                                <span class="badge bg-light text-dark border"><i class="fas fa-infinity text-primary me-1"></i> Trvalý prístup</span>
                                                <span class="badge bg-light text-dark border"><i class="fas fa-user-check text-success me-1"></i> Konzultácie s lektorom</span>
                                            </div>

                                            <?php if (!empty($lections)): ?>
                                                <div class="fw-bold text-dark mb-2 fs-xs text-uppercase" style="letter-spacing: 0.5px;">Zoznam lekcií:</div>
                                                <div class="curriculum-list">
                                                    <?php foreach ($lections as $idx => $lec): ?>
                                                        <div class="curriculum-item-row">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-play-circle text-primary"></i>
                                                                <span class="fw-medium text-dark"><?= ($idx + 1) ?>. <?= htmlspecialchars($lec['title'] ?? 'Lekcia') ?></span>
                                                            </div>
                                                            <?php if (!empty($lec['duration_minutes'])): ?>
                                                                <span class="text-muted fs-xs"><?= (int)$lec['duration_minutes'] ?> min</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p class="mb-0 text-muted fs-xs">
                                                    Kurz zahŕňa teoretickú časť, praktické ukážky a záverečné overenie zručností. Všetky školiace materiály budú sprístupnené po potvrdení zápisu.
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Actions & Pricing -->
                            <div class="d-flex justify-content-between align-items-center mt-auto pt-3 border-top" style="border-color: #e5e7eb !important;">
                                <div>
                                    <span class="text-muted fs-xs text-uppercase fw-semibold d-block" style="letter-spacing: 0.5px;">Cena kurzu</span>
                                    <span class="course-price-tag">
                                        <?= $cPrice > 0 ? number_format($cPrice, 2, ',', ' ') . ' €' : 'Zdarma' ?>
                                    </span>
                                </div>

                                <!-- Strictly preserved Enroll Button with all hooks -->
                                <button type="button"
                                    class="btn-enroll-primary js-enroll-course"
                                    data-id="<?= $cId ?>"
                                    data-course-id="<?= $cId ?>"
                                    data-action="enroll-course"
                                    data-enroll-knowledge="<?= $cId ?>"
                                    data-course-name="<?= htmlspecialchars($cName) ?>"
                                    data-course-price="<?= $cPrice ?>"
                                    title="Prihlásiť sa na kurz">
                                    <i class="fas fa-graduation-cap"></i>
                                    <span>Prihlásiť sa</span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Client-side No Filter Results Notice -->
            <div id="coursesNoFilterNotice" class="courses-empty-card my-4" style="display: none;">
                <div class="courses-empty-icon-bubble">
                    <i class="fas fa-search fa-3x"></i>
                </div>
                <h4 class="fw-bold mb-2" style="color: #111827;">Nenašli sa žiadne vyhovujúce kurzy</h4>
                <p class="text-muted mb-3">Skúste upraviť vyhľadávací výraz alebo vyberte inú kategóriu.</p>
                <button type="button" class="btn btn-outline-primary rounded-pill px-4 py-2" id="coursesResetFiltersBtn">
                    Zobraziť všetky kurzy
                </button>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Course Enrollment Modal Integration -->
<div class="modal fade" id="courseEnrollModal" tabindex="-1" aria-labelledby="courseEnrollModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lnd-modal">
            <div class="modal-header border-bottom" style="border-color: #e5e7eb !important;">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="courseEnrollModalLabel">
                    <i class="fas fa-graduation-cap text-primary"></i> Zápis na kurz
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvoriť"></button>
            </div>
            <div class="modal-body p-4">
                <div id="enrollModalAlert" class="alert d-none" role="alert"></div>

                <div class="p-3 rounded-3 bg-light border mb-3" style="border-color: #e5e7eb !important;">
                    <div class="text-muted fs-xs text-uppercase fw-semibold mb-1" style="letter-spacing: 0.5px;">Zvolený kurz:</div>
                    <h5 class="fw-bold text-dark mb-1" id="enrollModalCourseTitle">-</h5>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="text-muted fs-sm">Prevádzka: <strong><?= htmlspecialchars($companyName) ?></strong></span>
                        <span class="fw-bold text-primary fs-5" id="enrollModalCoursePrice">-</span>
                    </div>
                </div>

                <p class="text-muted fs-sm mb-0">
                    Potvrdením zápisu budete zaradený medzi účastníkov kurzu a získate prístup k študijným materiálom.
                </p>
            </div>
            <div class="modal-footer border-top" style="border-color: #e5e7eb !important;">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">
                    Zrušiť
                </button>
                <button type="button" class="btn btn-primary btn-lnd-primary rounded-pill px-4" id="confirmEnrollSubmitBtn">
                    <i class="fas fa-check me-1"></i> Potvrdiť zápis
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('courseSearchInput');
        const catChips = document.querySelectorAll('.courses-cat-chip');
        const courseCols = document.querySelectorAll('.course-item-col');
        const noFilterNotice = document.getElementById('coursesNoFilterNotice');
        const resetBtn = document.getElementById('coursesResetFiltersBtn');

        let activeCategory = 'all';

        function applyFilter() {
            const query = (searchInput ? searchInput.value : '').toLowerCase().trim();
            let visibleCount = 0;

            courseCols.forEach(col => {
                const name = col.getAttribute('data-name') || '';
                const desc = col.getAttribute('data-desc') || '';
                const cat = col.getAttribute('data-category') || '';

                const matchesQuery = !query || name.includes(query) || desc.includes(query);
                const matchesCat = (activeCategory === 'all') || (cat.toLowerCase() === activeCategory.toLowerCase());

                if (matchesQuery && matchesCat) {
                    col.style.display = '';
                    visibleCount++;
                } else {
                    col.style.display = 'none';
                }
            });

            if (noFilterNotice) {
                noFilterNotice.style.display = (visibleCount === 0 && courseCols.length > 0) ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilter);
        }

        catChips.forEach(chip => {
            chip.addEventListener('click', function(e) {
                e.preventDefault();
                catChips.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                activeCategory = this.getAttribute('data-category') || 'all';
                applyFilter();
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                if (searchInput) searchInput.value = '';
                catChips.forEach(c => c.classList.remove('active'));
                const allChip = document.querySelector('.courses-cat-chip[data-category="all"]');
                if (allChip) allChip.classList.add('active');
                activeCategory = 'all';
                applyFilter();
            });
        }

        // Modal Elements
        const enrollModalEl = document.getElementById('courseEnrollModal');
        let enrollModalInstance = null;
        if (enrollModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            enrollModalInstance = new bootstrap.Modal(enrollModalEl);
        }

        const modalCourseTitle = document.getElementById('enrollModalCourseTitle');
        const modalCoursePrice = document.getElementById('enrollModalCoursePrice');
        const modalAlert = document.getElementById('enrollModalAlert');
        const confirmBtn = document.getElementById('confirmEnrollSubmitBtn');

        let pendingKnowledgeId = null;

        // Function to perform enrollment via API
        window.enrollKnowledgeApi = function(knowledgeId) {
            if (!knowledgeId) return;

            // Check login state if global object available
            if (window.LAVDIN && window.LAVDIN.IS_LOGGED_IN === false) {
                if (typeof LavdinToast !== 'undefined') {
                    LavdinToast.error('Pre zápis na kurz sa prosím prihláste.');
                } else {
                    alert('Pre zápis na kurz sa prosím prihláste.');
                }
                const loginModalEl = document.getElementById('loginModal');
                if (loginModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    new bootstrap.Modal(loginModalEl).show();
                }
                return;
            }

            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Zapisujem...';
            }

            fetch('/api/customer/enroll-knowledge', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({ knowledge_id: parseInt(knowledgeId, 10) })
            })
            .then(res => res.json())
            .then(data => {
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-check me-1"></i> Potvrdiť zápis';
                }

                if (data.success) {
                    if (modalAlert) {
                        modalAlert.className = 'alert alert-success';
                        modalAlert.textContent = 'Úspešne ste sa zapísali na kurz!';
                        modalAlert.classList.remove('d-none');
                    }
                    if (typeof LavdinToast !== 'undefined') {
                        LavdinToast.success('Úspešne ste sa zapísali na kurz!');
                    }
                    setTimeout(() => {
                        if (enrollModalInstance) enrollModalInstance.hide();
                        window.location.reload();
                    }, 1200);
                } else {
                    const msg = data.message || data.error || 'Nepodarilo sa zapísať na kurz.';
                    if (modalAlert) {
                        modalAlert.className = 'alert alert-danger';
                        modalAlert.textContent = msg;
                        modalAlert.classList.remove('d-none');
                    }
                    if (typeof LavdinToast !== 'undefined') {
                        LavdinToast.error(msg);
                    } else {
                        alert(msg);
                    }
                }
            })
            .catch(err => {
                console.error(err);
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-check me-1"></i> Potvrdiť zápis';
                }
                const errMsg = 'Chyba pri spracovaní zápisu.';
                if (modalAlert) {
                    modalAlert.className = 'alert alert-danger';
                    modalAlert.textContent = errMsg;
                    modalAlert.classList.remove('d-none');
                }
                if (typeof LavdinToast !== 'undefined') {
                    LavdinToast.error(errMsg);
                } else {
                    alert(errMsg);
                }
            });
        };

        // Click on enroll buttons
        document.querySelectorAll('.js-enroll-course').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const courseId = this.dataset.id || this.dataset.courseId || this.dataset.enrollKnowledge;
                const courseName = this.dataset.courseName || '';
                const coursePrice = parseFloat(this.dataset.coursePrice || 0);

                pendingKnowledgeId = courseId;

                if (enrollModalInstance) {
                    if (modalCourseTitle) modalCourseTitle.textContent = courseName;
                    if (modalCoursePrice) {
                        modalCoursePrice.textContent = coursePrice > 0 ? (coursePrice.toFixed(2) + ' €') : 'Zdarma';
                    }
                    if (modalAlert) modalAlert.classList.add('d-none');
                    enrollModalInstance.show();
                } else {
                    // Fallback to direct enroll function
                    window.enrollKnowledgeApi(courseId);
                }
            });
        });

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function() {
                if (pendingKnowledgeId) {
                    window.enrollKnowledgeApi(pendingKnowledgeId);
                }
            });
        }
    });
})();
</script>
