<?php



/**
 * View: User/dashboard/hero
 * User Dashboard Hero Profile Header
 *
 * Architectural Role:
 * Client dashboard header banner featuring user avatar, loyalty level, quick stats, and next appointment alert.
 *
 * Layout Mode:
 * Partial sub-template included in User/index.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\User\UserIndexController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Parent Dashboard: app/Views/User/index.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $user                  Client user entity profile data
 * @var array          $stats                 Key activity metrics summary
 * @var array          $company_fields        Company fields data
 * @var array          $f                     User data
 * @var string         $greeting              Greeting message
 * @var string         $greeting_emoji        Greeting emoji
 * @var string         $initials              User initials
 * @var string         $avatar_path           User avatar path
 * @var array          $current_rank          Current rank data
 * @var array|null     $next_rank             Next rank data
 * @var int            $xp                    User XP
 * @var int            $progress              Progress percentage to next rank
 * @var int            $upcoming_count        Count of upcoming appointments
 * @var int            $completed_count       Count of completed appointments
 * @var int            $fav_count             Count of favorite items
 * @var array          $ongoing_res           Ongoing reservations
 * @var array          $upcoming_res          Upcoming reservations
 */

if (($view ?? false) === 'overview'): ?>
<div style="box-shadow: none;" class="hub-hero reveal-up mb-2">
    <div class="hub-hero-grid">
        <div class="d-flex align-items-center gap-4 flex-wrap flex-md-nowrap">

            <!-- Avatar -->
            <div class="hub-avatar-wrap" id="hubAvatarTrigger" style="cursor:pointer;">
                <?php if ($avatar_path): ?>
                <img id="hubAvatarImg" src="<?= htmlspecialchars($avatar_path); ?>" class="hub-avatar" alt="Avatar">
                <?php else: ?>
                <div id="hubAvatarInit" class="hub-avatar d-flex align-items-center justify-content-center fw-bold fs-2"
                    style="background:<?= $current_rank['gradient']; ?>;position:relative;overflow:hidden;">
                    <span
                        style="position:relative;z-index:2;text-shadow:0 2px 10px rgba(0,0,0,0.3);"><?= $initials; ?></span>
                    <div style="position:absolute;inset:0;background:rgba(255,255,255,0.1);backdrop-filter:blur(4px);">
                    </div>
                </div>
                <img id="hubAvatarImg" src="" class="hub-avatar" alt="Avatar" style="display:none;">
                <?php endif; ?>
                <div
                    style="position:absolute;bottom:0;right:0;width:32px;height:32px;background:var(--dash-primary);border:3px solid #0f172a;display:flex;align-items:center;justify-content:center;font-size:0.7rem;box-shadow:0 4px 10px rgba(0,0,0,0.3);transition:transform 0.2s;">
                    <i class="fas fa-camera"></i>
                </div>
            </div>
            <input type="file" id="hubAvatarInput" accept="image/*" style="display:none;">

            <!-- User info -->
            <div class="hub-user-info flex-fill min-w-0">
                <!-- Greeting (time-aware) -->
                <div class="small fw-semibold mb-1"
                    style="color:rgba(255,255,255,0.65);letter-spacing:.5px; text-transform: uppercase;">
                    <?= $greeting; ?> <?= $greeting_emoji; ?>
                </div>
                <h1 class="hub-title" style="margin-bottom: 8px !important;">
                    <?= htmlspecialchars(($f ?? false) ?: 'Zákazník'); ?>!
                </h1>
                <!-- Appointment context line -->
                <div class="hub-appointment-context" style="display:flex; align-items:center; gap: 8px;">
                    <i class="fas fa-info-circle text-primary" style="opacity: 0.8;"></i>
                    <?php
                            $today_date = date('Y-m-d');
$total_today = 0;
foreach (array_merge($ongoing_res, $upcoming_res) as $r) {
    if ($r['date'] === $today_date) {
        $total_today++;
    }
}
if ($total_today > 0) {
    echo 'Dnes máš <strong style="color:#93c5fd">' . $total_today . '</strong> ' .
        ($total_today === 1 ? 'naplánovaný termín' : ($total_today < 5 ? 'naplánované termíny' : 'naplánovaných termínov')) . '.';
} else {
    echo 'Dnes si môžete užiť deň bez termínov.';
}
?>
                </div>
                <!-- Rank pill + XP -->
                <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
                    <span class="glass-pill">
                        <i class="<?= $current_rank['icon']; ?> me-1" style="color:<?= $current_rank['color']; ?>"></i>
                        <?= $current_rank['name']; ?>
                    </span>
                    <span class="-50 small fw-bold d-flex align-items-center">
                        <img src="/favicon.png" alt="XP"
                            style="width: 14px; height: 14px; margin-right: 4px; object-fit: contain;">
                        <?= number_format($xp); ?> XP
                    </span>
                    <?php if ($next_rank): ?>
                    <span class="-50" style="font-size:.75rem;">
                        &nbsp;·&nbsp; <?= number_format($next_rank['min_xp'] - $xp); ?> XP do
                        <?= htmlspecialchars($next_rank['name']); ?>
                    </span>
                    <?php endif; ?>
                </div>
                <!-- XP progress bar -->
                <div style="max-width:320px;">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="hub-stat-lab" style="color:rgba(255,255,255,0.5);font-size:.72rem;">Postup
                            k <?= $next_rank['name'] ?? 'Elite'; ?></span>
                        <span class="fw-bold"
                            style="font-size:.72rem;color:rgba(255,255,255,0.6);"><?= $progress; ?>%</span>
                    </div>
                    <div class="dash-progress-track"
                        style="background:rgba(255,255,255,0.1);height:6px;">
                        <div class="dash-progress-fill" id="hubProgress" data-target="<?= $progress; ?>"
                            style="width:0%;background:<?= $current_rank['gradient']; ?>;transition:width 1.2s cubic-bezier(0.4,0,0.2,1);">
                        </div>
                    </div>
                </div>
                <!-- Global Premium Search Trigger -->
                <div class="d-search-wrap mt-3" style="max-width:420px; cursor: pointer;" id="openSearchEngine">
                    <i class="fas fa-search d-search-icon"></i>
                    <div class="d-search-input d-flex align-items-center" style="cursor: pointer; opacity: 0.9;">
                        Hľadajte salón, mesto, zmenu…
                    </div>
                </div>
            </div>
        </div>

        <!-- Desktop stat counters -->
        <div class="hub-stats-row d-none d-lg-flex">
            <div class="hub-stat-item">
                <div class="hub-stat-val"><?= $upcoming_count; ?></div>
                <div class="hub-stat-lab">Aktívne</div>
            </div>
            <div class="hub-stat-item">
                <div class="hub-stat-val"><?= $completed_count; ?></div>
                <div class="hub-stat-lab">História</div>
            </div>
            <div class="hub-stat-item">
                <div class="hub-stat-val"><?= $fav_count; ?></div>
                <div class="hub-stat-lab">Obľúbené</div>
            </div>
        </div>
    </div>
</div>

<?php
// Global Notifications / System Alerts Widget
$db = $GLOBALS['app']->get(\App\Core\Classes\Database::class);
$latest_notification = $db->fetchRow("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY id DESC LIMIT 1", [(int)$_SESSION['user_id']]);

if ($latest_notification): ?>
<div class="dash-card mb-4 reveal-up d-flex align-items-center justify-content-between"
    style="padding: 16px 24px; border-left: 4px solid #ef4444; background: linear-gradient(90deg, rgba(239,68,68,0.05), transparent);">
    <div class="d-flex align-items-center gap-3">
        <div style="width: 40px; height: 40px; background: rgba(239,68,68,0.1); color: #ef4444;  display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
            <i class="fas fa-bell fa-shake"></i>
        </div>
        <div>
            <h6 class="mb-0 fw-bold" style="font-size: 0.95rem; color: var(--dash-text);"><?= htmlspecialchars($latest_notification['title']) ?></h6>
            <p class="mb-0 small" style="color: var(--dash-text-muted);"><?= htmlspecialchars($latest_notification['message']) ?></p>
        </div>
    </div>
    <a href="<?= htmlspecialchars($latest_notification['link'] ?? '/chat') ?>" class="btn btn-sm btn-danger fw-bold" >
        Zobraziť
    </a>
</div>
<?php else: ?>
<div class="dash-card mb-4 reveal-up d-flex align-items-center justify-content-between"
    style="padding: 16px 24px; border-left: 4px solid var(--color-blue-500); background: linear-gradient(90deg, rgba(37,99,235,0.05), transparent);">
    <div class="d-flex align-items-center gap-3">
        <div
            style="width: 40px; height: 40px; background: rgba(37,99,235,0.1); color: var(--color-blue-600);  display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
            <i class="fas fa-check-circle"></i>
        </div>
        <div>
            <h6 class="mb-0 fw-bold" style="color: var(--dash-text); font-size: 0.95rem;">Žiadne nové správy</h6>
            <p class="mb-0 small" style="color: var(--dash-text-muted);">Máte prehľad vo všetkom dôležitom.</p>
        </div>
    </div>
    <a href="/chat" class="btn btn-sm btn-light fw-bold" >
        Otvoriť chat
    </a>
</div>
<?php endif; ?>
<?php endif; ?>