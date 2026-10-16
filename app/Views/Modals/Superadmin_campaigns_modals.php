<?php

/**
 * View: Modals/Superadmin_campaigns_modals
 * Superadmin Marketing Campaigns Modals
 *
 * Architectural Role:
 * Modal dialogues for composing platform broadcast campaigns, segmenting user cohorts, and scheduling email/SMS dispatches.
 *
 * Layout Mode:
 * Modal dialog component included in Superadmin/campaigns.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Superadmin\SuperadminCampaignsController::index().
 *
 * Layout & Partial Dependencies:
 * - Parent View: app/Views/Superadmin/campaigns.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<!-- Compose Modal -->
<div class="modal fade" id="composeEmailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content cat-style-34">
            <div class="modal-header pb-0 cat-style-35">
                <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36">Nová správa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 pt-3">
                <form method="POST" id="composeForm">
                    <input type="hidden" name="csrf_token"
                        value="<?= generate_csrf_token() ?>">
                    <input type="hidden" name="action" value="send_email">

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Komu (E-mail)</label>
                        <input type="text" name="to_email" class="form-control" list="superadminUsersList"
                            placeholder="E-mailové adresy oddelené čiarkou" required autocomplete="off">
                        <datalist id="superadminUsersList">
                            <?php if (!empty($all_users) && is_array($all_users)): ?>
                            <?php foreach ($all_users as $u): ?>
                            <option
                                value="<?= htmlspecialchars($u['email'] ?? '') ?>">
                                <?php echo htmlspecialchars($u['username'] ?? '');
                                if (!empty($u['firstname']) || !empty($u['lastname'])): ?>
                                (<?= htmlspecialchars(trim(($u['firstname'] ?? '') . ' ' . ($u['lastname'] ?? ''))); ?>
                                )<?php endif; ?>
                                [<?= htmlspecialchars($u['role'] ?? '') ?>]
                            </option>
                            <?php endforeach;
                            endif; ?>
                        </datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Meno príjemcu (Voliteľné)</label>
                        <input type="text" name="to_name" class="form-control" placeholder="Zákazník">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Predmet</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-semibold">Správa (HTML podporované)</label>
                        <textarea name="body" class="form-control" rows="8" required></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="submit" form="composeForm" class="btn btn-primary px-4"><i
                        class="fas fa-paper-plane me-2"></i> Odoslať</button>
            </div>
        </div>
    </div>
</div>