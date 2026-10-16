<?php



/**
 * View: Layout/navbar/notifications
 * Real-Time Notifications Dropdown
 *
 * Architectural Role:
 * Notification bell dropdown listing unread appointment reminders, message alerts, system updates, and mark-as-read actions.
 *
 * Layout Mode:
 * Navbar partial component.
 *
 * Upstream Rendering Controller:
 * \App\Core\Classes\View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Navbar: app/Views/Layout/navbar/navbar.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var bool           $is_logged_in          User authentication state
 * @var int|null       $user_id               Current user ID
 */
?>
<li>
    <div class="lv-menu__label"><i class="fas fa-bell"></i>Upozornenia</div>
</li>
<li>
    <a class="dropdown-item" href="/chat">
        <span class="lv-menu__ico"><i class="fas fa-comments"></i></span>
        <span class="flex-grow-1">Správy</span>
        <span class="unread-count-badge lv-badge lv-badge--inline" style="display:none;">0</span>
    </a>
</li>

<?php

/** @var array $role */

if (in_array($role, ['company_admin', 'admin', 'employee'])): ?>
    <li>
        <a class="dropdown-item"
            href="<?= PANEL_URL; ?>/<?= $role === 'employee' ? 'employee' : 'admin'; ?>/reservations">
            <span class="lv-menu__ico lv-tone-emerald"><i class="fas fa-calendar-check"></i></span>
            <span class="flex-grow-1">Rezervácie</span>
            <span class="res-unread-count-badge lv-badge lv-badge--inline" style="display:none;">0</span>
        </a>
    </li>
<?php endif; ?>
<?php if ($role === 'superadmin'): ?>
    <li>
        <a class="dropdown-item" href="<?= PANEL_URL; ?>/superadmin/support_inbox">
            <span class="lv-menu__ico lv-tone-amber"><i class="fas fa-headset"></i></span>
            <span class="flex-grow-1">Podpora</span>
            <span class="support-unread-badge lv-badge lv-badge--inline" style="display:none;">0</span>
        </a>
    </li>
<?php endif; ?>

<li>
    <hr class="lv-menu__sep">
</li>
<li>
    <div class="lv-menu__label lv-menu__label--split">
        <span><i class="fas fa-history"></i>História</span>
        <button type="button" class="lv-menu__link markAllNotificationsRead">Vymazať všetko</button>
    </div>
</li>
<li class="dynamic-notifications-wrapper">
    <ul class="dynamic-notifications-list lv-menu__scroll list-unstyled m-0 p-0">
        <li><span class="dropdown-item text-muted small text-center">Načítavam...</span></li>
    </ul>
</li>