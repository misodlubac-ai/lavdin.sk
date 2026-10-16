<?php

/**
 * View: Components/katalog_top
 * Marketplace Top Filter & Search Header
 *
 * Architectural Role:
 * Top search filter header displaying active search queries, city/region selectors,
 * category badges, and result counters.
 *
 * Layout Mode:
 * Partial component included in public discovery views.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\ECommerce\CatalogController via View::render().
 *
 * Layout & Partial Dependencies:
 * - Parent Template: app/Views/Public/ECommerce/katalog.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $data                  Filter parameters including query, location, and sorting
 */
if (!isset($data) || !is_array($data)) {
    throw new \InvalidArgumentException("Missing strict \$data parameter in katalog_top.php");
}
$required = ['all_categories', 'cities', 'top_categories'];
foreach ($required as $req) {
    if (!array_key_exists($req, $data)) {
        throw new \InvalidArgumentException("Missing required dependency: \$data['$req'] in katalog_top.php");
    }
}
?>
<form action="/katalog" method="GET" class="katalog-top-filter">
    <div class="row g-2 align-items-center">
        <!-- Search input -->
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text  border-end-0 text-muted"><i class="fas fa-search"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0" placeholder="Čo hľadáte?" value="<?= htmlspecialchars($data['search'] ?? '') ?>">
            </div>
        </div>
        
        <!-- Location input -->
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text  border-end-0 text-muted"><i class="fas fa-map-marker-alt"></i></span>
                <input type="text" name="loc" class="form-control border-start-0 ps-0" placeholder="Lokalita" value="<?= htmlspecialchars($data['loc'] ?? '') ?>">
            </div>
        </div>

        <!-- Category select -->
        <div class="col-md-3">
            <select name="cat" class="form-select">
                <option value="any">Všetky kategórie</option>
                <?php foreach ($data['all_categories'] as $category): ?>
                    <option value="<?= htmlspecialchars($category['id'] ?? $category['category']) ?>" <?= (($data['cat'] ?? '') == ($category['id'] ?? $category['category'])) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Submit button -->
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100 fw-bold">Hľadať</button>
        </div>
    </div>
    
    <!-- Inline filters -->
    <div class="d-flex flex-wrap gap-3 mt-3 align-items-center fs-sm text-muted">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="open" id="filterOpen" value="now" <?= !empty($data['open_now']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="filterOpen">Otvorené teraz</label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="verified" id="filterVerified" value="1" <?= !empty($data['is_verified']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="filterVerified">Overené profily</label>
        </div>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="booking" id="filterBooking" value="1" <?= !empty($data['online_booking']) ? 'checked' : '' ?>>
            <label class="form-check-label" for="filterBooking">Online rezervácia</label>
        </div>
        <div class="d-flex align-items-center gap-2 ms-auto">
            <label for="filterRating" class="mb-0">Hodnotenie:</label>
            <select name="rating" id="filterRating" class="form-select form-select-sm" style="width: auto;">
                <option value="0">Akékoľvek</option>
                <option value="4" <?= (($data['min_rating'] ?? 0) == 4) ? 'selected' : '' ?>>4.0+</option>
                <option value="4.5" <?= (($data['min_rating'] ?? 0) == 4.5) ? 'selected' : '' ?>>4.5+</option>
            </select>
            <i class="fas fa-star text-warning"></i>
        </div>
    </div>
</form>

<style>
.katalog-top-filter .form-control:focus,
.katalog-top-filter .form-select:focus {
    box-shadow: none;
    border-color: #0d6efd;
}
.katalog-top-filter .input-group-text {
    border-color: #dee2e6;
}
.katalog-top-filter .input-group:focus-within .input-group-text,
.katalog-top-filter .input-group:focus-within .form-control {
    border-color: #0d6efd;
}
.fs-sm { font-size: 0.875rem; }
</style>

