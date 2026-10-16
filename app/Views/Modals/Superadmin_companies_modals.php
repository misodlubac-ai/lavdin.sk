<?php

/**
 * View: Modals/Superadmin_companies_modals
 * Superadmin Tenant Business Modals
 *
 * Architectural Role:
 * Modal dialogues for creating new salon accounts, overriding subscription tiers, and issuing suspension notices.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/companies.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCompaniesController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/companies.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Modal: Company Edit/Create -->
<div class="modal fade" id="companyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content cat-style-34">
            <div class="modal-header pb-0 cat-style-35">
                <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36" id="companyModalTitle">Pridať spoločnosť</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-3">
                <form id="companyForm">
                    <input type="hidden" id="companyId" name="company_id">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Názov spoločnosti *</label>
                            <input type="text" class="form-control" id="companyName" name="name" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Subdoména *</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="companySubdomain" name="subdomain" required>
                                <span class="input-group-text">.lavdin.sk</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Email</label>
                            <input type="email" class="form-control" id="companyEmail" name="email">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Telefón</label>
                            <input type="text" class="form-control" id="companyPhone" name="phone">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Kategória</label>
                            <input type="text" class="form-control" id="companyCategory" name="category" placeholder="napr. Kaderníctvo">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label text-muted small fw-semibold">Mesto</label>
                            <input type="text" class="form-control" id="companyCity" name="city">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-12">
                            <label class="form-label text-muted small fw-semibold">Plán Predplatného (Tier)</label>
                            <select class="form-select" id="companyBillingPlan" name="billing_plan">
                                <option value="free">Free</option>
                                <option value="starter">Starter</option>
                                <option value="pro">Pro</option>
                                <option value="ultimate">Ultimate</option>
                            </select>
                            <div class="form-text text-muted small mt-1">
                                Manuálne nastavenie plateného plánu (Starter, Pro, Ultimate) bez aktívneho Stripe predplatného udelí dočasný aktívny prístup na <strong>30 dní</strong>. Free plán je bez časového obmedzenia.
                            </div>
                            <div id="companyGrantInfo" class="mt-2 small text-info" style="display:none;"></div>
                        </div>
                    </div>

                    <hr class="my-4 text-muted">
                    <h6 class="fw-bold mb-3" id="ownerSectionTitle">Údaje vlastníka</h6>

                    <div id="ownerGroup">
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Užívateľské meno *</label>
                                <input type="text" class="form-control" id="ownerUsername" name="owner_username">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label text-muted small fw-semibold">Email *</label>
                                <input type="email" class="form-control" id="ownerEmail" name="owner_email">
                            </div>
                        </div>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" id="companySendActivation" name="send_activation" value="1" checked>
                            <label class="form-check-label small" for="companySendActivation">
                                Vytvoriť účet a poslať aktivačný email
                            </label>
                        </div>
                    </div>
                    <div id="ownerInfoDisplay" style="display:none;" class="text-muted small">
                        Vlastník je už priradený. Zmenu vlastníka momentálne robte priamo v databáze.
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0 justify-content-between">
                <a href="#" id="btnImpersonateCompanyOwnerModal" class="btn btn-outline-primary" style="display: none;"><i class="fas fa-user-secret me-1"></i> Prihlásiť sa ako vlastník</a>
                <div>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                    <button type="button" class="btn btn-primary px-4" id="btnSaveCompany">Uložiť</button>
                </div>
            </div>
        </div>
    </div>
</div>
