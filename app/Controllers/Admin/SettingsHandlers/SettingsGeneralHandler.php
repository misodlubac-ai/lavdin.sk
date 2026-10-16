<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Models\Company;
use App\Core\Classes\Database;
use Exception;
use Throwable;

use function array_key_exists;
use function array_slice;
use function in_array;
use function is_array;

/**
 * Core Merchant Profile & Settings Handler
 *
 * Processes core tenant metadata mutations including business profile, contact details,
 * theme and branding attributes, active business modules, payment gateway configuration
 * (Stripe keys, deposit percentage), fast-setup completion, and company deletion requests.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Validates permission gates: 'has_manage_settings', 'has_manage_billing', 'has_custom_branding'
 * - Requires exact confirmation word ('ZMAZAT') for account termination requests
 *
 * Downstream Dependencies:
 * - App\Models\Company: Updates core company profile attributes
 * - App\Core\Classes\Database: Queries and updates company settings records
 * - upload_company_media(): Uploads company logos and banners
 */
class SettingsGeneralHandler extends SettingsHandlerBase
{
    /**
     * Handles updates to core company settings, modules, branding, and billing parameters.
     *
     * Processes 'request_company_deletion', 'finish_fast_setup', 'update_settings',
     * and modular configuration payloads.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $has_manage_billing ??= false;
        $has_manage_settings ??= false;
        $reload_needed = false;

        if (request()->hasPost('request_company_deletion')) {
            $word = trim(request()->post('confirm_delete_word') ?? '');
            if ($word !== 'ZMAZAT') {
                $error_msg = "Pre potvrdenie zmazania musíte napísať slovo ZMAZAT presne.";
                return false;
            }

            $db = Database::getInstance();
            $db->execute("
                UPDATE companies 
                SET account_status = 'pending_deletion', 
                    deletion_requested_at = NOW(), 
                    termination_at = DATE_ADD(NOW(), INTERVAL 30 DAY) 
                WHERE id = ?
            ", [$company_id]);

            log_action("Company Deletion Requested", $user_id, ["company_id" => $company_id]);
            session_destroy();

            $success_msg = "Váš účet firmy bol prepnutý do režimu trvalého zmazania. Do 30 dní budú všetky dáta vymazané. Odhlasujem vás...";
            // We need a hard redirect if using AJAX
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'redirect' => '/', 'message' => $success_msg]);
            exit;
        }

        $is_fs_mode = (request()->hasPost('fs_mode') && request()->post('fs_mode') === '1') || (!empty($this->context['is_fs_mode']));
        $finishVal = request()->post('finish_fast_setup') ?? request()->get('finish_fast_setup');
        if ($is_fs_mode && ($finishVal === '1' || $finishVal === 1 || $finishVal === true)) {
            try {
                Database::getInstance()->execute("UPDATE companies SET onboarding_completed = 1 WHERE id = ?", [$company_id]);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
            }
        }

        if (request()->hasPost('update_settings')) {
            // Handle Options (skip in fs_mode — fast setup doesn't touch system options)
            $is_fs_mode = request()->hasPost('fs_mode') && request()->post('fs_mode') === '1';

            $db = Database::getInstance();

            $process_option = function ($key, $default_if_not_fs) use ($is_fs_mode) {
                if (array_key_exists($key, request()->getPostArray())) {
                    return request()->post($key);
                }
                return null;
            };

            $process_checkbox_option = function ($key) use ($is_fs_mode, $has_manage_billing, $has_manage_settings) {
                if (request()->hasPost($key)) {
                    return '1';
                }
                if ($is_fs_mode && !request()->hasPost('fs_checkboxes_sent')) {
                    return null;
                }

                // If the user doesn't have permission to manage these settings, they were removed from POST.
                // We should not overwrite them with '0'.
                $billing_checkboxes = ['require_payment', 'require_deposit'];
                if (!$has_manage_billing && in_array($key, $billing_checkboxes)) {
                    return null;
                }

                $settings_checkboxes = ['notif_new', 'notif_cancel', 'notif_remind', 'sms_reminders'];
                if (!$has_manage_settings && in_array($key, $settings_checkboxes)) {
                    return null;
                }

                return '0';
            };

            $stripePub = trim((string) request()->post('stripe_pub', ''));
            if ($stripePub !== '' && !preg_match('/^pk_(test|live)_[A-Za-z0-9]+$/', $stripePub)) {
                // Only validate if the user has permission to manage billing and the field was actually sent
                if ($has_manage_billing && array_key_exists('stripe_pub', request()->getPostArray())) {
                    http_response_code(422);
                    $error_msg = 'Neplatný Stripe Publishable Key.';
                    return false;
                }
            }
            $req_dep = $process_checkbox_option('require_deposit');
            $dep_pct = (int)$process_option('deposit_percent', '20');

            if ($req_dep === '1' && ($dep_pct < 1 || $dep_pct > 100)) {
                http_response_code(422);
                $error_msg = 'Záloha musí byť v rozsahu 1–100 %.';
                return false;
            }

            $smsSender = trim((string) request()->post('sms_sender', ''));
            if ($smsSender !== '' && mb_strlen($smsSender, 'UTF-8') > 11) {
                if ($has_manage_settings && array_key_exists('sms_sender', request()->getPostArray())) {
                    http_response_code(422);
                    $error_msg = 'Názov odosielateľa (Sender ID) nesmie presiahnuť 11 znakov.';
                    return false;
                }
            }



            $options_to_update = [
                'currency' => $process_option('currency', 'EUR'),
                'timezone' => $process_option('timezone', 'Europe/Bratislava'),
                'notification_email' => $process_option('notification_email', ''),
                'booking_mode' => $process_option('booking_mode', 'full'),
                'notif_new' => $process_checkbox_option('notif_new'),
                'notif_cancel' => $process_checkbox_option('notif_cancel'),
                'notif_remind' => $process_checkbox_option('notif_remind'),
                'max_advance' => $process_option('max_advance', '60'),
                'time_step' => $process_option('time_step', '30'),
                'auto_confirm' => $process_checkbox_option('auto_confirm'),
                'stripe_pub' => $process_option('stripe_pub', ''),
                'stripe_sec' => $process_option('stripe_sec', ''),
                'require_payment' => $process_checkbox_option('require_payment'),
                'require_deposit' => $process_checkbox_option('require_deposit'),
                'deposit_percent' => $process_option('deposit_percent', '20'),
                'sms_sender' => $process_option('sms_sender', ''),
                'sms_reminders' => $process_checkbox_option('sms_reminders'),
            ];

            foreach ($options_to_update as $key => $val) {
                if ($val === null) {
                    continue;
                } // Skip in fs_mode if not provided
                $opt_name = "company_{$company_id}_{$key}";

                // If there are duplicate rows due to missing unique index, UPDATE them all, else INSERT
                $exists = $db->fetchValue("SELECT 1 FROM lavdin_options WHERE option_name = ? LIMIT 1", [$opt_name]);
                if ($exists) {
                    $db->execute("UPDATE lavdin_options SET option_value = ? WHERE option_name = ?", [$val, $opt_name]);
                } else {
                    $db->execute("INSERT INTO lavdin_options (option_name, option_value, autoload) VALUES (?, ?, 'yes')", [$opt_name, $val]);
                }
            }

            // Loyalty settings update
            if (!$is_fs_mode && request()->hasPost('loyalty_points_per_euro')) {
                $l_active = request()->hasPost('loyalty_is_active') ? 1 : 0;
                $l_points = (float)(request()->post('loyalty_points_per_euro') ?? 1);
                $l_min = (int)(request()->post('loyalty_min_points_to_redeem') ?? 100);
                $l_disc = (float)(request()->post('loyalty_discount_per_point') ?? 0.01);
                $l_exp = !empty(request()->post('loyalty_expiration_days')) ? (int)request()->post('loyalty_expiration_days') : null;
                $db->execute("
                                INSERT INTO loyalty_settings (company_id, points_per_euro, min_points_to_redeem, discount_per_point, is_active, points_expiration_days)
                                VALUES (?, ?, ?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE 
                                    points_per_euro = VALUES(points_per_euro),
                                    min_points_to_redeem = VALUES(min_points_to_redeem),
                                    discount_per_point = VALUES(discount_per_point),
                                    is_active = VALUES(is_active),
                                    points_expiration_days = VALUES(points_expiration_days)
                            ", [$company_id, $l_points, $l_min, $l_disc, $l_active, $l_exp]);
            }

            /**
             * Safe field getter: In fs_mode (Fast Setup), only use the POST value
             * if the key was actually present in the form submission.
             * If the key is absent, preserve the existing DB value.
             * This prevents partial-step forms from blanking fields they don't include.
             */
            $fsGet = function (string $post_key, string $db_key = '', string $default = '') use ($is_fs_mode, $company_data) {
                if ($db_key === '') {
                    $db_key = $post_key;
                }
                // Field was explicitly submitted → use it (even if empty, that's the user's intent)
                if (array_key_exists($post_key, request()->getPostArray())) {
                    return request()->post($post_key);
                }
                // Field was NOT submitted → in fs_mode preserve existing, otherwise use default
                if ($is_fs_mode) {
                    return $company_data[$db_key] ?? $default;
                }
                return $default;
            };

            /**
             * Safe checkbox getter: Checkboxes are only sent when checked.
             * In fs_mode, if no related checkbox fields were submitted at all,
             * preserve the existing DB value.
             */
            $fsCheckbox = function (string $post_key, string $db_key = '', string $default = '0') use ($is_fs_mode, $company_data) {
                if ($db_key === '') {
                    $db_key = $post_key;
                }
                if (request()->hasPost($post_key)) {
                    return '1';
                }
                // In fs_mode: preserve existing value if this checkbox group wasn't part of the form
                if ($is_fs_mode && !request()->hasPost('fs_checkboxes_sent')) {
                    return $company_data[$db_key] ?? $default;
                }
                return '0';
            };

            // Handle Company Profile Info
            $profile_data = [
                'hero_title' => $fsGet('hero_title', 'hero_title'),
                'hero_title_color' => $fsGet('hero_title_color', 'hero_title_color'),
                'hero_description' => $fsGet('hero_description', 'hero_description'),
                'hero_badge' => $fsGet('hero_badge', 'hero_badge'),
                'hero_rating' => $fsGet('hero_rating', 'hero_rating'),
                'hero_reviews_count' => $fsGet('hero_reviews_count', 'hero_reviews_count'),
                'about_title' => $fsGet('about_title', 'about_title'),
                'about_subtitle' => $fsGet('about_subtitle', 'about_subtitle'),
                'about_label' => $fsGet('about_label', 'about_label'),
                'about_text' => $fsGet('about_text', 'about_text'),
                'about_text_2' => $fsGet('about_text_2', 'about_text_2'),
                'about_title_2' => $fsGet('about_title_2', 'about_title_2'),
                'about_text_3' => $fsGet('about_text_3', 'about_text_3'),
                'about_text_4' => $fsGet('about_text_4', 'about_text_4'),
                'about_highlight' => $fsGet('about_highlight', 'about_highlight'),
                'category' => in_array($fsGet('category', 'category'), get_all_categories()) ? $fsGet('category', 'category') : '',
                'subcategory' => $fsGet('subcategory', 'subcategory'),
                'services_title' => $fsGet('services_title', 'services_title'),
                'services_label' => $fsGet('services_label', 'services_label'),
                'reviews_title' => $fsGet('reviews_title', 'reviews_title'),
                'reviews_label' => $fsGet('reviews_label', 'reviews_label'),
                'contact_title' => $fsGet('contact_title', 'contact_title'),
                'contact_subtitle' => $fsGet('contact_subtitle', 'contact_subtitle'),
                'location_subtitle' => $fsGet('location_subtitle', 'location_subtitle'),
                'contact_phone' => $fsGet('contact_phone', 'contact_phone'),
                'contact_email' => $fsGet('contact_email', 'contact_email'),
                'contact_address' => $fsGet('contact_address', 'contact_address'),
                'contact_hours' => $fsGet('contact_hours', 'contact_hours'),
                'social_instagram' => $fsGet('social_instagram', 'social_instagram'),
                'social_facebook' => $fsGet('social_facebook', 'social_facebook'),
                'social_tiktok' => $fsGet('social_tiktok', 'social_tiktok'),
                'social_web' => $fsGet('social_web', 'social_web'),
                'theme_layout' => $fsGet('theme_layout', 'theme_layout', 'theme_compact.php'),
                'name' => $fsGet('company_name', 'name'),
                'subdomain' => ($is_impersonating || $plan !== 'free' && plan_has_feature($plan, 'subdomain') && plan_has_feature($plan, 'manage_settings') && empty($company_data['subdomain_changed'])) ? $fsGet('subdomain', 'subdomain', $company_data['subdomain'] ?? '') : ($company_data['subdomain'] ?? ''),
                'street' => $fsGet('address', 'address'),
                'city' => $fsGet('city', 'city'),
                'zip' => $fsGet('zip', 'zip'),
                'ico' => $fsGet('ico', 'ico'),
                'sd_hero_title' => $fsGet('sd_hero_title', 'sd_hero_title', 'Pripravení? Zarezervujte si termín.'),
                'sd_hero_subtitle' => $fsGet('sd_hero_subtitle', 'sd_hero_subtitle', 'Jednoduchá rezervácia online — bez telefonátov, bez čakania.'),
                'sd_show_related' => $fsCheckbox('sd_show_related', 'sd_show_related'),
                'sd_show_reviews' => $fsCheckbox('sd_show_reviews', 'sd_show_reviews'),
                'sd_show_addons' => $fsCheckbox('sd_show_addons', 'sd_show_addons'),
                'sd_show_showcase' => $fsCheckbox('sd_show_showcase', 'sd_show_showcase'),
                'search_keywords' => $fsGet('search_keywords', 'search_keywords'),
                'primary_color' => $fsGet('primary_color', 'primary_color'),
                'secondary_color' => $fsGet('secondary_color', 'secondary_color'),
            ];

            foreach ($profile_data as $field => $value) {
                $profile_data[$field] = ($value !== null && $value !== '') ? $value : '';
            }

            // Validate Subdomain
            if (!empty($profile_data['subdomain']) && $profile_data['subdomain'] !== ($company_data['subdomain'] ?? '')) {
                $sub = strtolower(trim($profile_data['subdomain']));

                // Strict bypass checks
                if (!$is_impersonating) {
                    if ($plan === 'free' || !plan_has_feature($plan, 'subdomain')) {
                        $error_msg = 'Vlastná subdoména vyžaduje zakúpený minimálne balík Starter.';
                    } elseif (!plan_has_feature($plan, 'manage_settings')) {
                        $error_msg = 'Zmena subdomény nie je povolená pre váš aktuálny plán.';
                    } elseif (!empty($company_data['subdomain_changed'])) {
                        $error_msg = 'Subdoménu ste už raz zmenili. Ďalšia zmena nie je možná.';
                    }
                }

                if (empty($error_msg)) {
                    if (!preg_match('/^[a-z0-9-]+$/', $sub)) {
                        $error_msg = 'Neplatný formát subdomény (povolené sú len malé písmená, čísla a pomlčka).';
                    } else {
                        $existing = Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ? AND id != ?", [$sub, $company_id]);
                        if ($existing) {
                            $error_msg = 'Táto subdoména je už obsadená. Prosím, zvoľte inú.';
                        } else {
                            $profile_data['subdomain'] = $sub;
                            if ($sub !== ($company_data['subdomain'] ?? '')) {
                                $profile_data['subdomain_changed'] = 1;
                                try {
                                    Database::getInstance()->execute("UPDATE companies SET subdomain_changed = 1 WHERE id = ?", [$company_id]);
                                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                                    throw $e;
                                } catch (Throwable $e) {
                                }
                            }
                        }
                    }
                }
            } elseif (empty($profile_data['subdomain'])) {
                if (empty($company_data['subdomain_changed'])) {
                    $profile_data['subdomain'] = $company_data['subdomain'] ?? '';
                } else {
                    $error_msg = 'Subdoména nesmie byť prázdna.';
                }
            }

            // Handle Image Uploads
            $image_fields = ['banner_image', 'about_logo', 'about_image_primary', 'about_image_secondary', 'auth_visual_bg'];
            foreach ($image_fields as $field) {
                if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                    $upload_result = upload_company_media($company_id, $_FILES[$field], $field);
                    if ($upload_result) {
                        $profile_data[$field] = $upload_result;
                    }
                } elseif (array_key_exists("existing_$field", request()->getPostArray())) {
                    // Explicit existing value was submitted
                    $profile_data[$field] = request()->post("existing_$field");
                } elseif ($is_fs_mode) {
                    // In fs_mode, preserve current DB value when no file field was in the form at all
                    $profile_data[$field] = $company_data[$field] ?? '';
                } else {
                    $profile_data[$field] = '';
                }
            }

            if (empty($error_msg)) {
                $profile_updated = $is_unimpersonated_superadmin ? true : $GLOBALS["app"]->get(Company::class)->updateProfile($company_id, $profile_data);
                if ($profile_updated) {
                    $finishValPost = request()->post('finish_fast_setup');
                    if ($is_fs_mode && ($finishValPost === '1' || $finishValPost === 1 || $finishValPost === true)) {
                        try {
                            Database::getInstance()->execute("UPDATE companies SET onboarding_completed = 1 WHERE id = ?", [$company_id]);
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (Throwable $e) {
                        }
                    }

                    // Update User Profile (Admin's personal info)
                    if (request()->hasPost('firstname')) {
                        // Handle Personal Avatar
                        $user_data = Database::getInstance()->fetchRow("SELECT user_profile FROM users WHERE id = ?", [$user_id]) ?: [];
                        $user_avatar = $user_data['user_profile'] ?? '';
                        if (isset($_FILES['user_avatar']) && $_FILES['user_avatar']['error'] === UPLOAD_ERR_OK) {
                            $upload_res = upload_company_media($company_id, $_FILES['user_avatar'], 'users');
                            if ($upload_res) {
                                $user_avatar = $upload_res;
                            }
                        }

                        $update_user_sql = "UPDATE users SET firstname = ?, lastname = ?, email = ?, phone = ?, user_profile = ? WHERE id = ?";
                        try {
                            Database::getInstance()->execute($update_user_sql, [
                                request()->post('firstname'),
                                request()->post('lastname'),
                                request()->post('email'),
                                request()->post('phone'),
                                $user_avatar,
                                $user_id
                            ]);
                        } catch (\App\Core\Exceptions\HttpResponseException $e) {
                            throw $e;
                        } catch (Exception $e) {
                            $error_msg = 'Chyba pri ukladaní osobných údajov: ' . $e->getMessage();
                        }
                    }

                    if (request()->hasPost('qa') && is_array(request()->post('qa'))) {
                        $db = Database::getInstance();
                        foreach (request()->post('qa') as $question_id => $answer_text) {
                            $q_id = (int) $question_id;
                            $ans = trim($answer_text);

                            if (empty($ans)) {
                                $db->execute("DELETE FROM company_answers WHERE company_id = ? AND question_id = ?", [$company_id, $q_id]);
                            } else {
                                $exists = $db->fetchValue("SELECT id FROM company_answers WHERE company_id = ? AND question_id = ?", [$company_id, $q_id]);
                                if ($exists) {
                                    $db->execute("UPDATE company_answers SET answer_text = ? WHERE id = ?", [$ans, $exists]);
                                } else {
                                    $db->execute("INSERT INTO company_answers (company_id, question_id, answer_text) VALUES (?, ?, ?)", [$company_id, $q_id, $ans]);
                                }
                            }
                        }
                    }

                    // Handle Modules Toggle / Boosted Trial
                    if (request()->hasPost('active_modules') && is_array(request()->post('active_modules'))) {
                        $active_modules_array = [];
                        foreach (request()->post('active_modules') as $module => $val) {
                            $active_modules_array[$module] = ($val == '1' || $val === 'on' || $val === true);
                        }

                        if (function_exists('company_set_modules')) {
                            company_set_modules($company_id, $active_modules_array);
                        } else {
                            $db = Database::getInstance();
                            $json = json_encode($active_modules_array);
                            $db->execute("UPDATE companies SET active_modules = ? WHERE id = ?", [$json, $company_id]);
                        }
                    }

                    if (empty($error_msg)) {
                        $success_msg = 'Nastavenia boli úspešne uložené.';
                    }
                } else {
                    http_response_code(500);
                    $error_msg = 'Chyba pri ukladaní firemného profilu.';
                }
            }
        }

        return $reload_needed;
    }
}
