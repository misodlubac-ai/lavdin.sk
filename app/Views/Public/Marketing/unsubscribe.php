<?php

/**
 * View: Public/Marketing/unsubscribe
 * Marketing Broadcast Opt-Out Feedback
 *
 * Architectural Role:
 * One-click opt-out confirmation page for marketing broadcast lists complying with CAN-SPAM and GDPR.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\MarketingController::unsubscribe() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $email                 Unsubscribed email address
 */
?>
<div class="container py-5">
    <div class="mx-auto" style="max-width: 600px;">
        <div class="text-center mb-5">
            <div style="font-size: 3rem; margin-bottom: 1rem;"><i class="fas fa-envelope"></i></div>
            <h1 class="fw-bolder mb-2" style="letter-spacing: -0.5px;">Nastavenia e-mailov</h1>
            <p class="text-muted">Pre adresu: <strong><?= htmlspecialchars($masked_email) ?></strong></p>
        </div>

        <?php if ($success_msg): ?>
        <div class="alert alert-success shadow-sm mb-4 d-flex align-items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <?= htmlspecialchars($success_msg) ?>
        </div>
        <?php endif; ?>

        <?php if ($prefs['unsubscribed_all']): ?>
        <!-- Unsubscribed State -->
        <div class="card shadow-sm mb-4">
            <div class="card-body p-5 text-center">
                <div
                    style="width: 80px; height: 80px; margin: 0 auto 24px; background: #fef2f2;  display: flex; align-items: center; justify-content: center; font-size: 2rem;">
                    <i class="fas fa-bell-slash text-danger"></i>
                </div>
                <h4 class="fw-bold mb-3">Ste odhlásení z e-mailov</h4>
                <p class="text-muted mb-4">Momentálne nedostávate žiadne marketingové e-maily. Transakčné e-maily
                    (potvrdenia rezervácií) budú naďalej doručované.</p>
                <form method="POST">
                    <input type="hidden" name="action" value="resubscribe">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                        <i class="fas fa-bell me-2"></i> Znova prihlásiť na odber
                    </button>
                </form>
            </div>
        </div>
        <?php else: ?>
        <!-- Preferences Form -->
        <form method="POST">
            <input type="hidden" name="action" value="update_prefs">

            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4"><i class="fas fa-sliders-h text-primary me-2"></i> Vyberte typy e-mailov
                    </h5>

                    <div class="mb-3 p-3 rounded-3" style="background: #f8fafc;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold" for="pref_reminders"><i
                                        class="fas fa-calendar-alt me-1 text-muted"></i> Pripomenutia termínov</label>
                                <div class="text-muted small">E-mail 24 hodín pred Vašim termínom.</div>
                            </div>
                            <input class="form-check-input" type="checkbox" id="pref_reminders" name="pref_reminders"
                                <?= $prefs['pref_reminders'] ? 'checked' : '' ?> style="width: 3em; height: 1.5em;">
                        </div>
                    </div>

                    <div class="mb-3 p-3 rounded-3" style="background: #f8fafc;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold" for="pref_followups"><i
                                        class="fas fa-star me-1 text-muted"></i> Hodnotenia po návšteve</label>
                                <div class="text-muted small">E-mail po návšteve s možnosťou hodnotenia.</div>
                            </div>
                            <input class="form-check-input" type="checkbox" id="pref_followups" name="pref_followups"
                                <?= $prefs['pref_followups'] ? 'checked' : '' ?> style="width: 3em; height: 1.5em;">
                        </div>
                    </div>

                    <div class="mb-3 p-3 rounded-3" style="background: #f8fafc;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold" for="pref_winback"><i
                                        class="fas fa-hand-paper me-1 text-muted"></i> Pripomenutia neaktivity</label>
                                <div class="text-muted small">E-mail keď ste nás dlho nenavštívili.</div>
                            </div>
                            <input class="form-check-input" type="checkbox" id="pref_winback" name="pref_winback"
                                <?= $prefs['pref_winback'] ? 'checked' : '' ?> style="width: 3em; height: 1.5em;">
                        </div>
                    </div>

                    <div class="mb-3 p-3 rounded-3" style="background: #f8fafc;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold" for="pref_birthday"><i
                                        class="fas fa-birthday-cake me-1 text-muted"></i> Narodeninové priania</label>
                                <div class="text-muted small">E-mail s prianiami a zľavou na narodeniny.</div>
                            </div>
                            <input class="form-check-input" type="checkbox" id="pref_birthday" name="pref_birthday"
                                <?= $prefs['pref_birthday'] ? 'checked' : '' ?> style="width: 3em; height: 1.5em;">
                        </div>
                    </div>

                    <div class="p-3 rounded-3" style="background: #f8fafc;">
                        <div class="form-check form-switch d-flex align-items-center justify-content-between">
                            <div>
                                <label class="form-check-label fw-bold" for="pref_marketing">📣 Marketingové
                                    akcie</label>
                                <div class="text-muted small">Novinky, zľavy a špeciálne ponuky.</div>
                            </div>
                            <input class="form-check-input" type="checkbox" id="pref_marketing" name="pref_marketing"
                                <?= $prefs['pref_marketing'] ? 'checked' : '' ?> style="width: 3em; height: 1.5em;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-3 justify-content-between align-items-center">
                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm w-100 w-sm-auto">
                    <i class="fas fa-save me-2"></i> Uložiť preferencie
                </button>
            </div>
        </form>

        <!-- Unsubscribe All -->
        <div class="text-center mt-4 pt-4 border-top">
            <form method="POST" class="js-confirm-submit"
                data-confirm-msg="Naozaj sa chcete odhlásiť zo všetkých marketingových e-mailov?">
                <input type="hidden" name="action" value="unsubscribe_all">
                <button type="submit" class="btn btn-link text-danger text-decoration-none fw-bold small">
                    <i class="fas fa-times-circle me-1"></i> Odhlásiť sa zo všetkých marketingových e-mailov
                </button>
            </form>
            <p class="text-muted small mt-2">Transakčné e-maily (potvrdenia rezervácií, zmeny stavu) budú naďalej
                doručované.</p>
        </div>
        <?php endif; ?>
    </div>
</div>