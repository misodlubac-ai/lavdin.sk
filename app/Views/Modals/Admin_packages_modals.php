<?php

/**
 * View: Modals/Admin_packages_modals
 * Admin Service Packages Modals
 *
 * Architectural Role:
 * Modal dialogues for building service bundles, defining package discounts, and setting session redemption limits.
 *
 * Layout Mode:
 * Modal dialog component included in Admin/packages.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminPackagesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Admin/packages.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal: Create Package -->
<div class="modal fade" id="createPackageModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="createPackageForm" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Vytvoriť nový balíček</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Názov balíčka <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" required placeholder="napr. 5x Klasická masáž">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Cena (€) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="price" required min="1" step="0.01">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-bold">Popis (voliteľné)</label>
                        <textarea class="form-control" name="description" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Platnosť (dni)</label>
                        <input type="number" class="form-control" name="validity_days" value="365" required min="1">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-3">Služby v balíčku</h6>
                <div id="packageServicesContainer">
                    <div class="row g-2 mb-2 package-service-row">
                        <div class="col-md-8">
                            <select class="form-select" name="services[]" required>
                                <option value="">-- Vyberte službu --</option>
                                <?php foreach ($services as $srv): ?>
                                    <option value="<?= $srv['id'] ?>"><?= htmlspecialchars($srv['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control" name="quantities[]" placeholder="Počet" required min="1" value="1">
                        </div>
                        <div class="col-md-1">
                            <button type="button" class="btn btn-outline-danger w-100 btn-remove-parent-row">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 btn-add-service-row">
                    <i class="fas fa-plus me-1"></i>Pridať ďalšiu službu
                </button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zrušiť</button>
                <button type="submit" class="btn btn-primary fw-bold" id="btnSavePackage">Uložiť balíček</button>
            </div>
        </form>
    </div>
</div>
