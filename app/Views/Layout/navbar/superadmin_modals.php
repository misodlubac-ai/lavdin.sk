<?php





/**
 * View: Layout/navbar/superadmin_modals
 * Superadmin Quick Action Modal Launchers
 *
 * Architectural Role:
 * Hidden modal containers and quick launchers embedded in header navbar for platform superadmins.
 *
 * Layout Mode:
 * Navbar partial component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage() when $is_superadmin is true.
 *
 * Layout & Partial Dependencies:
 * - Parent Navbar: app/Views/Layout/navbar/navbar.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_superadmin         Whether user has superadmin rights
 * @var string         $host                  Context variable
 */

if ((bool)($is_superadmin_real ?? false)): ?>
<!-- Nav Impersonation Modal -->
<div id="superadmin-modals-wrapper">
    <div class="modal fade" id="navImpersonationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content cat-style-34 border-0 shadow-lg">
                <div class="modal-header pb-0 cat-style-35 border-bottom border-secondary border-opacity-25">
                    <h5 class="modal-title fw-bold d-flex align-items-center cat-style-36">
                        <i class="fas fa-users me-2 text-primary"></i> Impersonácia užívateľa
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-3 border-bottom border-secondary border-opacity-25"
                        style="background: rgba(0,0,0,0.1);">
                        <div class="input-group">
                            <span
                                class="input-group-text bg-transparent border-secondary border-opacity-50 text-muted border-end-0">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="navUsersSearch"
                                class="form-control bg-transparent border-secondary border-opacity-50 border-start-0 shadow-none text-body"
                                placeholder="Hľadať užívateľa podľa mena, emailu...">
                        </div>
                    </div>
                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-hover align-middle mb-0" id="navUsersTable">
                            <tbody id="navUsersTableBody">
                                <tr>
                                    <td class="text-center py-5 text-muted border-0">
                                        <div class="spinner-border spinner-border-sm me-2 text-primary" role="status">
                                        </div>
                                        Načítavam
                                        dáta...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="p-2 border-top border-secondary border-opacity-25 text-center small text-muted"
                        id="navUsersPaginationInfo" style="background: rgba(0,0,0,0.1);">
                        Zadajte hľadaný výraz pre zobrazenie výsledkov
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>