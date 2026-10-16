<?php

declare(strict_types=1);

/**
 * Lavdin Platform - SuperAdmin Tenant Company Service
 *
 * @package   App\Services\SuperAdmin
 * @author    Lavdin Development Team
 * @copyright 2026 Lavdin.sk
 * @license   Proprietary
 *
 * Subsystem Architecture:
 * - Upstream Callers:
 *   - App\Controllers\SuperAdmin\CompaniesController (tenant listing, activation, deletion, profile editing)
 *   - App\Controllers\SuperAdmin\DashboardController (platform-wide company metric counters)
 * - Downstream Dependencies:
 *   - App\Core\Classes\Database: DB singleton for extensive multi-table transactions
 *   - App\Core\Auth: Dispatches welcome/activation emails to company owners
 *   - App\Services\SearchIndexService: Updates search indices following tenant lifecycle events
 * - Database Tables:
 *   - companies: Core tenant entity (subdomain, subscription status, billing plan, limits)
 *   - users: Tenant owners, staff, and customer accounts
 *   - company_profile: Visual customization, branding, and contact details
 *   - Cascaded tables: employees, employee_services, services, categories, orders, appointments,
 *     holidays, staff, company_reviews, company_showcase_services, company_notices, company_gallery,
 *     gallery_categories, company_search_index, opening_hours, products, product_orders, knowledges
 */

namespace App\Services\SuperAdmin;

use App\Core\Classes\Database;
use App\Core\Auth;
use App\Services\SearchIndexService;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Service managing tenant company lifecycles, subscriptions, cascading deletions, and profile setup.
 *
 * Orchestrates multi-tenant isolation, company suspension/reactivation, trial management,
 * media file handling, search index synchronizations, and aggregate tenant statistics.
 */
class SuperAdminCompanies
{
    /**
     * Search companies with owner info.
     *
     * Performs multi-token wildcard matching across company name, subdomain, email, phone,
     * and owner username. Computes catalog visibility and router blocking flags.
     *
     * @param string $search Whitespace-delimited query tokens
     * @return array<int, array<string, mixed>> List of matching company rows with owner data and computed flags
     */
    public static function searchCompanies(string $search = ''): array
    {
        $db = Database::getInstance();
        $sql = "SELECT c.*, u.username as owner_username, u.id as owner_user_id 
             FROM companies c 
             LEFT JOIN users u ON (c.owner_id = u.id)
             WHERE 1=1";
        $params = [];
        $search = trim($search);
        if ($search !== '') {
            $tokens = preg_split('/\s+/', $search);
            foreach ($tokens as $token) {
                $term = "%{$token}%";
                $sql .= " AND (c.name LIKE ? OR c.subdomain LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR u.username LIKE ?)";
                array_push($params, $term, $term, $term, $term, $term);
            }
        }
        $sql .= " GROUP BY c.id ORDER BY c.created_at DESC";
        $results = $db->fetchAll($sql, $params);
        foreach ($results as &$c) {
            $status = $c['subscription_status'];
            $trial_ends = $c['trial_ends_at'];
            $is_katalog_visible = ($status === null || !in_array($status, ['suspended', 'canceled', 'past_due', 'unpaid'])) && ($status !== 'trial' || $trial_ends === null || strtotime($trial_ends) > time());
            $c['is_katalog_visible'] = $is_katalog_visible;

            $is_active = !in_array($status, ['suspended', 'canceled', 'past_due', 'unpaid']);
            $is_trial = ($status === 'trial');
            $trial_expired = $is_trial && $trial_ends && strtotime($trial_ends) <= time();
            $c['is_router_blocked'] = (!$is_active && (!$is_trial || $trial_expired));
        }
        return $results;
    }


    /**
     * Toggle a company's subscription status (active ↔ suspended).
     *
     * When suspending: sets status to 'suspended', records suspension reason, and deactivates the owner.
     * When unsuspending: evaluates plan validity, Stripe status, and manual tier dates to determine if
     * company should return to 'active', 'trial', or be downgraded to 'free'.
     *
     * @param int         $companyId     Company ID to toggle
     * @param string      $currentStatus Current subscription status string ('active', 'trial', 'suspended')
     * @param string|null $reason        Optional suspension rationale
     * @return bool True if toggle transaction succeeded
     */
    public static function toggleCompanyStatus(int $companyId, string $currentStatus, ?string $reason = null): bool
    {
        $db = Database::getInstance();
        // Trial should behave like active for toggle: pause → suspend
        $newStatus = ($currentStatus === 'active' || $currentStatus === 'trial') ? 'suspended' : 'active';

        try {
            $db->beginTransaction();
            $ownerId = $db->fetchValue("SELECT owner_id FROM companies WHERE id = ?", [$companyId]);

            if ($newStatus === 'suspended') {
                $success = $db->execute(
                    "UPDATE companies SET subscription_status = ?, suspension_reason = ? WHERE id = ?",
                    [$newStatus, $reason ?? 'other', $companyId]
                ) !== false;
                if ($success && $ownerId) {
                    $db->execute("UPDATE users SET is_active = 0 WHERE id = ? AND role != 'superadmin'", [$ownerId]);
                }
            } else {
                $company = $db->fetchRow(
                    "SELECT c.billing_plan, c.stripe_subscription_id, c.trial_ends_at, c.manual_tier_ends_at, u.role as owner_role 
                     FROM companies c 
                     LEFT JOIN users u ON c.owner_id = u.id 
                     WHERE c.id = ?",
                    [$companyId]
                );
                $isSuperadminOwner = ($company['owner_role'] ?? '') === 'superadmin';
                $billingPlan = $company['billing_plan'] ?? 'free';
                $stripeId = $company['stripe_subscription_id'] ?? null;
                $hasStripe = !empty($stripeId) && !str_starts_with((string)$stripeId, 'mock_');

                $trialValid = !empty($company['trial_ends_at']) && strtotime($company['trial_ends_at']) > time();
                $manualValid = !empty($company['manual_tier_ends_at']) && strtotime($company['manual_tier_ends_at']) > time();

                $shouldDowngrade = false;
                if (!$isSuperadminOwner && $billingPlan !== 'free' && !$hasStripe) {
                    if (!$trialValid && !$manualValid) {
                        $shouldDowngrade = true;
                    }
                }

                if ($shouldDowngrade) {
                    $success = $db->execute(
                        "UPDATE companies SET subscription_status = 'active', billing_plan = 'free', trial_ends_at = NULL, manual_tier_ends_at = NULL, suspension_reason = NULL WHERE id = ?",
                        [$companyId]
                    ) !== false;
                } else {
                    $targetStatus = 'active';
                    if ($trialValid && !$manualValid && !$hasStripe) {
                        $targetStatus = 'trial';
                    }
                    $success = $db->execute(
                        "UPDATE companies SET subscription_status = ?, suspension_reason = NULL WHERE id = ?",
                        [$targetStatus, $companyId]
                    ) !== false;
                }
                if ($success && $ownerId) {
                    $db->execute("UPDATE users SET is_active = 1 WHERE id = ?", [$ownerId]);
                }
            }
            $db->commit();
            return $success;
        } catch (\Exception $e) {
            if (isset($db) && $db->getPDO()->inTransaction()) {
                $db->rollBack();
            }
            error_log("SuperAdmin::toggleCompanyStatus error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Manually activate a trial company (end trial early, grant 30 days active).
     *
     * Transitions status from 'trial' to 'active', ensures at least 'pro' plan,
     * clears trial deadline, and sets manual_tier_ends_at 30 days ahead.
     *
     * @param int $companyId Target company ID
     * @return bool True if record was updated
     */
    public static function activateTrial(int $companyId): bool
    {
        $db = Database::getInstance();
        try {
            $result = $db->execute(
                "UPDATE companies SET subscription_status = 'active', billing_plan = CASE WHEN billing_plan = 'free' THEN 'pro' ELSE billing_plan END, trial_ends_at = NULL, manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id = ? AND subscription_status = 'trial'",
                [$companyId]
            );
            return $result !== false;
        } catch (\Exception $e) {
            error_log("SuperAdmin::activateTrial error: " . $e->getMessage());
            return false;
        }
    }


    /**
     * Permanently delete a company and all its dependent data (cascade).
     * Returns ['success' => bool, 'error' => string|null, 'clear_session_company' => bool].
     *
     * Sequentially purges leaf dependencies (employee services, appointments, holidays),
     * core business records (orders, services, products, courses), unlinks superadmin accounts,
     * and deletes the root company row inside an ACID transaction.
     *
     * @param int      $companyId        Target company ID to delete
     * @param int|null $currentUserId    Current acting user ID
     * @param int|null $sessionCompanyId Currently selected company ID in session
     * @return array{success: bool, error?: string|null, clear_session_company: bool}
     */
    public static function deleteCompany(int $companyId, ?int $currentUserId = null, ?int $sessionCompanyId = null): array
    {
        $db = Database::getInstance();
        $inTransaction = $db->getPDO()->inTransaction();
        if (!$inTransaction) {
            $db->beginTransaction();
        }

        try {
            // 1. Delete "leaf" dependencies
            $db->execute(
                "DELETE FROM employee_services WHERE employee_id IN (SELECT id FROM employees WHERE company_id = ?)",
                [$companyId]
            );
            $db->execute(
                "DELETE FROM appointments WHERE order_id IN (SELECT id FROM orders WHERE company_id = ?)",
                [$companyId]
            );
            $db->execute("DELETE FROM holidays WHERE company_id = ?", [$companyId]);

            // 2. Delete main company-linked data
            $db->execute("DELETE FROM orders WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM employees WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM services WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM categories WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM staff WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM company_reviews WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM company_showcase_services WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM company_notices WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM company_gallery WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM gallery_categories WHERE company_id = ?", [$companyId]);

            // Clean up search index
            $db->execute("DELETE FROM company_search_index WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM company_profile WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM opening_hours WHERE company_id = ?", [$companyId]);

            // Delete new pillars: Products
            $db->execute("DELETE FROM product_order_items WHERE order_id IN (SELECT id FROM product_orders WHERE company_id = ?)", [$companyId]);
            $db->execute("DELETE FROM product_orders WHERE company_id = ?", [$companyId]);
            $db->execute("DELETE FROM products WHERE company_id = ?", [$companyId]);

            // Delete new pillars: Knowledges
            $db->execute("DELETE FROM knowledge_enrollments WHERE knowledge_id IN (SELECT id FROM knowledges WHERE company_id = ?)", [$companyId]);
            $db->execute("DELETE FROM practice_lections WHERE knowledge_id IN (SELECT id FROM knowledges WHERE company_id = ?)", [$companyId]);
            $db->execute("DELETE FROM knowledges WHERE company_id = ?", [$companyId]);

            // 3. Delete users (never delete superadmins)
            $usersToDelete = $db->fetchAll("SELECT id FROM users WHERE company_id = ? AND role != 'superadmin'", [$companyId]);
            // (Users deleted below via DELETE query, and CASCADE on other tables handles their remaining foreign keys)
            $db->execute("DELETE FROM users WHERE company_id = ? AND role != 'superadmin'", [$companyId]);

            // 3.5 Unlink superadmins from the company before deleting it so they aren't destroyed by ON DELETE CASCADE
            $db->execute("UPDATE users SET company_id = NULL WHERE company_id = ? AND role = 'superadmin'", [$companyId]);

            // 4. Delete the company itself
            $db->execute("DELETE FROM companies WHERE id = ?", [$companyId]);

            // 5. If current superadmin was associated, clear their company_id
            $clearSession = false;
            if ($currentUserId && $sessionCompanyId == $companyId) {
                $db->execute("UPDATE users SET company_id = NULL WHERE id = ?", [$currentUserId]);
                $clearSession = true;
            }

            if (!$inTransaction) {
                $db->commit();
            }
            return ['success' => true, 'clear_session_company' => $clearSession];
        } catch (\Exception $e) {
            if (!$inTransaction) {
                $db->rollBack();
            }
            error_log("SuperAdmin::deleteCompany error for ID $companyId: " . $e->getMessage());
            return ['success' => false, 'error' => 'delete_failed', 'clear_session_company' => false];
        }
    }


    /**
     * Create a new company/subdomain from SuperAdmin panel.
     *
     * Validates subdomain syntax and availability, creates owner user account if needed,
     * stores company entity with initial billing plan, uploads media branding, creates profile,
     * sends activation email, and triggers search reindexing.
     *
     * @param array<string, mixed> $data Form payload with company details, owner credentials, and design settings
     * @return array{success: bool, error?: string} Result status
     */
    public static function createCompany(array $data): array
    {
        $db = Database::getInstance();
        $name = trim($data['name'] ?? '');
        $subdomain = trim(strtolower($data['subdomain'] ?? ''));
        $owner_id = intval($data['owner_id'] ?? 0);
        $owner_username = trim($data['owner_username'] ?? '');
        $owner_email = trim($data['owner_email'] ?? '');
        $owner_firstname = trim($data['owner_firstname'] ?? '');
        $owner_lastname = trim($data['owner_lastname'] ?? '');
        $sendActivation = !empty($data['send_activation']);
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $street = trim($data['street'] ?? '');
        $city = trim($data['city'] ?? '');
        $category = trim($data['category'] ?? 'Nezaradené');
        $subcategory = trim($data['subcategory'] ?? '');
        $category_id = null;
        $subcategory_id = null;

        if (isset($data['category_id'])) {
            $category_id = intval($data['category_id']);
            $category = $db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$category_id]) ?: 'Nezaradené';
        } elseif (!empty($category)) {
            $category_id = $db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NULL LIMIT 1", [$category]) ?: null;
        }

        if (isset($data['subcategory_id'])) {
            $subcategory_id = intval($data['subcategory_id']);
            $subcategory = $db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$subcategory_id]) ?: '';
        } elseif (!empty($subcategory)) {
            $subcategory_id = $db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NOT NULL LIMIT 1", [$subcategory]) ?: null;
        }

        $theme_layout = trim($data['theme_layout'] ?? '');
        $primary_color = trim($data['primary_color'] ?? '');
        $secondary_color = trim($data['secondary_color'] ?? '');
        $hero_title = trim($data['hero_title'] ?? '');
        $hero_description = trim($data['hero_description'] ?? '');
        $about_title = trim($data['about_title'] ?? '');
        $about_text = trim($data['about_text'] ?? '');

        if (empty($name) || empty($subdomain)) {
            return ['success' => false, 'error' => 'Missing required fields'];
        }

        if ($owner_id <= 0) {
            if (empty($owner_username) || empty($owner_email)) {
                return ['success' => false, 'error' => 'Missing owner details'];
            }
            if ($db->fetchValue("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?", [$owner_username, $owner_email]) > 0) {
                return ['success' => false, 'error' => 'Owner Username or Email already exists'];
            }
        }

        // Check subdomain validity
        if (!preg_match('/^[a-z0-9-]+$/', $subdomain)) {
            return ['success' => false, 'error' => 'Invalid subdomain format'];
        }

        if ($db->fetchValue("SELECT COUNT(*) FROM companies WHERE subdomain = ?", [$subdomain]) > 0) {
            return ['success' => false, 'error' => 'Subdomain is already taken'];
        }

        $db->beginTransaction();
        try {
            if ($owner_id <= 0) {
                $password = bin2hex(random_bytes(16));
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $isActive = $sendActivation ? 0 : 1;
                $emailVerifiedAt = $sendActivation ? null : date('Y-m-d H:i:s');
                $db->execute(
                    "INSERT INTO users (username, email, password, role, firstname, lastname, created_at, email_verified_at, is_active) 
                     VALUES (?, ?, ?, 'company_admin', ?, ?, NOW(), ?, ?)",
                    [$owner_username, $owner_email, $hash, $owner_firstname, $owner_lastname, $emailVerifiedAt, $isActive]
                );
                $owner_id = (int) $db->lastInsertId();
            }

            $billing_plan = trim($data['billing_plan'] ?? 'free');
            $manual_tier_ends_at = null;
            if (in_array($billing_plan, ['starter', 'pro', 'ultimate'], true)) {
                $manual_tier_ends_at = date('Y-m-d H:i:s', strtotime('+30 days'));
            }

            // Create company
            $db->execute(
                "INSERT INTO companies (owner_id, name, subdomain, email, phone, street, city, category, subcategory, category_id, subcategory_id, subscription_status, billing_plan, manual_tier_ends_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?, NOW())",
                [$owner_id, $name, $subdomain, $email, $phone, $street, $city, $category, $subcategory, $category_id, $subcategory_id, $billing_plan, $manual_tier_ends_at]
            );
            $companyId = (int) $db->lastInsertId();

            // Process file uploads
            $about_logo = '';
            if (isset($_FILES['about_logo']) && $_FILES['about_logo']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_logo'], 'about_logo');
                if ($upload_res) {
                    $about_logo = $upload_res;
                }
            }
            $banner_image = '';
            if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['banner_image'], 'banner');
                if ($upload_res) {
                    $banner_image = $upload_res;
                }
            }
            $about_img_primary = '';
            if (isset($_FILES['about_image_primary']) && $_FILES['about_image_primary']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_image_primary'], 'about1');
                if ($upload_res) {
                    $about_img_primary = $upload_res;
                }
            }
            $about_img_secondary = '';
            if (isset($_FILES['about_image_secondary']) && $_FILES['about_image_secondary']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_image_secondary'], 'about2');
                if ($upload_res) {
                    $about_img_secondary = $upload_res;
                }
            }
            $auth_bg = '';
            if (isset($_FILES['auth_visual_bg']) && $_FILES['auth_visual_bg']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['auth_visual_bg'], 'auth_bg');
                if ($upload_res) {
                    $auth_bg = $upload_res;
                }
            }

            // Create company profile with expanded settings
            $db->execute("INSERT INTO company_profile (
                company_id, contact_email, contact_phone, contact_address,
                theme_layout,
                hero_title, hero_description, about_title, about_text,
                about_logo, banner_image, about_image_primary, about_image_secondary, auth_visual_bg
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                $companyId,
                $email,
                $phone,
                $city,
                $theme_layout,
                $hero_title,
                $hero_description,
                $about_title,
                $about_text,
                $about_logo,
                $banner_image,
                $about_img_primary,
                $about_img_secondary,
                $auth_bg
            ]);

            // Update user to company_admin and link
            $db->execute("UPDATE users SET role = 'company_admin', company_id = ? WHERE id = ?", [$companyId, $owner_id]);

            $db->commit();

            if ($sendActivation && $owner_id > 0) {
                $imageUrl = 'https://' . APP_DOMAIN . '/assets/images/placeholder.jpg';
                if (!empty($about_logo)) {
                    $imageUrl = 'https://' . APP_DOMAIN . '/storage/uploads/companies/' . $companyId . '/about_logo/' . $about_logo;
                }

                $companyData = [
                    'name' => $name,
                    'type' => $category,
                    'address' => trim($street . ', ' . $city, ', '),
                    'phone' => $phone,
                    'email' => $email,
                    'hours' => 'Po - Pia: 8:00 - 18:00',
                    'tags' => [$category],
                    'image_url' => $imageUrl,
                    'variant' => 'multi'
                ];
                $GLOBALS["app"]->get(Auth::class)->sendActivationEmail($owner_id, $owner_email, $owner_firstname ?: $owner_username, $companyData);
            }

            new SearchIndexService()->reindexCompany($companyId);

            return ['success' => true];
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("SuperAdmin::createCompany error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error'];
        }
    }

    /**
     * Update a company from SuperAdmin panel.
     *
     * Updates company attributes, category relationships, plan tiers, media assets,
     * and company profile details. Reindexes search on completion.
     *
     * @param int                  $companyId Target company ID
     * @param array<string, mixed> $data      Updated company parameters
     * @return array{success: bool, error?: string}
     */
    public static function updateCompany(int $companyId, array $data): array
    {
        $db = Database::getInstance();
        $name = trim($data['name'] ?? '');
        $subdomain = trim(strtolower($data['subdomain'] ?? ''));
        $email = trim($data['email'] ?? '');
        $phone = trim($data['phone'] ?? '');
        $street = trim($data['street'] ?? '');
        $city = trim($data['city'] ?? '');
        $category = trim($data['category'] ?? 'Nezaradené');
        $subcategory = trim($data['subcategory'] ?? '');
        $category_id = null;
        $subcategory_id = null;

        if (isset($data['category_id'])) {
            $category_id = intval($data['category_id']);
            $category = $db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$category_id]) ?: 'Nezaradené';
        } elseif (!empty($category)) {
            $category_id = $db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NULL LIMIT 1", [$category]) ?: null;
        }

        if (isset($data['subcategory_id'])) {
            $subcategory_id = intval($data['subcategory_id']);
            $subcategory = $db->fetchValue("SELECT name FROM business_categories WHERE id = ?", [$subcategory_id]) ?: '';
        } elseif (!empty($subcategory)) {
            $subcategory_id = $db->fetchValue("SELECT id FROM business_categories WHERE name = ? AND parent_id IS NOT NULL LIMIT 1", [$subcategory]) ?: null;
        }

        $theme_layout = trim($data['theme_layout'] ?? '');
        $primary_color = trim($data['primary_color'] ?? '');
        $secondary_color = trim($data['secondary_color'] ?? '');
        $hero_title = trim($data['hero_title'] ?? '');
        $hero_description = trim($data['hero_description'] ?? '');
        $about_title = trim($data['about_title'] ?? '');
        $about_text = trim($data['about_text'] ?? '');

        if (empty($name) || empty($subdomain)) {
            return ['success' => false, 'error' => 'Missing required fields'];
        }

        // Check subdomain validity
        if (!preg_match('/^[a-z0-9-]+$/', $subdomain)) {
            return ['success' => false, 'error' => 'Invalid subdomain format'];
        }

        if ($db->fetchValue("SELECT COUNT(*) FROM companies WHERE subdomain = ? AND id != ?", [$subdomain, $companyId]) > 0) {
            return ['success' => false, 'error' => 'Subdomain is already taken'];
        }

        $db->beginTransaction();
        try {
            // Update company
            $updateFields = "name = ?, subdomain = ?, email = ?, phone = ?, street = ?, city = ?, category = ?, subcategory = ?, category_id = ?, subcategory_id = ?";
            $updateParams = [$name, $subdomain, $email, $phone, $street, $city, $category, $subcategory, $category_id, $subcategory_id];

            if (!empty($data['billing_plan'])) {
                $plan = trim($data['billing_plan']);
                $updateFields .= ", billing_plan = ?";
                $updateParams[] = $plan;

                if (in_array($plan, ['starter', 'pro', 'ultimate'], true)) {
                    $currentComp = $db->fetchRow("SELECT subscription_status, stripe_subscription_id FROM companies WHERE id = ?", [$companyId]);
                    $stripeSubId = $currentComp['stripe_subscription_id'] ?? null;
                    $hasStripe = !empty($stripeSubId) && !str_starts_with((string)$stripeSubId, 'mock_');
                    if (!$hasStripe) {
                        $statusClause = (($currentComp['subscription_status'] ?? '') === 'suspended') ? "" : ", subscription_status = 'active'";
                        $updateFields .= "{$statusClause}, manual_tier_ends_at = DATE_ADD(NOW(), INTERVAL 30 DAY), trial_ends_at = NULL";
                    } else {
                        $updateFields .= ", manual_tier_ends_at = NULL, trial_ends_at = NULL";
                    }
                } elseif ($plan === 'free') {
                    $currentStatus = $db->fetchValue("SELECT subscription_status FROM companies WHERE id = ?", [$companyId]);
                    $statusClause = ($currentStatus === 'suspended') ? "" : ", subscription_status = 'active'";
                    $updateFields .= "{$statusClause}, manual_tier_ends_at = NULL, trial_ends_at = NULL";
                }
            }

            $updateParams[] = $companyId;
            $db->execute("UPDATE companies SET {$updateFields} WHERE id = ?", $updateParams);

            // Process file uploads
            $about_logo = '';
            if (isset($_FILES['about_logo']) && $_FILES['about_logo']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_logo'], 'about_logo');
                if ($upload_res) {
                    $about_logo = $upload_res;
                }
            }
            $banner_image = '';
            if (isset($_FILES['banner_image']) && $_FILES['banner_image']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['banner_image'], 'banner');
                if ($upload_res) {
                    $banner_image = $upload_res;
                }
            }
            $about_img_primary = '';
            if (isset($_FILES['about_image_primary']) && $_FILES['about_image_primary']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_image_primary'], 'about1');
                if ($upload_res) {
                    $about_img_primary = $upload_res;
                }
            }
            $about_img_secondary = '';
            if (isset($_FILES['about_image_secondary']) && $_FILES['about_image_secondary']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['about_image_secondary'], 'about2');
                if ($upload_res) {
                    $about_img_secondary = $upload_res;
                }
            }
            $auth_bg = '';
            if (isset($_FILES['auth_visual_bg']) && $_FILES['auth_visual_bg']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($companyId, $_FILES['auth_visual_bg'], 'auth_bg');
                if ($upload_res) {
                    $auth_bg = $upload_res;
                }
            }

            // Update company profile
            $profileUpdates = [];
            $profileParams = [];

            $fields = [
                'contact_email' => $email,
                'contact_phone' => $phone,
                'contact_address' => $city,
                'theme_layout' => $theme_layout,
                'hero_title' => $hero_title,
                'hero_description' => $hero_description,
                'about_title' => $about_title,
                'about_text' => $about_text
            ];

            foreach ($fields as $field => $value) {
                $profileUpdates[] = "$field = ?";
                $profileParams[] = $value;
            }

            if (!empty($about_logo)) {
                $profileUpdates[] = "about_logo = ?";
                $profileParams[] = $about_logo;
            }
            if (!empty($banner_image)) {
                $profileUpdates[] = "banner_image = ?";
                $profileParams[] = $banner_image;
            }
            if (!empty($about_img_primary)) {
                $profileUpdates[] = "about_image_primary = ?";
                $profileParams[] = $about_img_primary;
            }
            if (!empty($about_img_secondary)) {
                $profileUpdates[] = "about_image_secondary = ?";
                $profileParams[] = $about_img_secondary;
            }
            if (!empty($auth_bg)) {
                $profileUpdates[] = "auth_visual_bg = ?";
                $profileParams[] = $auth_bg;
            }

            if (!empty($profileUpdates)) {
                $profileParams[] = $companyId;
                $profileExists = $db->fetchValue("SELECT company_id FROM company_profile WHERE company_id = ?", [$companyId]);

                if ($profileExists) {
                    $db->execute("UPDATE company_profile SET " . implode(', ', $profileUpdates) . " WHERE company_id = ?", $profileParams);
                } else {
                    // Fallback create if missing
                    $db->execute("INSERT INTO company_profile (
                        company_id, contact_email, contact_phone, contact_address,
                        theme_layout,
                        hero_title, hero_description, about_title, about_text,
                        about_logo, banner_image, about_image_primary, about_image_secondary, auth_visual_bg
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                        $companyId,
                        $email,
                        $phone,
                        $city,
                        $theme_layout,
                        $hero_title,
                        $hero_description,
                        $about_title,
                        $about_text,
                        $about_logo,
                        $banner_image,
                        $about_img_primary,
                        $about_img_secondary,
                        $auth_bg
                    ]);
                }
            }

            $db->commit();

            new SearchIndexService()->reindexCompany($companyId);

            return ['success' => true];
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("SuperAdmin::updateCompany error: " . $e->getMessage());
            return ['success' => false, 'error' => 'Database error'];
        }
    }

    /**
     * Aggregates platform-wide tenant company metrics.
     *
     * Computes total registered companies, active subscriptions, suspended tenants,
     * and registrations created today.
     *
     * @return array{total: int, active: int, suspended: int, today: int}
     */
    public static function getCompanyStats(): array
    {
        $db = Database::getInstance();
        $total = $db->fetchValue("SELECT COUNT(*) FROM companies");
        $active = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE subscription_status = 'active'");
        $suspended = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE subscription_status = 'suspended'");
        $today = $db->fetchValue("SELECT COUNT(*) FROM companies WHERE DATE(created_at) = CURDATE()");
        return [
            'total' => (int) $total,
            'active' => (int) $active,
            'suspended' => (int) $suspended,
            'today' => (int) $today,
        ];
    }
}
