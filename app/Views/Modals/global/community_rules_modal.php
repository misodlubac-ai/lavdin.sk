<?php

/**
 * View: Modals/global/community_rules_modal
 * Community Rules & Guidelines Dialog
 *
 * Architectural Role:
 * Community forum guidelines popup explaining etiquette, respectful communication, anti-spam rules, and moderation policies.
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
?>
<!-- Community Rules Modal -->
<div class="modal fade" id="communityRulesModal" tabindex="-1" aria-labelledby="communityRulesModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title" id="communityRulesModalLabel">Pravidlá komunity</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvoriť"></button>
            </div>
            <div class="modal-body">
                <p>Pred vašou prvou komunitnou aktivitou vás prosíme o prečítanie a súhlas s našimi pravidlami komunity. Naším cieľom je udržiavať bezpečné a konštruktívne prostredie.</p>
                
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="acceptCommunityRulesCheck">
                        <label class="form-check-label" for="acceptCommunityRulesCheck">
                            Súhlasím s <a href="/legal/community" target="_blank">Pravidlami komunity</a> 
                            (a beriem na vedomie <a href="/privacy" target="_blank">Zásady ochrany súkromia</a>).
                    </label>
                </div>
                
                <div id="communityRulesError" class="text-danger mb-3 d-none">
                    Musíte súhlasiť s pravidlami komunity.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Zrušiť</button>
                <button type="button" class="btn btn-primary" id="btnAcceptCommunityRules">Pokračovať</button>
            </div>
        </div>
    </div>
</div>



<?php
\App\Core\Classes\JsLoader::addScript('page_modals_global_community_rules_modal_v2.js');
?>
<?php if (!empty($community_acceptance_required)): ?>
    <?php \App\Core\Classes\JsLoader::addVar('PROMPT_COMMUNITY_RULES', true); ?>
<?php endif; ?>
