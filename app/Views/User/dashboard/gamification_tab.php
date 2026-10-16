<?php


/**
 * View: User/dashboard/gamification_tab
 * User Dashboard Gamification & Badges Tab
 *
 * Architectural Role:
 * Client gamification status tab showcasing loyalty badges, booking streaks, and unlocked reward tiers.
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
 * @var array          $badges                Unlocked client achievements and badges
 * @var int            $points                Current loyalty reward points balance
 * @var array          $current_rank          Context variable
 * @var array          $next_rank             Context variable
 * @var array          $all_ranks             Context variable
 * @var int            $xp                    Context variable
 * @var int            $progress              Context variable
 */
?>

<div class="dash-card reveal-up mb-4">
    <div class="dash-card-header d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-1 fw-bold">Tvoja Cesta & Úspechy</h5>
            <p class="mb-0 text-muted small">Zbieraj skúsenosti (XP) za rezervácie a odomykaj nové výhody.</p>
        </div>
        <div class="text-end">
            <h3 class="mb-0 fw-bold text-primary"><?= number_format($xp) ?> XP</h3>
            <span class="small text-muted">Aktuálne skóre</span>
        </div>
    </div>
    
    <div class="dash-card-body p-4">
        <div class="gamification-path" style="position: relative; padding: 20px 0;">
            <!-- Connecting line -->
            <div style="position: absolute; top: 0; bottom: 0; left: 45px; width: 4px; background: var(--dash-border); z-index: 1; "></div>
            
            <?php
            $achieved_all = true;
foreach ($all_ranks as $index => $rank):
    $is_achieved = $xp >= $rank['min_xp'];
    $is_current = $current_rank['name'] === $rank['name'];

    if (!$is_achieved) {
        $achieved_all = false;
    }

    $node_bg = $is_achieved ? $rank['gradient'] : 'var(--dash-border)';
    $node_color = $is_achieved ? '#fff' : 'var(--dash-text-muted)';
    $box_shadow = $is_current ? '0 0 0 4px rgba(59, 130, 246, 0.2), 0 4px 15px rgba(0,0,0,0.1)' : '0 2px 8px rgba(0,0,0,0.05)';
    ?>
            <div class="d-flex align-items-center mb-4" style="position: relative; z-index: 2; opacity: <?= $is_achieved ? '1' : '0.6' ?>;">
                <!-- Rank Node -->
                <div class="d-flex justify-content-center align-items-center flex-shrink-0" 
                     style="width: 50px; height: 50px; border-radius: 50%; background: <?= $node_bg ?>; color: <?= $node_color ?>; box-shadow: <?= $box_shadow ?>; margin-left: 20px;">
                    <i class="<?= htmlspecialchars($rank['icon']) ?> fs-5"></i>
                </div>
                
                <!-- Content Box -->
                <div class="ms-4 p-3 flex-grow-1" style="background: <?= $is_current ? 'rgba(59, 130, 246, 0.03)' : 'var(--dash-card-bg)' ?>; border: 1px solid <?= $is_current ? 'rgba(59, 130, 246, 0.2)' : 'var(--dash-border)' ?>; ">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="mb-0 fw-bold" style="color: <?= $is_achieved ? $rank['color'] : 'var(--dash-text-muted)' ?>">
                            <?= htmlspecialchars($rank['name']) ?>
                        </h6>
                        <span class="badge border" style="background: var(--dash-bg); color: var(--dash-text);"><?= number_format($rank['min_xp']) ?> XP</span>
                    </div>
                    
                    <?php if ($is_current): ?>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small fw-semibold text-muted">Postup na ďalšiu úroveň</span>
                                <span class="small fw-bold text-primary"><?= $progress ?>%</span>
                            </div>
                            <div class="progress" style="height: 8px;  background: var(--dash-border);">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" 
                                     style="width: <?= $progress ?>%; background: <?= $rank['gradient'] ?>; "></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="mt-2 text-muted small">
                        <?php if ($index === 0): ?>
                            Základná úroveň, získavaš prístup k rezerváciám a hodnoteniam.
                        <?php elseif ($index === 1): ?>
                            Odomknutý prednostný prístup k vybraným službám a exkluzívne zľavy.
                        <?php elseif ($index === 2): ?>
                            Získavaš VIP podporu a možnosť rezervovať termíny mimo bežných otváracích hodín u partnerov.
                        <?php else: ?>
                            Maximálne výhody! Získavaš pozvánky na špeciálne eventy a osobné darčeky.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

