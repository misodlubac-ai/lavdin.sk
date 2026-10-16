<?php


/**
 * View: Public/Legal/report_content
 * Content Violation & Infringement Report Form
 *
 * Architectural Role:
 * Legal inquiry form allowing consumers and copyright holders to report abusive listings, impersonation, or IP violations.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\LegalController::reportContent() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $current_csrf_token    CSRF protection token
 */
$csrfToken = \App\Core\Classes\Security::generateCsrfToken();
$prefillTargetType = htmlspecialchars((string)($target_type ?? 'general'));
$prefillTargetId = htmlspecialchars((string)($target_id ?? ''));
$prefillTargetUrl = htmlspecialchars((string)($target_url ?? ''));
$prefillReason = htmlspecialchars((string)($reason_category ?? ''));
$prefillDetails = htmlspecialchars((string)($details ?? ''));
$prefillReporterName = htmlspecialchars((string)($reporter_name ?? ''));
$prefillReporterEmail = htmlspecialchars((string)($reporter_email ?? ''));
?>

<div class="lnd-doc-hero">
    <div class="lnd-doc-hero-grid" aria-hidden="true"></div>
    <div class="container">
        <div class="lnd-doc-hero-content reveal-up">
            <div class="lnd-doc-hero-icon" aria-hidden="true"><i class="fas fa-flag"></i></div>
            <div class="lnd-doc-hero-label"><i class="fas fa-shield-alt" aria-hidden="true"></i> Digitálne služby (DSA)</div>
            <h1 class="lnd-doc-hero-title">Oznámenie nezákonného obsahu</h1>
        </div>
    </div>
</div>

<div class="lnd-doc-wrap">
    <div class="container">
        <div class="lnd-doc-card reveal-up active" style="max-width: 860px; margin: 0 auto;">
            <div class="lnd-doc-badge">
                <i class="fas fa-balance-scale me-1"></i> Nariadenie (EÚ) 2022/2065 (DSA, článok 16)
            </div>

            <h2 class="lnd-doc-title">Formulár na nahlásenie nezákonného obsahu</h2>
            <p class="text-muted mt-2 mb-4">
                Tento mechanizmus slúži na oznamovanie informácií alebo obsahu, ktorý považujete za nezákonný v zmysle platných právnych predpisov Slovenskej republiky a Európskej únie. Každé oznámenie posudzujeme zodpovedne a bez zbytočného odkladu.
            </p>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success p-4 shadow-sm rounded mb-4" role="alert">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <i class="fas fa-check-circle fs-3 text-success"></i>
                        <h4 class="alert-heading mb-0 fw-bold">Oznámenie bolo úspešne odoslané</h4>
                    </div>
                    <p class="mb-2">Ďakujeme za vaše oznámenie. Váš podnet bol zaevidovaný pod referenčným kódom:</p>
                    <div class="p-2 bg-light border rounded font-monospace fw-bold fs-5 text-dark text-center my-3">
                        #DSA-<?= htmlspecialchars((string)($report_id ?? 'REC')); ?>
                    </div>
                    <p class="small text-muted mb-0">
                        Potvrdenie o prijatí a následné rozhodnutie o prijatých opatreniach vám zašleme na uvedenú e-mailovú adresu v súlade s článkom 16 nariadenia DSA.
                    </p>
                </div>
                <div class="text-center pt-3">
                    <a href="/" class="btn btn-primary px-4 py-2">Späť na hlavnú stránku</a>
                </div>
            <?php else: ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger p-3 mb-4 rounded d-flex align-items-center gap-2" role="alert">
                        <i class="fas fa-exclamation-triangle fs-5"></i>
                        <div><?= htmlspecialchars($error); ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/nahlasit-obsah" id="dsaReportForm" class="needs-validation">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken; ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="target_type" class="form-label fw-bold small text-uppercase text-muted">Typ oznamovaného obsahu *</label>
                            <select class="form-select" id="target_type" name="target_type" required>
                                <option value="general" <?= ($prefillTargetType === 'general') ? 'selected' : ''; ?>>Všeobecný obsah / webová stránka</option>
                                <option value="review" <?= ($prefillTargetType === 'review') ? 'selected' : ''; ?>>Užívateľská recenzia</option>
                                <option value="forum_topic" <?= ($prefillTargetType === 'forum_topic') ? 'selected' : ''; ?>>Téma vo fóre</option>
                                <option value="forum_post" <?= ($prefillTargetType === 'forum_post') ? 'selected' : ''; ?>>Príspevok / odpoveď vo fóre</option>
                                <option value="company_profile" <?= ($prefillTargetType === 'company_profile') ? 'selected' : ''; ?>>Profil prevádzky / firmy</option>
                                <option value="user_profile" <?= ($prefillTargetType === 'user_profile') ? 'selected' : ''; ?>>Používateľský profil</option>
                                <option value="chat_message" <?= ($prefillTargetType === 'chat_message') ? 'selected' : ''; ?>>Správa v chate</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="target_id" class="form-label fw-bold small text-uppercase text-muted">ID obsahu (ak je známe)</label>
                            <input type="number" class="form-control" id="target_id" name="target_id" placeholder="napr. 124" value="<?= $prefillTargetId; ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="target_url" class="form-label fw-bold small text-uppercase text-muted">Presná URL adresa obsahu alebo kontext</label>
                        <input type="text" class="form-control" id="target_url" name="target_url" placeholder="https://..." value="<?= $prefillTargetUrl; ?>">
                        <div class="form-text">Uveďte presnú URL adresu, kde sa nezákonný obsah nachádza, alebo dodatočný kontext na jeho presnú lokalizáciu.</div>
                    </div>

                    <div class="mb-3">
                        <label for="reason_category" class="form-label fw-bold small text-uppercase text-muted">Dôvod nezákonnosti *</label>
                        <select class="form-select" id="reason_category" name="reason_category" required>
                            <option value="">-- Vyberte kategóriu dôvodu --</option>
                            <option value="hate_speech" <?= ($prefillReason === 'hate_speech') ? 'selected' : ''; ?>>Nenávistné prejavy, diskriminácia, podnecovanie k násiliu</option>
                            <option value="copyright" <?= ($prefillReason === 'copyright') ? 'selected' : ''; ?>>Porušenie autorských práv alebo priemyselného vlastníctva</option>
                            <option value="defamation" <?= ($prefillReason === 'defamation') ? 'selected' : ''; ?>>Ohováranie, nepravdivé informácie, poškodzovanie dobrej povesti</option>
                            <option value="harassment" <?= ($prefillReason === 'harassment') ? 'selected' : ''; ?>>Obťažovanie, vyhrážanie, kyberšikana</option>
                            <option value="privacy" <?= ($prefillReason === 'privacy') ? 'selected' : ''; ?>>Neoprávnené zverejnenie osobných údajov (GDPR / ochrana súkromia)</option>
                            <option value="fraud" <?= ($prefillReason === 'fraud') ? 'selected' : ''; ?>>Podvod, phishing, klamlivé obchodné praktiky</option>
                            <option value="violence" <?= ($prefillReason === 'violence') ? 'selected' : ''; ?>>Násilie, propagácia terorizmu, nebezpečné konanie</option>
                            <option value="illegal_goods" <?= ($prefillReason === 'illegal_goods') ? 'selected' : ''; ?>>Nelegálny tovar, zakázané látky alebo služby bez oprávnenia</option>
                            <option value="other" <?= ($prefillReason === 'other') ? 'selected' : ''; ?>>Iné porušenie právnych predpisov</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="details" class="form-label fw-bold small text-uppercase text-muted">Podrobné odôvodnenie *</label>
                        <textarea class="form-control" id="details" name="details" rows="5" required placeholder="Uveďte dostatočne podrobné vysvetlenie dôvodov, prečo považujete daný obsah za nezákonný..."><?= $prefillDetails; ?></textarea>
                        <div class="form-text">Popíšte skutkové okolnosti a prečo je obsah v rozpore so zákonmi alebo pravidlami.</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="reporter_name" class="form-label fw-bold small text-uppercase text-muted">Meno a priezvisko / Názov subjektu *</label>
                            <input type="text" class="form-control" id="reporter_name" name="reporter_name" required placeholder="Vaše meno alebo názov organizácie" value="<?= $prefillReporterName; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="reporter_email" class="form-label fw-bold small text-uppercase text-muted">Kontaktný e-mail *</label>
                            <input type="email" class="form-control" id="reporter_email" name="reporter_email" required placeholder="meno@priklad.sk" value="<?= $prefillReporterEmail; ?>">
                            <div class="form-text">Na tento e-mail vám zašleme potvrdenie o prijatí a rozhodnutie.</div>
                        </div>
                    </div>

                    <div class="form-check p-3 bg-light border rounded mb-4">
                        <input class="form-check-input ms-0 me-3" type="checkbox" value="1" id="good_faith" name="good_faith" required <?= !empty($good_faith) ? 'checked' : ''; ?>>
                        <label class="form-check-label small" for="good_faith">
                            <strong>Potvrdenie dobrej viery:</strong> Vyhlasujem v dobrej viere, že informácie a tvrdenia uvedené v tomto oznámení sú presné a úplné (vyžadované v zmysle článku 16 ods. 2 písm. c nariadenia DSA).
                        </label>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <a href="/legal" class="btn btn-outline-secondary px-4 py-2">
                            <i class="fas fa-arrow-left me-1"></i> Späť na dokumenty
                        </a>
                        <button type="submit" class="btn btn-danger px-4 py-2 fw-bold" id="dsaSubmitBtn">
                            <i class="fas fa-paper-plane me-1"></i> Odoslať oznámenie
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
