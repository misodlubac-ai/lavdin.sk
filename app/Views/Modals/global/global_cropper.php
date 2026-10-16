<?php


/**
 * View: Modals/global/global_cropper
 * Interactive Image Cropping & Ratio Modal
 *
 * Architectural Role:
 * Client-side image cropping modal allowing users and merchants to crop avatars, salon covers, and portfolio images to exact aspect ratios.
 *
 * Layout Mode:
 * Global modal partial.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Cropper.js library integration
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */

?>

<style <?php defined('APP_ARMOR') ? APP_ARMOR : null; ?>>
    @media screen and (max-width: 768px) {
        #globalCropperModal .modal-dialog {
            --bs-modal-margin: 10rem 0.5rem 0 0.5rem;
        }
    }
</style>
<!-- Global Cropper Modal 
    -->
<div class="modal fade" id="globalCropperModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static"
    style="z-index: 2100;">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content shadow-lg"
            style=" overflow: hidden; background: var(--bs-body-bg);">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-crop-alt text-primary me-2"></i> Úprava obrázka pred
                    nahratím</h5>
                <button type="button" class="btn-close" id="globalCropperCancelHeader" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="border" style=" padding: 15px;">
                            <div class="cropper-wrapper"
                                style=" height: 60vh; max-height: 600px; min-height: 300px; overflow: hidden; width: 100%;">
                                <img id="globalCropperImage"
                                    src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                                    alt="Obrázok na orezanie"
                                    style="max-width: 100%; max-height: 100%; display: none;">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card shadow-sm h-100" >
                            <div class="card-body d-flex flex-column">
                                <h6 class="fw-bold mb-3">Nastavenie orezu</h6>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-muted">Pomer strán</label>
                                    <select class="form-select" id="globalCropperRatio">
                                        <option value="NaN">Voľný (Free)</option>
                                        <option value="1">1:1 (Štvorec - Profil/Avatar)</option>
                                        <option value="1.3333333333333333">4:3 (Štandard - Služby)</option>
                                        <option value="1.7777777777777777">16:9 (Širokouhlý - Banner)</option>
                                        <option value="2">2:1 (Hlavička)</option>
                                    </select>
                                    <div class="form-text small">Zvoľte pomer podľa typu obrázka.</div>
                                </div>

                                <div class="mt-auto d-flex flex-column gap-2">
                                    <button type="button"
                                        class="btn btn-primary w-100 fw-bold shadow-sm py-2 d-flex align-items-center justify-content-center"
                                        id="globalCropperSaveBtn" >
                                        <i class="fas fa-check-circle me-2"></i> Orezať a pokračovať
                                    </button>
                                    <button type="button"
                                        class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center"
                                        id="globalCropperSkipBtn" >
                                        <i class="fas fa-forward me-2"></i> Nahrať pôvodný obrázok
                                    </button>
                                    <button type="button"
                                        class="btn btn-link text-danger w-100 text-decoration-none mt-2"
                                        id="globalCropperCancelBtn">
                                        Zrušiť nahrávanie
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>