<?php



/**
 * View: Admin/settings
 * Salon Administration Settings Hub
 *
 * Architectural Role:
 * Central administration settings hub organizing general salon info, opening hours, booking policies, and domain configuration.
 *
 * Layout Mode:
 * Layout/master.php (with $is_admin_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Admin\AdminSettingsController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sidebar: app/Views/Layout/sidebars/settings.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string         $active_view           Active settings module identifier
 * @var string         $active_group          Active settings navigation group
 * @var bool           $is_unimpersonated_superadmin Superadmin session flag
 * @var string         $current_csrf_token    CSRF protection token
 * @var string|null    $success_msg           Context variable
 * @var string|null    $error_msg             Context variable
 * @var bool           $has_custom_branding   Context variable
 * @var string         $subscription_status   Context variable
 * @var array          $trial_info            Context variable
 */
?>

<div class="container-fluid page-container-standard dash-fade-in settings-main-container">
    <form id="mainSettingsForm"
        action="/admin/settings?view=<?= htmlspecialchars($active_view); ?>&group=<?= htmlspecialchars($active_group); ?>"
        method="POST" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token(); ?>">
        <input type="hidden" name="update_settings" value="1">

        <!-- MOBILE FIXED SETTINGS STRIP -->
        <?php if (!$is_unimpersonated_superadmin):  ?>

        <div class="settings-tab-strip d-lg-none" id="settingsTabStrip">
            <div class="strip-divider"></div>

            <?php if ($active_group === 'system'): ?>
            <button type="button" class="strip-btn <?= ($active_view === 'general') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-general"><i class="fas fa-sliders-h"></i> Všeobecné</button>

            <button type="button" class="strip-btn <?= ($active_view === 'booking') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-booking"><i class="far fa-calendar-check"></i> Rezervácie</button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'notif') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-notif"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'far fa-bell' ?>"></i>
                E-maily </button>

            <button type="button" class="strip-btn <?= ($active_view === 'subscription') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-subscription"><i class="fas fa-crown"></i> Predplatné</button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'billing') ? 'active' : ''; ?> <?= !isset($has_manage_billing) || !$has_manage_billing ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-billing"
                <?= !isset($has_manage_billing) || !$has_manage_billing ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_billing) || !$has_manage_billing ? 'fas fa-lock text-muted' : 'fas fa-credit-card' ?>"></i>
                Platby </button>

            <button type="button" class="strip-btn <?= ($active_view === 'loyalty') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-loyalty"><i class="fas fa-hand-holding-heart"></i> Vernosť</button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'sms') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-sms"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-comment-dots' ?>"></i>
                SMS </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'embed') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-embed"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-code' ?>"></i>
                Widget </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'modules') ? 'active' : ''; ?> <?= !has_permission((int)$user_id, 'module_toggling') ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-modules"
                <?= !has_permission((int)$user_id, 'module_toggling') ? 'data-locked="1"' : '' ?>><i
                    class="fas fa-toggle-on"></i> Moduly </button>
            <button type="button" class="strip-btn <?= ($active_view === 'personal') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-personal"><i class="fas fa-user-shield"></i> Profil</button>

            <?php elseif ($active_group === 'operation' || $active_group === 'prevadzka'): ?>
            <button type="button" class="strip-btn <?= ($active_view === 'prevadzka') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-prevadzka"><i class="fas fa-th-large"></i> Prehľad</button>

            <button type="button" class="strip-btn <?= ($active_view === 'locations') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-locations"><i class="fas fa-map-marker-alt"></i> Pobočky</button>

            <button type="button" class="strip-btn <?= ($active_view === 'services') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-services"><i class="fas fa-concierge-bell"></i> Služby</button>

            <button type="button" class="strip-btn <?= ($active_view === 'hours') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-hours"><i class="fas fa-clock"></i> Hodiny</button>

            <button type="button" class="strip-btn <?= ($active_view === 'categories') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-categories"><i class="fas fa-tags"></i> Kategórie</button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'holidays') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-holidays"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-plane-departure' ?>"></i>
                Voľno </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'events') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-events"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-calendar-alt' ?>"></i>
                Udalosti </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'authenticity') ? 'active' : ''; ?> <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-authenticity"
                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-shield-check' ?>"></i>
                Autenticita </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'showcase') ? 'active' : ''; ?> <?= !isset($has_custom_branding) || !$has_custom_branding ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-showcase"
                <?= !isset($has_custom_branding) || !$has_custom_branding ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_custom_branding) || !$has_custom_branding ? 'fas fa-lock text-muted' : 'fas fa-images' ?>"></i>
                Showcase </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'team') ? 'active' : ''; ?> <?= !isset($has_manage_employees) || !$has_manage_employees ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-team"
                <?= !isset($has_manage_employees) || !$has_manage_employees ? 'data-locked="1"' : '' ?>><i
                    class="<?= !isset($has_manage_employees) || !$has_manage_employees ? 'fas fa-lock text-muted' : 'fas fa-users' ?>"></i>
                Tím </button>
        </div>

        <div class="settings-mobile-group-container" style="<?= $active_group === 'web' ? '' : 'display:none;' ?>">
            <button type="button" class="strip-btn <?= ($active_view === 'page-hero') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-page-hero"><i class="fas fa-desktop"></i> Hero</button>

            <button type="button" class="strip-btn <?= ($active_view === 'page-about') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-page-about"><i class="fas fa-align-left"></i> O Nás</button>

            <button type="button" class="strip-btn <?= ($active_view === 'page-services') ? 'active' : ''; ?>"
                data-target-pill="#v-pills-page-services"><i class="fas fa-list-ul"></i> Služby</button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'page-media') ? 'active' : ''; ?> <?= in_array('page-media', $locked_views ?? []) ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-page-media"
                <?= in_array('page-media', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                <i class="fas fa-palette"></i> Dizajn
            </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'page-gallery') ? 'active' : ''; ?> <?= in_array('page-gallery', $locked_views ?? []) ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-page-gallery"
                <?= in_array('page-gallery', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                <i class="fas fa-photo-video"></i> Galéria
            </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'page-servicedetail') ? 'active' : ''; ?> <?= in_array('page-servicedetail', $locked_views ?? []) ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-page-servicedetail"
                <?= in_array('page-servicedetail', $locked_views ?? []) ? 'data-locked="1"' : '' ?>><i
                    class="<?= in_array('page-servicedetail', $locked_views ?? []) ? 'fas fa-lock text-muted' : 'fas fa-magic' ?>"></i>
                Detail </button>

            <button type="button"
                class="strip-btn <?= ($active_view === 'page-custom-sections') ? 'active' : ''; ?> <?= in_array('page-custom-sections', $locked_views ?? []) ? 'text-muted' : '' ?>"
                data-target-pill="#v-pills-page-custom-sections"
                <?= in_array('page-custom-sections', $locked_views ?? []) ? 'data-locked="1"' : '' ?>><i
                    class="<?= in_array('page-custom-sections', $locked_views ?? []) ? 'fas fa-lock text-muted' : 'fas fa-layer-group' ?>"></i>
                Vlastné </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="px-3 p-lg-4">
            <div class="row g-3 g-lg-4">
                <?php if (!$is_unimpersonated_superadmin): ?>
                <div class="col-lg-3 d-none d-lg-block">
                    <div class="settings-nav shadow-sm animate__animated animate__fadeInLeft">
                        <div class="settings-group-container"
                            style="<?= $active_group === 'system' ? '' : 'display:none;' ?>">
                            <div class="settings-nav-group-label">Správa Systému</div>
                            <a class="nav-link <?= $active_view === 'general' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-general">
                                <div class="sn-icon"><i class="fas fa-sliders-h"></i></div>
                                <span>Všeobecné nastavenia</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'booking' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-booking">
                                <div class="sn-icon"><i class="far fa-calendar-check"></i></div>
                                <span>Pravidlá rezervácií</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'notif' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-notif"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'far fa-bell' ?>"></i>
                                </div>
                                <span>E-maily & Upozornenia</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'subscription' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-subscription">
                                <div class="sn-icon"><i class="fas fa-crown"></i></div>
                                <span>Predplatné Lavdin</span>
                            </a>

                            <div class="settings-nav-group-label mt-3">Moduly & Platby</div>
                            <a class="nav-link <?= $active_view === 'billing' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-billing"
                                <?= !isset($has_manage_billing) || !$has_manage_billing ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_billing) || !$has_manage_billing ? 'fas fa-lock text-muted' : 'fas fa-credit-card' ?>"></i>
                                </div>
                                <span>Platby & Fakturácia</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'loyalty' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-loyalty">
                                <div class="sn-icon"><i class="fas fa-hand-holding-heart"></i></div>
                                <span>Vernostný program</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'sms' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-sms"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-comment-dots' ?>"></i>
                                </div>
                                <span>SMS Notifikácie</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'embed' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-embed"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-code' ?>"></i>
                                </div>
                                <span>Rezervačný widget</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'modules' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-modules"
                                <?= !has_permission((int)$user_id, 'module_toggling') ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !has_permission((int)$user_id, 'module_toggling') ? 'fas fa-lock text-muted' : 'fas fa-toggle-on' ?>"></i>
                                </div>
                                <span>Moduly \(Ultimate\)</span>
                            </a>

                            <div class="settings-nav-group-label mt-3">Osobné</div>
                            <a class="nav-link <?= $active_view === 'personal' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-personal">
                                <div class="sn-icon"><i class="fas fa-user-shield"></i></div>
                                <span>Môj profil</span>
                            </a>
                        </div>

                        <div class="settings-group-container"
                            style="<?= $active_group === 'web' ? '' : 'display:none;' ?>">
                            <div class="settings-nav-group-label">Vaša Stránka</div>
                            <a class="nav-link <?= $active_view === 'page-media' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-media"
                                <?= in_array('page-media', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="fas fa-palette <?= in_array('page-media', $locked_views ?? []) ? 'text-muted' : '' ?>"></i>
                                </div>
                                <span class="w-100 d-flex justify-content-between align-items-center">Dizajn & Farby
                                </span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-hero' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-hero">
                                <div class="sn-icon"><i class="fas fa-desktop"></i></div>
                                <span>Úvodná sekcia (Hero)</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-about' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-about">
                                <div class="sn-icon"><i class="fas fa-align-left"></i></div>
                                <span>Sekcia O nás</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-services' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-services">
                                <div class="sn-icon"><i class="fas fa-list-ul"></i></div>
                                <span>Služby & Kontakt</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-gallery' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-gallery"
                                <?= in_array('page-gallery', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="fas fa-photo-video <?= in_array('page-gallery', $locked_views ?? []) ? 'text-muted' : '' ?>"></i>
                                </div>
                                <span class="w-100 d-flex justify-content-between align-items-center">Galéria prác
                                </span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-servicedetail' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-servicedetail"
                                <?= in_array('page-servicedetail', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="fas fa-magic <?= in_array('page-servicedetail', $locked_views ?? []) ? 'text-muted' : '' ?>"></i>
                                </div>
                                <span class="w-100 d-flex justify-content-between align-items-center">Téma Detailu
                                </span>
                            </a>
                            <a class="nav-link <?= $active_view === 'page-custom-sections' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-page-custom-sections"
                                <?= in_array('page-custom-sections', $locked_views ?? []) ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="fas fa-layer-group <?= in_array('page-custom-sections', $locked_views ?? []) ? 'text-muted' : '' ?>"></i>
                                </div>
                                <span class="w-100 d-flex justify-content-between align-items-center">Vlastné sekcie
                                </span>
                            </a>
                        </div>

                        <div class="settings-group-container"
                            style="<?= $active_group === 'operation' ? '' : 'display:none;' ?>">
                            <div class="settings-nav-group-label">Centrála Prevádzky</div>
                            <a class="nav-link <?= $active_view === 'prevadzka' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-prevadzka">
                                <div class="sn-icon"><i class="fas fa-th-large"></i></div>
                                <span>Prehľad</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'locations' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-locations">
                                <div class="sn-icon"><i class="fas fa-map-marker-alt"></i></div>
                                <span>Pobočky (Locations)</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'hours' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-hours">
                                <div class="sn-icon"><i class="fas fa-clock"></i></div>
                                <span>Otváracie hodiny</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'services' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-services">
                                <div class="sn-icon"><i class="fas fa-concierge-bell"></i></div>
                                <span>Služby</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'categories' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-categories">
                                <div class="sn-icon"><i class="fas fa-tags"></i></div>
                                <span>Kategórie služieb</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'holidays' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-holidays"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-plane-departure' ?>"></i>
                                </div>
                                <span>Dovolenky a voľno</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'events' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-events"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-calendar' ?>"></i>
                                </div>
                                <span>Eventy</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'authenticity' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-authenticity"
                                <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-shield-check' ?>"></i>
                                </div>
                                <span>Autenticita & Q&A</span>
                            </a>

                            <div class="settings-nav-group-label mt-3">Služby & Tím</div>
                            <a class="nav-link <?= $active_view === 'team' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-team"
                                <?= !isset($has_manage_employees) || !$has_manage_employees ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_manage_employees) || !$has_manage_employees ? 'fas fa-lock text-muted' : 'fas fa-users' ?>"></i>
                                </div>
                                <span>Zamestnanci</span>
                            </a>
                            <a class="nav-link <?= $active_view === 'showcase' ? 'active' : ''; ?>"
                                data-bs-target="#v-pills-showcase"
                                <?= !isset($has_custom_branding) || !$has_custom_branding ? 'data-locked="1"' : '' ?>>
                                <div class="sn-icon"><i
                                        class="<?= !isset($has_custom_branding) || !$has_custom_branding ? 'fas fa-lock text-muted' : 'fas fa-images' ?>"></i>
                                </div>
                                <span>Showcase služieb</span>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Main Content Area -->
                <div class="<?= $is_unimpersonated_superadmin ? 'col-lg-12' : 'col-lg-9' ?> settings-content-area">
                    <?= \App\Controllers\Admin\render_dash_alert($success_msg ? 'success:' . $success_msg : ($error_msg ? 'danger:' . $error_msg : null)); ?>
                    <div class="tab-content animate__animated animate__fadeIn" id="v-pills-tabContent">

                        <?php if (!$is_unimpersonated_superadmin) {

                            if ($subscription_status === 'suspended'): ?>
                        <div
                            class="alert alert-danger shadow-sm mb-4 d-flex align-items-center gap-3 p-4 settings-alert-suspended">
                            <div class="bg-danger bg-opacity-10 p-3 text-danger settings-alert-icon">
                                <i class="fas fa-user-lock fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1 text-danger">Váš účet bol pozastavený administrátorom</h6>
                                <p class="small mb-0 opacity-75">Prístup k vášmu účtu a verejnej stránke bol obmedzený z
                                    dôvodu porušenia pravidiel používania platformy alebo iných administratívnych
                                    dôvodov. Pre viac informácií nás prosím kontaktujte.</p>
                            </div>
                        </div>

                        <?php elseif ($trial_info['is_trial'] || $trial_info['trial_expired'] || !$trial_info['is_active']): ?>
                        <div
                            class="alert shadow-sm mb-4 d-flex align-items-center gap-3 p-4 settings-trial-alert <?= ($trial_info['is_trial'] && !$trial_info['trial_expired']) ? 'settings-trial-alert-info' : 'settings-trial-alert-warning'; ?>">
                            <div
                                class="bg-<?= ($trial_info['is_trial'] && !$trial_info['trial_expired']) ? 'info' : 'warning'; ?> bg-opacity-10 p-3 text-<?= ($trial_info['is_trial'] && !$trial_info['trial_expired']) ? 'info' : 'warning'; ?> settings-alert-icon">
                                <i
                                    class="fas <?= ($trial_info['is_trial'] && !$trial_info['trial_expired']) ? 'fa-info-circle' : 'fa-exclamation-triangle'; ?> fs-4"></i>
                            </div>
                            <div>
                                <?= match (true) {
                                    (bool) $trial_info['trial_expired'] =>
                                    '<h6 class="fw-bold mb-1">Skúšobná verzia vypršala</h6>
                                                <p class="small mb-0 opacity-75">Vaša skúšobná verzia skončila. Váš prístup k funkciám dashboardu je momentálne obmedzený. Aktivujte si predplatné Lavdin pre plný prístup.</p>',
                                    (bool) $trial_info['is_trial'] =>
                                    '<h6 class="fw-bold mb-1">Máte aktívnu skúšobnú verziu</h6>
                                                <p class="small mb-0 opacity-75">Váš účet je v režime skúšobnej verzie. Zostáva <strong>' . htmlspecialchars((string) $trial_info['days_left']) . ' dní</strong>. Ak chcete predísť obmedzeniu prístupu, prejdite na sekciu Predplatné.</p>',
                                    default =>
                                    '<h6 class="fw-bold mb-1">Vyžaduje sa aktívne predplatné</h6>
                                                <p class="small mb-0 opacity-75">Váš prístup k funkciám dashboardu je momentálne obmedzený. Aktivujte si predplatné Lavdin pre plný prístup.</p>'
                                }; ?>
                            </div>
                        </div>
                        <?php endif;
                        }
const SETTINGS_MODULE_LOADED = true;
$modules = $settings_modules ?? $modules ?? [];
foreach ($modules as $mod) {
    $mod_path = __DIR__ . "/settings_modules/{$mod}.php";
    if (file_exists($mod_path)) {
        $is_locked_module = isset($module_to_view_map[$mod]) && in_array($module_to_view_map[$mod], $locked_views ?? []);

        if ($is_locked_module) {
            ob_start();
        }

        include $mod_path;

        if ($is_locked_module) {
            $module_html = ob_get_clean();

            // Make the tab-pane relative and hidden overflow
            $module_html = preg_replace('/<div\s+class="tab-pane/i', '<div style="min-height: 400px;" class="tab-pane position-relative overflow-hidden', $module_html, 1);

            $view_name = $module_to_view_map[$mod] ?? '';
            $names = ['notif' => 'Automatické E-maily', 'billing' => 'Fakturácia a Platby', 'sms' => 'SMS Upozornenia', 'embed' => 'Integrácie a Widgety', 'modules' => 'Prémiové Moduly', 'roles' => 'Pokročilé Role'];
            $nice_name = $names[$view_name] ?? 'Tento modul';
            $required_tier = in_array($view_name, ['billing', 'modules']) ? 'ULTIMATE' : 'STARTER';

            $overlay_html = "\n                                    <div class=\"locked-module-overlay\">\n                                        <div class=\"locked-module-banner text-center p-5 rounded animate__animated animate__zoomIn shadow-lg\">\n                                            <div class=\"rounded-circle d-inline-flex justify-content-center align-items-center mb-4 premium-icon-wrapper\">\n                                                <i class=\"fas fa-lock text-muted fs-1 animate__animated animate__pulse animate__infinite\"></i>\n                                            </div>\n                                            <h4 class=\"fw-bold mb-3\">Uzamknutá funkcia</h4>\n                                            <p class=\"mb-4 small text-muted\">\n                                                Funkcia <strong>$nice_name</strong> je uzamknutá a vyžaduje predplatné <strong>$required_tier</strong>.\n                                            </p>\n                                            <a href=\"" . PANEL_URL . '/admin/settings?view=subscription" class="btn btn-primary px-4 py-2 fw-bold">
                                                <i class="fas fa-rocket me-2"></i> Prejsť na ' . $required_tier . '
                                            </a>
                                        </div>
                                    </div>';

            // 1. Add position-relative overflow-hidden to the .tab-pane container
            $module_html = preg_replace(
                '/(<div\s+class="tab-pane)/i',
                '<div style="min-height: 400px;" class="position-relative overflow-hidden tab-pane',
                $module_html,
                1
            );

            // 2. Inject the overlay right AFTER the opening <div class="...tab-pane..."> tag
            $module_html = preg_replace(
                '/(<div[^>]*class="[^"]*tab-pane[^"]*"[^>]*>)/i',
                "\$1\n$overlay_html",
                $module_html,
                1
            );
            echo $module_html;
        }
    }
} ?>
                    </div>
                    <?php if (!$is_unimpersonated_superadmin && !in_array($active_view, $locked_views ?? [])): ?>
                    <!-- STICKY BOTTOM SAVE BAR -->
                    <div class="floating-save-bar d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-3"
                        id="mainSaveBar">
                        <div class="fw-bold d-flex flex-column save-bar-text">
                            <span class="save-bar-title">Aplikácia zmien</span>
                            <span class="save-bar-subtitle">Zmeny sa prejavia okamžite po uložení.</span>
                        </div>
                        <button type="submit" class="btn btn-modern px-4 fw-bold save-bar-btn">
                            <i class="fas fa-save me-2"></i> Uložiť všetky nastavenia
                        </button>
                    </div>
                    <?php endif; ?>


                </div>
            </div>
        </div>
    </form>
</div>

<!-- MOBILE OFFCANVAS -->
<div class="offcanvas offcanvas-start settings-offcanvas" tabindex="-1" id="mobileSettingsNav"
    aria-labelledby="mobileSettingsNavLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold" id="mobileSettingsNavLabel"><i class="fas fa-cogs text-primary me-2"></i>
            Nastavenia</h5>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body p-0 settings-mobile-body">
        <div class="nav flex-column nav-pills mobile-settings-nav settings-mobile-nav w-100 p-3" id="v-pills-mobile-tab"
            role="tablist">
            <div class="settings-mobile-group-container"
                style="<?= $active_group === 'system' ? '' : 'display:none;' ?>">
                <div class="text-muted small fw-bold px-3 mb-2 mt-1 text-uppercase settings-section-label">Systém &
                    Pravidlá</div>
                <button type="button" class="nav-link <?= $active_view === 'general' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-general"><i class="fas fa-sliders-h me-2"></i> Všeobecné</button>
                <button type="button" class="nav-link <?= $active_view === 'booking' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-booking"><i class="far fa-calendar-check me-2"></i> Pravidlá
                    rezervácií</button>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'notif' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-notif"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'far fa-bell' ?>"></i>
                    E-maily & Upozornenia </button>
                <button type="button" class="nav-link <?= $active_view === 'subscription' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-subscription"><i class="fas fa-crown me-2"></i> Predplatné
                    Lavdin</button>

                <div class="text-muted small fw-bold px-3 mb-2 mt-4 text-uppercase settings-section-label">Moduly a
                    Integrácie</div>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_billing) || !$has_manage_billing ? 'text-muted' : '' ?> <?= $active_view === 'billing' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-billing"
                    <?= !isset($has_manage_billing) || !$has_manage_billing ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-credit-card me-2"></i> Platby a Fakturácia </button>

                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'sms' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-sms"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-comment-dots me-2"></i> SMS Notifikácie </button>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'embed' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-embed"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="<?= !isset($has_manage_settings) || !$has_manage_settings ? 'fas fa-lock text-muted' : 'fas fa-code' ?>"></i>
                    Rezervačný widget </button>

                <button type="button"
                    class="nav-link <?= !has_permission((int)$user_id, 'module_toggling') ? 'text-muted' : '' ?> <?= $active_view === 'modules' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-modules"
                    <?= !has_permission((int)$user_id, 'module_toggling') ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-toggle-on me-2"></i>
                    Moduly (Ultimate) </button>

                <div class="text-muted small fw-bold px-3 mb-2 mt-4 text-uppercase settings-section-label">Ostatné</div>
                <button type="button" class="nav-link <?= $active_view === 'personal' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-personal"><i class="fas fa-user-shield me-2"></i> Môj profil</button>
            </div>

            <div class="settings-mobile-group-container"
                style="<?= $active_group === 'operation' ? '' : 'display:none;' ?>">
                <div class="text-muted small fw-bold px-3 mb-2 mt-1 text-uppercase settings-section-label">Prevádzka
                </div>
                <button type="button" class="nav-link <?= $active_view === 'prevadzka' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-prevadzka"><i class="fas fa-th-large me-2"></i> Prehľad</button>
                <button type="button" class="nav-link <?= $active_view === 'locations' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-locations"><i class="fas fa-map-marker-alt me-2"></i> Pobočky</button>
                <button type="button" class="nav-link <?= $active_view === 'services' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-services"><i class="fas fa-concierge-bell me-2"></i> Služby</button>
                <button type="button" class="nav-link <?= $active_view === 'hours' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-hours"><i class="fas fa-clock me-2"></i>
                    Hodiny</button>
                <button type="button" class="nav-link <?= $active_view === 'categories' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-categories"><i class="fas fa-tags me-2"></i>
                    Kategórie</button>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'holidays' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-holidays"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-plane-departure me-2"></i> Voľno </button>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'events' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-events"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-calendar-alt me-2"></i>
                    Udalosti & Popup </button>
                <button type="button"
                    class="nav-link <?= !isset($has_manage_settings) || !$has_manage_settings ? 'text-muted' : '' ?> <?= $active_view === 'authenticity' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-authenticity"
                    <?= !isset($has_manage_settings) || !$has_manage_settings ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-shield-check me-2"></i>
                    Autenticita & Q&A </button>

                <button type="button"
                    class="nav-link <?= !isset($has_custom_branding) || !$has_custom_branding ? 'text-muted' : '' ?> <?= $active_view === 'showcase' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-showcase"
                    <?= !isset($has_custom_branding) || !$has_custom_branding ? 'data-locked="1"' : '' ?>><i
                        class="<?= !isset($has_custom_branding) || !$has_custom_branding ? 'fas fa-lock text-muted' : 'fas fa-images' ?>"></i>
                    Showcase </button>

                <button type="button"
                    class="nav-link <?= !isset($has_manage_employees) || !$has_manage_employees ? 'text-muted' : '' ?> <?= $active_view === 'team' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-team"
                    <?= !isset($has_manage_employees) || !$has_manage_employees ? 'data-locked="1"' : '' ?>><i
                        class="<?= !isset($has_manage_employees) || !$has_manage_employees ? 'fas fa-lock text-muted' : 'fas fa-users' ?>"></i>
                    Tím </button>
            </div>

            <div class="settings-mobile-group-container" style="<?= $active_group === 'web' ? '' : 'display:none;' ?>">
                <div class="text-muted small fw-bold px-3 mb-2 mt-1 text-uppercase settings-section-label">Obsah Stránky
                </div>
                <button type="button" class="nav-link <?= $active_view === 'page-hero' ? 'active' : ''; ?>"
                    data-target-pill="#v-pills-page-hero"><i class="fas fa-desktop me-2"></i> Úvod (Hero)</button>
                <button type="button" class="nav-link" data-target-pill="#v-pills-page-about"><i
                        class="fas fa-align-left me-2"></i> Sekcia O nás</button>
                <button type="button" class="nav-link" data-target-pill="#v-pills-page-services"><i
                        class="fas fa-list-ul me-2"></i> Služby & Kontakt</button>
                <button type="button" class="nav-link <?= empty($has_custom_branding) ? 'text-muted' : '' ?>"
                    data-target-pill="#v-pills-page-media" <?= empty($has_custom_branding) ? 'data-locked="1"' : '' ?>><i
                        class="<?= empty($has_custom_branding) ? 'fas fa-lock text-muted' : 'fas fa-palette' ?>"></i>
                    Dizajn & Farby </button>
                <button type="button" class="nav-link <?= empty($has_custom_branding) ? 'text-muted' : '' ?>"
                    data-target-pill="#v-pills-page-gallery" <?= empty($has_custom_branding) ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-photo-video me-2"></i> Galéria prác </button>
                <button type="button"
                    class="nav-link <?= in_array('page-servicedetail', $locked_views ?? []) ? 'text-muted' : '' ?>"
                    data-target-pill="#v-pills-page-servicedetail"
                    <?= in_array('page-servicedetail', $locked_views ?? []) ? 'data-locked="1"' : '' ?>><i
                        class="fas fa-magic me-2"></i> Téma Detailu </button>
                <button type="button" class="nav-link <?= empty($has_custom_branding) ? 'text-muted' : '' ?>"
                    data-target-pill="#v-pills-page-custom-sections"
                    <?= empty($has_custom_branding) ? 'data-locked="1"' : '' ?>><i class="fas fa-layer-group me-2"></i>
                    Vlastné sekcie </button>
            </div>
        </div>
    </div>

    <style <?= $armor ?? null; ?>>
    .locked-module-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 50;
    }

    html[data-theme="dark"] .locked-module-overlay {
        background: rgba(15, 23, 42, 0.85);
    }

    .locked-module-banner {
        background: #ffffff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        max-width: 420px;
        position: relative;
        z-index: 51;
    }

    html[data-theme="dark"] .locked-module-banner {
        background: #1e293b;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .premium-icon-wrapper {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, rgba(255, 193, 7, 0.2), rgba(253, 126, 20, 0.2));
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    </style>
</div>

<?php \JsLoader::addVar('lockedViews', $locked_views ?? []); ?>
