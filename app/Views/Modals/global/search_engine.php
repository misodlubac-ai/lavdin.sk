<?php


/**
 * View: Modals/global/search_engine
 * Global Quick Search Modal Dialog
 *
 * Architectural Role:
 * Interactive modal search launcher providing live as-you-type searching across marketplace salons and services.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */

$modal_categories = isset($all_categories) && is_array($all_categories) && !empty($all_categories)
    ? $all_categories
    : (function_exists('get_all_categories') ? get_all_categories() : []);
?>
<style>
/* ── Search Engine Modal Styling ── */
#searchEngineModal {
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    z-index: 10600 !important;
}

/* Ensure no floating chat or tutorial triggers overlap the modal */
body.modal-open .support-fab,
body.modal-open #supportFab,
body.modal-open .support-chat-window,
body.modal-open #supportWindow,
body.modal-open .help-trigger-wrapper,
body.modal-open #startLavdinTutorialBtn {
    display: none !important;
    visibility: hidden !important;
    pointer-events: none !important;
    opacity: 0 !important;
}

#searchEngineModal .modal-dialog {
    max-width: 700px;
    margin: 1.75rem auto;
}

#searchEngineModal .modal-content {
    background: #ffffff;
    border: 1px solid rgba(226, 232, 240, 0.8);
    border-radius: 1rem !important;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
    overflow: hidden;
}

/* Modal Header & Search Bar */
.se-header {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    position: relative;
    flex-shrink: 0;
}

.se-search-icon {
    font-size: 1.15rem;
    color: #2563eb;
    flex-shrink: 0;
    margin-left: 0.25rem;
}

.se-search-input-wrapper {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    align-items: center;
}

.se-search-input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    font-size: 1.05rem;
    font-weight: 500;
    color: #0f172a;
    padding: 0.4rem 0.25rem;
}

.se-search-input::placeholder {
    color: #94a3b8;
    font-size: 0.95rem;
}

.se-search-input:focus {
    outline: none;
}

.se-header:focus-within {
    border-bottom-color: #2563eb;
    box-shadow: inset 0 -2px 0 0 #2563eb;
}

/* Keyboard Shortcut Badge */
.se-kbd-badge {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 0.25rem 0.5rem;
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    border-radius: 0.375rem;
    font-family: inherit;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    flex-shrink: 0;
    user-select: none;
    pointer-events: none;
}

/* Hide shortcut badge on touch or narrow screens */
@media (max-width: 576px), (hover: none), (pointer: coarse) {
    .se-kbd-badge {
        display: none !important;
    }
}

/* Close Button */
.se-close-btn {
    flex-shrink: 0;
    opacity: 0.6;
    transition: opacity 0.15s, transform 0.15s;
    padding: 0.5rem;
    border: none;
}

.se-close-btn:hover {
    opacity: 1;
    transform: scale(1.05);
}

.se-close-btn:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
    opacity: 1;
}

/* Modal Body */
.se-modal-body {
    padding: 1.25rem;
    background: #ffffff;
    max-height: calc(85vh - 140px);
    overflow-y: auto;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
}

.se-section-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.85rem;
}

.se-section-title {
    font-size: 0.78rem;
    text-transform: uppercase;
    font-weight: 800;
    color: #64748b;
    margin: 0;
    letter-spacing: 0.75px;
    display: flex;
    align-items: center;
}

.se-section-subtitle {
    font-size: 0.78rem;
    text-transform: uppercase;
    font-weight: 800;
    color: #64748b;
    letter-spacing: 0.75px;
}

/* Form Controls & Filter Cards */
.se-filter-field {

    border: 1px solid #e2e8f0;
    border-radius: 0.625rem;
    padding: 0.65rem 0.85rem;
    transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
}

.se-filter-field:focus-within {
    background: #ffffff;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.se-filter-field label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 0.25rem;
    text-transform: uppercase;
    letter-spacing: 0.4px;
}

.se-filter-field select,
.se-filter-field input {
    width: 100%;
    border: none;
    background: transparent;
    color: #0f172a;
    font-weight: 600;
    font-size: 0.925rem;
    padding: 0;
    outline: none;
    box-shadow: none;
}

.se-filter-field select:focus,
.se-filter-field input:focus {
    outline: none;
    box-shadow: none;
}

.se-filter-field select option {
    background: #ffffff;
    color: #0f172a;
    font-weight: 500;
}

/* Checkbox Cards */
.se-checkbox-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.75rem;
    padding-top: 0.5rem;
}

.se-check-card {
    display: flex;
    align-items: center;
   ;
    border: 1px solid #e2e8f0;
    border-radius: 0.625rem;
    padding: 0.75rem 0.85rem;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
    user-select: none;
}

.se-check-card:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
}

.se-check-card:has(.form-check-input:checked),
.se-check-card.checked {
    background: rgba(37, 99, 235, 0.08);
    border-color: #2563eb;
}

.se-check-card .form-check-input {
    margin: 0;
    cursor: pointer;
    flex-shrink: 0;
}

.se-check-card .form-check-label {
    margin-left: 0.65rem;
    font-size: 0.85rem;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    user-select: none;
    white-space: nowrap;
}

/* Modal Footer / Sticky Submit Bar */
.se-modal-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.85rem 1.25rem;
    background: #ffffff;
    border-top: 1px solid #f1f5f9;
    gap: 0.75rem;
    position: sticky;
    bottom: 0;
    z-index: 10;
    flex-shrink: 0;
}

.se-btn-submit {
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff !important;
    border: none;
    border-radius: 0.625rem;
    padding: 0.75rem 1.5rem;
    font-weight: 700;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    min-height: 44px;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
    transition: transform 0.15s, box-shadow 0.15s, background-color 0.15s;
}

.se-btn-submit:hover {
    background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
    color: #ffffff !important;
}

.se-btn-submit:active {
    transform: translateY(0);
}

.se-btn-submit:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}

.se-btn-reset {
    background: transparent;
    color: #64748b;
    border: 1px solid #e2e8f0;
    border-radius: 0.625rem;
    padding: 0.65rem 1rem;
    font-size: 0.875rem;
    font-weight: 600;
    min-height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    cursor: pointer;
    transition: all 0.15s ease-in-out;
}

.se-btn-reset:hover {
    color: #0f172a;
    border-color: #cbd5e1;
}

.se-btn-reset:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}

/* Mobile full-screen / native feel overrides */
@media (max-width: 576px) {
    #searchEngineModal .modal-dialog {
        margin: 0;
        max-width: 100%;
        min-height: 100%;
        display: flex;
        flex-direction: column;
    }

    #searchEngineModal .modal-content {
        border-radius: 0 !important;
        border: none;
        min-height: 100dvh;
        display: flex;
        flex-direction: column;
    }

    .se-modal-body {
        max-height: none;
        flex: 1 1 auto;
        padding: 1rem;
    }

    .se-checkbox-grid {
        grid-template-columns: 1fr;
    }

    .se-modal-footer {
        padding: 0.75rem 1rem calc(0.75rem + env(safe-area-inset-bottom, 0px));
        position: sticky;
        bottom: 0;
        z-index: 20;
        box-shadow: 0 -4px 16px rgba(0, 0, 0, 0.08);
    }
}
</style>

<div class="modal fade" id="searchEngineModal" tabindex="-1" aria-labelledby="searchEngineModalLabel" aria-hidden="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content shadow-lg border-0">
            
            <form action="/katalog" method="GET" id="classicSearchForm" class="d-flex flex-column h-100 m-0">
                <!-- Search Header with flex-separated icon, input, badge and close button -->
                <div class="se-header">
                    <i class="fas fa-search se-search-icon" aria-hidden="true"></i>
                    <div class="se-search-input-wrapper">
                        <input type="search" name="q" id="seSearchInput" class="se-search-input" 
                               placeholder="Hľadať služby, mestá, podniky..." 
                               autocomplete="off" 
                               aria-label="Hľadať služby, mestá, podniky">
                    </div>
                    <kbd class="se-kbd-badge" title="Klávesová skratka" aria-hidden="true">
                        <span id="seKbdMod">Ctrl</span> K
                    </kbd>
                    <button type="button" class="btn-close se-close-btn" id="closeSearchEngine" 
                            data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                </div>
                
                <!-- Scrollable Body with Filters -->
                <div class="modal-body se-modal-body">
                    
                    <div class="se-section-header">
                        <h3 class="se-section-title" id="searchEngineModalLabel">
                            <i class="fas fa-sliders-h me-2 text-primary" aria-hidden="true"></i>Filtre vyhľadávania
                        </h3>
                    </div>
                    
                    <!-- 2x2 Filter Grid -->
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="se-filter-field">
                                <label for="seFilterCat"><i class="fas fa-th-large me-1 text-muted" aria-hidden="true"></i>Kategória</label>
                                <select name="cat" id="seFilterCat" aria-label="Kategória">
                                    <option value="all">Všetky služby</option>
                                    <?php foreach ($modal_categories as $mc): ?>
                                        <?php $catName = is_array($mc) ? ($mc['category'] ?? $mc['name'] ?? '') : $mc; ?>
                                        <?php if (empty($catName)) {
                                            continue;
                                        } ?>
                                        <option value="<?= htmlspecialchars((string)$catName) ?>"><?= htmlspecialchars((string)$catName) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6">
                            <div class="se-filter-field">
                                <label for="seFilterLoc"><i class="fas fa-map-marker-alt me-1 text-muted" aria-hidden="true"></i>Lokalita</label>
                                <input type="text" name="loc" id="seFilterLoc" placeholder="Mesto alebo PSČ" aria-label="Lokalita (Mesto alebo PSČ)">
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="se-filter-field">
                                <label for="seFilterRating"><i class="fas fa-star me-1 text-warning" aria-hidden="true"></i>Min. hodnotenie</label>
                                <select name="rating" id="seFilterRating" aria-label="Minimálne hodnotenie">
                                    <option value="0">Akékoľvek</option>
                                    <option value="4">4.0+ ★ Odporúčané</option>
                                    <option value="4.5">4.5+ ★ Skvelé</option>
                                    <option value="5">5.0 ★ Špičkové</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="se-filter-field">
                                <label for="seFilterSort"><i class="fas fa-sort-amount-down me-1 text-muted" aria-hidden="true"></i>Zoradiť podľa</label>
                                <select name="sort" id="seFilterSort" aria-label="Zoradiť podľa">
                                    <option value="relevance">Najrelevantnejšie</option>
                                    <option value="rating">Najlepšie hodnotené</option>
                                    <option value="reviews">Najviac recenzií</option>
                                    <option value="distance">Najbližšie k vám</option>
                                    <option value="newest">Najnovšie pridané</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Toggles / Checkboxes -->
                    <div class="se-section-header mt-2">
                        <span class="se-section-subtitle">Ďalšie možnosti</span>
                    </div>
                    <div class="se-checkbox-grid">
                        <label class="se-check-card" for="modalOpenNow">
                            <input class="form-check-input" type="checkbox" name="open" value="now" id="modalOpenNow">
                            <span class="form-check-label">
                                <i class="fas fa-clock text-success me-1" aria-hidden="true"></i> Otvorené teraz
                            </span>
                        </label>
                        <label class="se-check-card" for="modalVerified">
                            <input class="form-check-input" type="checkbox" name="verified" value="1" id="modalVerified">
                            <span class="form-check-label">
                                <i class="fas fa-check-circle text-primary me-1" aria-hidden="true"></i> Iba overené prevádzky
                            </span>
                        </label>
                        <label class="se-check-card" for="modalBooking">
                            <input class="form-check-input" type="checkbox" name="booking" value="1" id="modalBooking">
                            <span class="form-check-label">
                                <i class="fas fa-calendar-check text-warning me-1" aria-hidden="true"></i> Online rezervácia
                            </span>
                        </label>
                    </div>
                    
                </div>

                <!-- Sticky Modal Footer with Actions -->
                <div class="se-modal-footer">
                    <button type="button" class="se-btn-reset" id="seResetBtn">
                        <i class="fas fa-undo me-1" aria-hidden="true"></i>Vymazať
                    </button>
                    <button type="submit" class="se-btn-submit flex-grow-1" id="seSubmitBtn">
                        <span>Zobraziť výsledky</span> <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
            
        </div>
    </div>
</div>