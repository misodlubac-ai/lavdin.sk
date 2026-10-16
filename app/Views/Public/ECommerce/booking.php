<?php

/**
 * View: Public/ECommerce/booking
 * Public Multi-Step Booking Wizard
 *
 * Architectural Role:
 * Interactive client appointment booking wizard orchestrating service selection, staff assignment, date/time slot, and client details.
 *
 * Layout Mode:
 * Layout/master.php (with $is_booking_page = true).
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Public\BookingController::index() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 * - Sub-templates: app/Views/Public/ECommerce/booking/step_service.php
 * - Sub-templates: app/Views/Public/ECommerce/booking/step_employee.php
 * - Sub-templates: app/Views/Public/ECommerce/booking/step_datetime.php
 * - Sub-templates: app/Views/Public/ECommerce/booking/step_success.php
 * - Sub-templates: app/Views/Public/ECommerce/booking/sidebar.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var array          $company               Tenant salon/clinic details
 * @var array          $services              Available bookable services
 * @var array          $employees             Available qualified staff members
 * @var string         $current_csrf_token    CSRF protection token
 */
use App\Services\LoyaltyService;
use App\Models\Booking;
use App\Core\Classes\Database;

// Fetch user data if logged in

/**
 * @var bool $is_logged_in
 * @var int|null $preselected_company
 * @var string $role
 * @var string $app_api_base
 * @var bool $is_embedded
 * @var string $preselected_service
 * @var array|string $booking_mode
 */
$user_info = [
    'firstname' => '',
    'lastname' => '',
    'email' => '',
    'phone' => ''
];
$fast_rebook_data = null;

if ($is_logged_in && isset($_SESSION['user_id'])) {
    $user_id = (int) $_SESSION['user_id'];
    $row = Database::getInstance()->fetchRow(
        'SELECT firstname, lastname, email, phone FROM users WHERE id = ?',
        [$user_id]
    );
    if ($row) {
        $user_info = [
            'firstname' => $row['firstname'],
            'lastname' => $row['lastname'],
            'email' => $row['email'],
            'phone' => $row['phone']
        ];
    }

    $bookingModel = new Booking(db: Database::getInstance());
    $fast_rebook_data = $bookingModel->getFastRebookData(userId: $user_id, companyId: $preselected_company);

    $user_packages_data = [];
    if ($preselected_company) {
        $db = Database::getInstance();
        $ups = $db->fetchAll("
            SELECT up.id as user_package_id, up.package_id, cp.name
            FROM user_packages up
            JOIN company_packages cp ON cp.id = up.package_id
            WHERE up.user_id = ? AND up.company_id = ? AND up.status = 'active'
        ", [$user_id, $preselected_company]);

        foreach ($ups as $up) {
            $items = $db->fetchAll("SELECT service_id, quantity FROM company_package_services WHERE package_id = ?", [$up['package_id']]);
            foreach ($items as $item) {
                $used = $db->fetchValue("SELECT COUNT(id) FROM user_package_usages WHERE user_package_id = ? AND service_id = ?", [$up['user_package_id'], $item['service_id']]);
                if ($used < $item['quantity']) {
                    $user_packages_data[] = [
                        'user_package_id' => $up['user_package_id'],
                        'package_name' => $up['name'],
                        'service_id' => $item['service_id'],
                        'remaining' => $item['quantity'] - $used
                    ];
                }
            }
        }
    }

    $loyalty_data = null;
    if ($preselected_company) {
        $loyalty_settings = LoyaltyService::getSettings($preselected_company);
        if ($loyalty_settings && !empty($loyalty_settings['is_active'])) {
            $loyalty_balance = LoyaltyService::getBalance($user_id, $preselected_company);
            $loyalty_data = [
                'balance' => $loyalty_balance,
                'min_points' => (int)$loyalty_settings['min_points_to_redeem'],
                'discount_per_point' => (float)$loyalty_settings['discount_per_point']
            ];
        }
    }
}

$max_advance = 60;
if ($preselected_company) {
    $max_advance = (int) get_option("company_{$preselected_company}_max_advance", '60');
}
\JsLoader::addVar('userPackages', $user_packages_data ?? []);
\JsLoader::addVar('userInfo', $user_info);
?>
<div class="booking-wrapper container-fluid <?= $is_embedded ? 'py-3 mt-2' : 'py-5'; ?>" id="bWrapper"
    data-company="<?= htmlspecialchars($preselected_company ?? '') ?>"
    data-service="<?= htmlspecialchars($preselected_service ?? '') ?>"
    data-loyalty='<?= htmlspecialchars(json_encode($loyalty_data ?? null), ENT_QUOTES, 'UTF-8') ?>'
    data-date="<?= htmlspecialchars($preselected_date ?? '') ?>">

    <div id="bookingAlerts"></div>

    <?php if (!empty($has_no_employees)): ?>
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8 col-xl-6">
            <div class="card-modern p-4 p-md-5">
                <?php if (!empty($inquiry_success)): ?>
                <div class="alert alert-success text-center mb-0">
                    <h4><i class="fas fa-check-circle me-2"></i> Správa odoslaná</h4>
                    <p class="mb-0">Vaša správa bola úspešne odoslaná. Prevádzka vás bude čoskoro kontaktovať.</p>
                    <div class="mt-4">
                        <a href="/katalog" class="btn btn-outline-primary rounded-pill">Späť na katalóg</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center mb-4">
                    <h3 class="fw-bold"><i class="fas fa-paper-plane text-primary me-2"></i> Rezervačný formulár</h3>
                    <p class="text-muted">
                        <?php if ($booking_mode === 'inquiry'): ?>
                        Vyplňte prosím tento formulár s vašou požiadavkou a my sa vám čoskoro ozveme pre dohodnutie
                        presného termínu.
                        <?php else: ?>
                        Táto prevádzka momentálne nemá priradených zamestnancov k službám. Ak máte záujem o službu,
                        kontaktujte ich prosím cez formulár nižšie.
                        <?php endif; ?>
                    </p>
                    <?php if ($is_logged_in && in_array($role, ['company_admin', 'superadmin'])): ?>
                    <div
                        class="mt-3 p-3 bg-primary bg-opacity-10 rounded border border-primary border-opacity-25 text-start">
                        <h6 class="text-primary fw-bold mb-2"><i class="fas fa-info-circle me-1"></i> Tip pre
                            administrátora</h6>
                        <?php if ($booking_mode === 'inquiry'): ?>
                        <p class="small text-muted mb-2">Tento formulár sa zobrazuje, pretože máte v nastaveniach
                            zvolený režim rezervácií <strong>Dopytový formulár</strong>.</p>
                        <a href="/admin/settings?view=booking" class="btn btn-sm btn-primary">Zmeniť režim
                            rezervácií</a>
                        <?php else: ?>
                        <p class="small text-muted mb-2">Zákazníci nemôžu vykonať rezerváciu, pretože nemáte aktívnych
                            zamestnancov priradených k službám.</p>
                        <a href="/admin/settings?view=team" class="btn btn-sm btn-primary">Prejsť do nastavenia
                            zamestnancov</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($inquiry_error)): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($inquiry_error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token"
                        value="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
                    <input type="hidden" name="action" value="inquiry">

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Meno a priezvisko *</label>
                        <input type="text" name="name" class="form-control form-control-lg" required
                            value="<?= htmlspecialchars(trim(($user_info['firstname'] ?? '') . ' ' . ($user_info['lastname'] ?? ''))) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Email *</label>
                        <input type="email" name="email" class="form-control form-control-lg" required
                            value="<?= htmlspecialchars($user_info['email'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Telefón</label>
                        <input type="text" name="phone" class="form-control form-control-lg"
                            value="<?= htmlspecialchars($user_info['phone'] ?? '') ?>">
                    </div>

                    <?php $inquiry_services = Database::getInstance()->fetchAll(
                        sql: "SELECT id, name FROM services WHERE company_id = ? ORDER BY name ASC",
                        params: [$company_id ?? null]);
if (!empty($inquiry_services)): ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">O akú službu máte záujem?</label>
                        <select name="service_id" class="form-select form-select-lg">
                            <option value="">-- Vyberte službu (nepovinné) --</option>
                            <?php foreach ($inquiry_services as $srv): ?>
                            <option value="<?= $srv['id'] ?>">
                                <?= htmlspecialchars($srv['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <label class="form-label fw-bold small">Správa (Prípadne ďalšie požiadavky na termín)
                            *</label>
                        <textarea name="message" class="form-control form-control-lg" rows="4" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-pill">Odoslať
                        správu</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-4 g-lg-5">
        <div class="col-lg-8">
            <?php if ($is_logged_in && in_array($role, ['company_admin', 'superadmin', 'employee'])): ?>
            <div class="mb-4">
                <a href="/admin/reservations" class="btn btn-outline-primary  shadow-sm px-4 py-2 fw-semibold">
                    <i class="fas fa-arrow-left me-2"></i> Späť do rezervačného systému
                </a>
            </div>
            <?php endif; ?>
            <div class="card-modern p-3 p-md-5">
                <div class="booking-header">
                    <h1>Rezervácia Termínu</h1>
                    <p id="bCompanySub">
                        <?php if (!empty($preselected_company_name)): ?>
                        v prevádzke
                        <strong><?= htmlspecialchars($preselected_company_name) ?></strong>
                        <?php else: ?>
                        Vyberte si službu a termín
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Stepper (Matches old JS expectations while using new classes where possible) -->
                <div class="b-steps steps-header" id="bSteps" role="tablist">
                    <div class="b-step-progress progress-bar-fill" id="progressBar" role="progressbar" aria-valuenow="0"
                        aria-valuemin="0" aria-valuemax="100"></div>



                    <div class="b-step step-item <?= $role !== 'user' ? 'active' : '' ?>" id="tracker-step-2" role="tab"
                        aria-label="Krok 1: Služba" tabindex="-1">
                        <div class="b-step-icon step-circle fw-bold">1</div>
                        <div class="b-step-label step-label">Služba</div>
                    </div>

                    <div class="b-step step-item <?= $booking_mode === 'simple' ? 'd-none' : 'd-flex' ?>" id="tracker-step-3" role="tab" aria-label="Krok 2: Pracovník"
                        tabindex="-1">
                        <div class="b-step-icon step-circle fw-bold">2</div>
                        <div class="b-step-label step-label">Pracovník</div>
                    </div>

                    <div class="b-step step-item" id="tracker-step-4" role="tab"
                        aria-label="Krok <?= $booking_mode === 'simple' ? '2' : '3' ?>: Termín" tabindex="-1">
                        <div class="b-step-icon step-circle fw-bold">
                            <?= $booking_mode === 'simple' ? '2' : '3' ?>
                        </div>
                        <div class="b-step-label step-label">Termín a Údaje</div>
                    </div>
                </div>

                <div class="b-panel-container" id="wizard-body">



                    <!-- STEP 2: SERVICE & ADDONS -->
                    <div class="b-panel step-content" id="step2">
                        <div class="card-title text-center justify-content-center mb-5">
                            <i class="fas fa-magic text-accent"></i> Čo pre vás môžeme urobiť?
                        </div>

                        <?php if (!empty($fast_rebook_data)): ?>
                        <div class="alert alert-primary mb-4 border border-primary border-opacity-25 bg-primary bg-opacity-10 p-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0 rounded-circle icon-circle-40">
                                    <i class="fas fa-bolt fs-5 text-white"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="rebook-title">Rýchla
                                        rezervácia znova</div>
                                    <div class="rebook-desc">Naposledy ste si
                                        rezervovali
                                        <strong><?= htmlspecialchars($fast_rebook_data['service_name']) ?></strong>
                                        u
                                        <strong><?= htmlspecialchars(trim($fast_rebook_data['employee_firstname'] . ' ' . $fast_rebook_data['employee_lastname']) ?: 'Ktokoľvek') ?></strong>.
                                    </div>
                                </div>
                                <button type="button" id="btnFastRebook" class="btn btn-modern fw-bold px-4 shadow-sm"
                                    data-service-id="<?= (int) $fast_rebook_data['service_id'] ?>"
                                    data-employee-id="<?= (int) $fast_rebook_data['employee_id'] ?>">Zvoliť
                                    znovu</button>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div id="serviceInstructionAlert" class="alert alert-primary d-none mb-4 border border-primary border-opacity-25 bg-primary bg-opacity-10">
                            <strong class="text-primary-emphasis"><i class="fas fa-info-circle me-2"></i> Pokyny pre
                                zákazníka:</strong>
                            <div id="serviceInstructionText" class="mt-2 small"></div>
                        </div>

                        <div class="input-group mb-4 shadow-sm">
                            <span class="input-group-text  border-end-0 text-muted ps-4">
                                <i class="fas fa-search"></i>
                            </span>
                            <input type="text" id="serviceSearch" class="form-control border-start-0 ps-0 py-3 shadow-none"
                                placeholder="Hľadať službu podľa názvu...">
                        </div>

                        <div id="serviceGrid" role="radiogroup" aria-label="Služby" class="row g-4 mb-5"></div>

                        <div id="addonsContainer" class="d-none">
                            <div class="card-title mt-5">
                                <i class="fas fa-plus-circle text-accent"></i> Vylepšenia k službe (voliteľné)
                            </div>
                            <div id="addonsGrid" class="row g-3"></div>
                        </div>

                        <div class="b-actions justify-content-end">
                            <button type="button" class="b-btn b-btn-modern btn-modern" id="btnNext2"
                                disabled>Pokračovať <i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>

                    <!-- STEP 3: EMPLOYEE -->
                    <div class="b-panel step-content" id="step3">
                        <div class="card-title text-center justify-content-center mb-5">
                            <i class="fas fa-users text-accent"></i> Kto sa o vás postará?
                        </div>
                        <div id="employeeGrid" role="radiogroup" aria-label="Pracovníci"
                            class="row g-4 justify-content-center"></div>

                        <div class="b-actions mt-5">
                            <button type="button" class="b-btn b-btn-prev btn-modern-outline" data-target="2"><i
                                    class="fas fa-arrow-left"></i> Späť</button>
                            <button type="button" class="b-btn b-btn-modern btn-modern" id="btnNext3"
                                disabled>Pokračovať <i class="fas fa-arrow-right"></i></button>
                        </div>
                    </div>

                    <!-- STEP 4: TERMÍN & ÚDAJE -->
                    <div class="b-panel step-content" id="step4">
                        <div class="card-title text-center justify-content-center mb-5">
                            <i class="fas fa-clock text-accent"></i> Kedy vám to vyhovuje?
                        </div>

                        <div class="row g-4 mb-5">
                            <div class="col-12 col-lg-6">
                                <div class="b-calendar-section shadow-sm h-100" id="smartCalendar" aria-live="polite">
                                    <!-- Calendar injected via JS -->
                                </div>
                                <input type="hidden" id="dateSelect">
                            </div>

                            <div class="col-12 col-lg-6">
                                <div class="b-time-section p-4 shadow-sm h-100 border b-time-section-border">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <h5 class="fw-bold mb-0"><i class="far fa-clock text-primary me-2"></i>Dostupné
                                            kapacity</h5>
                                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                                            <input class="form-check-input bulk-toggle-input" type="checkbox" id="bulkBookingToggle">
                                            <label class="form-check-label small fw-bold cursor-pointer" for="bulkBookingToggle">Viacnásobná</label>
                                        </div>
                                    </div>
                                    <div id="slotsContainer" class="d-flex flex-wrap gap-2" aria-live="polite">
                                        <div class="text-center text-muted w-100 py-5">Vyberte si dátum v kalendári
                                        </div>
                                    </div>
                                    <input type="hidden" id="timeSelect">
                                </div>
                            </div>
                        </div>

                        <!-- User Details Form (Integrated into Step 4) -->
                        <div id="userDetailsForm" class="border-top pt-5 mb-4 mt-5">
                            <div class="card-title justify-content-center text-center">
                                <i class="fas fa-check-circle text-accent"></i> Vaše údaje
                            </div>

                            <?php if ($is_logged_in && !empty($user_info['email'])): ?>
                            <div class="alert alert-primary d-flex align-items-center gap-3 mb-4 border border-primary border-opacity-25 bg-primary bg-opacity-10 p-3">
                                <div class="bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0 rounded-circle icon-circle-36">
                                    <i class="fas fa-user-check fs-6 text-white"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-bold text-primary logged-in-text">Prihlásený ako
                                        <?= htmlspecialchars($user_info['firstname'] . ' ' . $user_info['lastname']); ?>
                                    </div>
                                    <div class="text-muted small">Kontaktné údaje sú vyplnené automaticky. Môžete ich upraviť.</div>
                                </div>
                                <!-- UPDATE 2 [ACC-002]: use the canonical customer profile route. -->
                                <a href="/profile" class="text-primary fw-bold text-decoration-none text-nowrap small">Upraviť profil →</a>
                            </div>
                            <?php endif; ?>

                            <div class="b-form-grid floating-form">
                                <div class="b-form-group field-wrapper">
                                    <label for="guestName">Meno <span class="text-danger">*</span></label>
                                    <input type="text" class="b-input-modern w-100 input-modern w-100" id="guestName"
                                        placeholder="Zadajte meno" required
                                        value="<?= htmlspecialchars($user_info['firstname'] ?? ''); ?>">
                                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                                    <div class="invalid-feedback">Prosím, zadajte svoje meno.</div>
                                </div>
                                <div class="b-form-group field-wrapper">
                                    <label for="guestSurname">Priezvisko <span class="text-danger">*</span></label>
                                    <input type="text" class="b-input-modern w-100 input-modern w-100" id="guestSurname"
                                        placeholder="Zadajte priezvisko" required
                                        value="<?= htmlspecialchars($user_info['lastname'] ?? ''); ?>">
                                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                                    <div class="invalid-feedback">Prosím, zadajte svoje priezvisko.</div>
                                </div>
                                <div class="b-form-group field-wrapper">
                                    <label for="guestEmail">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="b-input-modern w-100 input-modern w-100" id="guestEmail"
                                        placeholder="vas@email.com" required
                                        value="<?= htmlspecialchars($user_info['email'] ?? ''); ?>">
                                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                                    <div class="invalid-feedback">Prosím, zadajte platnú e-mailovú adresu.</div>
                                </div>
                                <div class="b-form-group field-wrapper">
                                    <label for="phoneInput">Telefón <span class="text-danger">*</span></label>
                                    <input type="tel" class="b-input-modern w-100 input-modern w-100" id="phoneInput"
                                        placeholder="napr. 0900123456" required pattern="^\+?[0-9\s]{9,15}$"
                                        title="Zadajte platné telefónne číslo (napr. 0900123456 alebo +421900123456)"
                                        value="<?= htmlspecialchars($user_info['phone'] ?? ''); ?>">
                                    <i class="fas fa-check-circle validation-icon valid" aria-hidden="true"></i>
                                    <i class="fas fa-exclamation-circle validation-icon invalid" aria-hidden="true"></i>
                                    <div class="invalid-feedback">Prosím, zadajte platné telefónne číslo (napr.
                                        0900123456).</div>
                                </div>
                                <div class="b-form-group full-width field-wrapper d-none" id="waitlistPreferenceField">
                                    <label for="waitlistPreference">Preferovaný čas (pre čakaciu listinu)</label>
                                    <input type="text" class="b-input-modern w-100 input-modern w-100"
                                        id="waitlistPreference" placeholder="Napr. poobede, doobeda, po 15:00...">
                                </div>
                                <div class="b-form-group full-width field-wrapper">
                                    <label for="guestNote">Poznámka pre prevádzku (voliteľné)</label>
                                    <textarea class="b-input-modern w-100 input-modern w-100" id="guestNote" rows="3"
                                        placeholder="Máte nejaké špeciálne požiadavky?"></textarea>
                                    <!-- UPDATE 1: v16 legal/privacy helper for free-text booking notes; no new field or DB change. -->
                                    <div class="form-text small text-muted mt-1">Nevkladajte sem údaje o zdraví ani iné
                                        citlivé osobné údaje. Ak ich prevádzka potrebuje na poskytnutie služby, poskytne
                                        vám samostatný vhodný spôsob.</div>
                                </div>

                                <!-- Coupon Code -->
                                <div class="b-form-group full-width mt-2">
                                    <div class="b-dashed-panel">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="fas fa-ticket-alt text-primary"></i>
                                            <span class="fw-bold small text-uppercase tracking-wide">Máte promo
                                                alebo zľavový
                                                kód?</span>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <input type="text" id="couponCode" class="input-modern w-100 text-uppercase max-w-250"
                                                placeholder="Zadajte kód (napr. LAVDIN10)">
                                            <button type="button" id="btnApplyCoupon"
                                                class="btn btn-modern fw-bold px-4">Uplatniť</button>
                                        </div>
                                        <div id="couponFeedback" class="small mt-2 d-none fw-bold"></div>
                                    </div>
                                </div>

                                <!-- Gift Card Code -->
                                <div class="b-form-group full-width mt-2">
                                    <div class="b-dashed-panel">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="fas fa-gift text-primary"></i>
                                            <span class="fw-bold small text-uppercase tracking-wide">Máte darčekovú
                                                poukážku?</span>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <input type="text" id="giftCardCode" class="input-modern w-100 text-uppercase max-w-250"
                                                placeholder="Zadajte kód poukážky">
                                            <button type="button" id="btnApplyGiftCard"
                                                class="btn btn-modern fw-bold px-4">Overiť</button>
                                        </div>
                                        <div id="giftCardFeedback" class="small mt-2 d-none fw-bold"></div>
                                    </div>
                                </div>

                                <?php if (isset($loyalty_data) && $loyalty_data['balance'] > 0): ?>
                                <!-- Loyalty Points -->
                                <div class="b-form-group full-width mt-2">
                                    <div class="b-dashed-panel b-dashed-panel-loyalty">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="fas fa-hand-holding-heart text-primary"></i>
                                            <span class="fw-bold small text-uppercase tracking-wide">Vernostné
                                                body</span>
                                        </div>
                                        <p class="small text-muted mb-2">Máte k dispozícii
                                            <strong><?= $loyalty_data['balance'] ?>
                                                bodov</strong>.
                                            <?php if ($loyalty_data['balance'] >= $loyalty_data['min_points']): ?>
                                            (Hodnota:
                                            <?= number_format($loyalty_data['balance'] * $loyalty_data['discount_per_point'], 2, ',', ' ') ?>
                                            €)
                                            <?php else: ?>
                                            (Na uplatnenie potrebujete aspoň
                                            <?= $loyalty_data['min_points'] ?>
                                            bodov)
                                            <?php endif; ?>
                                        </p>

                                        <?php if ($loyalty_data['balance'] >= $loyalty_data['min_points']): ?>
                                        <div class="d-flex gap-2">
                                            <input type="number" id="loyaltyPointsToUse" class="input-modern w-100 max-w-150"
                                                placeholder="Počet bodov" min="<?= $loyalty_data['min_points'] ?>"
                                                max="<?= $loyalty_data['balance'] ?>">
                                            <button type="button" id="btnApplyLoyalty"
                                                class="btn btn-modern fw-bold px-4">Použiť</button>
                                        </div>
                                        <div id="loyaltyFeedback" class="small mt-2 d-none fw-bold"></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- User Package Selection -->
                                <div class="b-form-group full-width mt-2 d-none" id="packageSelectionContainer">
                                    <div class="b-dashed-panel b-dashed-panel-package">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <i class="fas fa-box-open text-primary"></i>
                                            <span class="fw-bold small text-uppercase tracking-wide">Máte zakúpený
                                                balíček?</span>
                                        </div>
                                        <select id="userPackageSelect" class="form-select b-input-modern w-100">
                                            <option value="">-- Nepoužiť balíček --</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Anti-spam -->
                                <div class="hp-field d-none" aria-hidden="true">
                                    <label>Toto pole nechajte prázdne</label>
                                    <input type="text" id="hpWebsite" name="website" tabindex="-1" autocomplete="off">
                                </div>
                            </div>
                            <!-- UPDATE 1: v16 – Podmienky rezervácie are available before final CTA; no extra compulsory checkbox in stage 1. -->
                            <div class="tos-check mt-3">
                                <p class="mb-1 small">Dokončením rezervácie potvrdzujete, že ste mali možnosť oboznámiť
                                    sa s <a href="/legal/reservations" target="_blank">Podmienkami rezervácie</a>.</p>
                                <p class="mb-0 small text-muted">Informácie o spracúvaní osobných údajov nájdete v <a
                                        href="/privacy" target="_blank">Zásadách ochrany osobných údajov</a>.</p>

                            </div>
                        </div>

                        <div class="b-actions">
                            <button type="button" class="b-btn b-btn-prev btn-modern-outline" data-target="3"><i
                                    class="fas fa-arrow-left"></i> Späť</button>
                            <button type="button" class="b-btn b-btn-modern" id="btnSubmit" disabled>
                                Potvrdiť rezerváciu <i class="fas fa-check-circle"></i>
                            </button>
                        </div>
                    </div>

                    <!-- STEP SUCCESS -->
                    <div class="b-panel step-content" id="stepSuccess">
                        <div class="b-success-container">
                            <div class="b-success-icon">
                                <i class="fas fa-check"></i>
                            </div>
                            <h2>Rezervácia potvrdená! 🎉</h2>
                            <p>Potvrdenie sme zaslali na váš email. Tešíme sa na vás!</p>

                            <div class="booking-confirm-card shadow-sm mx-auto mt-4 mb-4 text-start max-w-480" id="successSummaryCard">
                                <div class="fw-bold text-uppercase text-muted mb-3 summary-title">
                                    Prehľad rezervácie</div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <div class="text-muted"><i class="fas fa-spa me-2"></i>Služba</div>
                                    <div class="fw-bold" id="sc-service">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <div class="text-muted"><i class="fas fa-store me-2"></i>Prevádzka</div>
                                    <div class="fw-bold" id="sc-company">—</div>
                                </div>
                                <?php if ($booking_mode !== 'simple'): ?>
                                <div class="booking-confirm-row d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <div class="text-muted"><i class="fas fa-user-tie me-2"></i>Pracovník</div>
                                    <div class="fw-bold" id="sc-employee">—</div>
                                </div>
                                <?php endif; ?>
                                <div class="booking-confirm-row d-flex justify-content-between mb-2 pb-2 border-bottom">
                                    <div class="text-muted"><i class="far fa-calendar-alt me-2"></i>Termín</div>
                                    <div class="fw-bold" id="sc-datetime">—</div>
                                </div>
                                <div class="booking-confirm-row d-flex justify-content-between mt-3">
                                    <div class="text-success fw-bold"><i class="fas fa-euro-sign me-2"></i>Celková suma
                                    </div>
                                    <div class="text-success fw-bold fs-5" id="sc-total">—</div>
                                </div>
                            </div>

                            <div class="d-flex flex-column flex-md-row justify-content-center gap-3 mt-4">
                                <a href="/booking" class="b-btn b-btn-modern text-decoration-none"><i
                                        class="fas fa-plus me-2"></i>Nová rezervácia</a>
                                <a href="/user/" class="b-btn b-btn-prev text-decoration-none"><i
                                        class="fas fa-calendar-alt me-2"></i>Moje termíny</a>
                                <a href="#" id="addToCalBtn" class="b-btn b-btn-prev text-decoration-none"><i
                                        class="far fa-calendar-plus me-2"></i>Do kalendára</a>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- DESKTOP SIDEBAR SUMMARY -->
        <div class="col-lg-4 d-none d-lg-block">
            <div class="booking-summary-sidebar sticky-top" style="top: 100px; z-index: 1020;">
                <div class="summary-card" aria-live="polite">
                    <h4 class="fw-bold mb-4 border-bottom pb-3"><i class="fas fa-receipt text-primary me-2"></i>Prehľad
                        rezervácie</h4>

                    <div class="summary-row">
                        <div class="summary-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="summary-info w-100">
                            <h6>Lokalita</h6>
                            <p id="sum-company" class="text-muted">Nevybrané</p>
                        </div>
                    </div>
                    <div class="summary-row">
                        <div class="summary-icon"><i class="fas fa-spa"></i></div>
                        <div class="summary-info w-100 text-end d-flex flex-column align-items-end">
                            <div class="d-flex w-100 justify-content-between text-start">
                                <h6>Služba</h6>
                            </div>
                            <p id="sum-service" class="w-100 text-start text-muted">Nevybrané</p>
                            <div id="sum-addons" class="small text-primary mt-1 d-none w-100 text-start"></div>
                        </div>
                    </div>
                    <?php if ($booking_mode !== 'simple'): ?>
                    <div class="summary-row">
                        <div class="summary-icon"><i class="fas fa-user-tie"></i></div>
                        <div class="summary-info w-100">
                            <h6>Pracovník</h6>
                            <p id="sum-employee" class="text-muted">Nevybrané</p>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="summary-row border-bottom-0 pb-0">
                        <div class="summary-icon"><i class="far fa-calendar-alt"></i></div>
                        <div class="summary-info w-100">
                            <h6>Termín</h6>
                            <p id="sum-datetime" class="text-muted">Nevybrané</p>
                        </div>
                    </div>

                    <div class="summary-row d-none summary-discount-row" id="sum-discount-row">
                        <div class="summary-icon text-success"><i class="fas fa-ticket-alt"></i></div>
                        <div class="summary-info w-100">
                            <h6 class="text-success">Zľava</h6>
                            <p id="sum-discount" class="text-success fw-bold">-0.00 €</p>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-top d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-uppercase summary-estimate">Odhad</span>
                        <span class="fs-3 fw-bolder text-primary" id="sum-total">--</span>
                    </div>
                </div>
            </div>
        </div>
        <!-- END DESKTOP SIDEBAR SUMMARY -->

    </div><!-- End row -->
    <?php endif; ?>

    <!-- Screen Reader Live Region -->
    <div id="srAnnounce" class="sr-only" aria-live="polite" aria-atomic="true"></div>

    <!-- Mobile Summary Drawer Data -->
    <div id="lavdinBookingData" class="d-none"
        data-company-id="<?= $preselected_company ? (int) $preselected_company : ''; ?>"
        data-company-name="<?= htmlspecialchars($preselected_company_name ?? '', ENT_QUOTES, 'UTF-8'); ?>"
        data-service-id="<?= $preselected_service ? (int) $preselected_service : ''; ?>"
        data-date="<?= htmlspecialchars($preselected_date ?? '', ENT_QUOTES, 'UTF-8'); ?>"
        data-api-base="<?= htmlspecialchars($app_api_base ?? '', ENT_QUOTES, 'UTF-8'); ?>"
        data-max-advance="<?= (int) $max_advance; ?>"
        data-csrf="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    </div>
    <!-- FLOATING SUMMARY WIDGET -->
</div>