<?php

/**
 * View: Modals/global/manual_modal
 * Interactive Platform Documentation Modal
 *
 * Architectural Role:
 * Interactive help modal providing searchable documentation, video tutorials, and feature explainers for tenant admins.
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
// app/Views/Modals/Client/manual_modal.php
?>
<div class="modal fade" id="manualHelpModal" tabindex="-1" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg">
		<div class="modal-content shadow-lg"
			style=" overflow: hidden;">
			<div class="modal-header bg-gradient-brand py-4 px-4">
				<div class="d-flex align-items-center gap-3">
					<div class="text-primary d-flex align-items-center justify-content-center"
						style="width: 48px; height: 48px;  box-shadow: var(--shadow-sm);">
						<i id="manualHelpModalIcon" class="fas fa-spinner fa-spin fa-xl"></i>
					</div>
					<h5 class="modal-title fw-bold mb-0" id="manualHelpModalTitle"
						style="font-family: var(--font-heading, 'Outfit', sans-serif); font-size: 1.25rem; letter-spacing: -0.02em;">
						Načítavam...
					</h5>
				</div>
				<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
					data-modal-close="manualHelpModal"></button>
			</div>
			<div class="modal-body p-4 p-lg-5" id="manualHelpModalContent"
				style="font-size: 0.95rem; color: var(--color-text-main); line-height: 1.6;">
				<div class="d-flex justify-content-center my-4">
					<div class="spinner-border text-primary" role="status">
						<span class="visually-hidden">Načítavam...</span>
					</div>
				</div>
			</div>
			<div class="modal-footer border-top py-3 px-4" style="background: var(--color-bg-subtle, #f8fafc);">
				<button type="button" class="btn btn-lavdin-primary px-4 fw-bold shadow-sm" data-bs-dismiss="modal"
					data-modal-close="manualHelpModal"
					style=" padding-top: 10px; padding-bottom: 10px;">Rozumiem</button>
			</div>
		</div>
	</div>
</div>
