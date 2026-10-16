<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;

/**
 * Multiple Business Locations & Branches Settings Handler
 *
 * Manages physical company branches, addresses, postal codes, and primary location
 * designation. Enforces tier limits on maximum permitted branch locations (max_locations).
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Enforces tier max branch quota via get_tier_limits()
 * - Ensures exactly one primary branch exists per company
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists company_locations
 * - get_tier_limits(): Retrieves plan-specific branch limit
 */
class SettingsLocationsHandler extends SettingsHandlerBase
{
    /**
     * Handles adding, editing, and deleting company branch locations.
     *
     * Processes 'add_location', 'update_location', and 'delete_location' actions.
     * Reassigns primary branch flag if deleted location was marked primary.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('action')) {
            if (request()->post('action') === 'add_location' || request()->post('action') === 'update_location') {
                $loc_name = trim(request()->post('loc_name') ?? '');
                $loc_address = trim(request()->post('loc_address') ?? '');
                $loc_city = trim(request()->post('loc_city') ?? '');
                $loc_zip = trim(request()->post('loc_zip') ?? '');
                $is_primary = request()->hasPost('is_primary') ? 1 : 0;
                $loc_id = !empty(request()->post('location_id')) ? (int) request()->post('location_id') : null;

                if ($loc_name === '') {
                    http_response_code(400);
                    $error_msg = "Názov pobočky je povinný.";
                } else {
                    $db = Database::getInstance();
                    if ($is_primary) {
                        $db->execute("UPDATE company_locations SET is_primary = 0 WHERE company_id = ?", [$company_id]);
                    } elseif (!$loc_id) {
                        $existing = $db->fetchValue("SELECT id FROM company_locations WHERE company_id = ?", [$company_id]);
                        if (!$existing) {
                            $is_primary = 1;
                        }
                    }

                    if ($loc_id && request()->post('action') === 'update_location') {
                        if ($db->execute(
                            "UPDATE company_locations SET name=?, address=?, city=?, zip=?, is_primary=? WHERE id=? AND company_id=?",
                            [$loc_name, $loc_address, $loc_city, $loc_zip, $is_primary, $loc_id, $company_id]
                        )) {
                            $success_msg = "Pobočka bola upravená.";
                            $reload_needed = true;
                        } else {
                            http_response_code(500);
                            $error_msg = "Chyba pri úprave pobočky.";
                        }
                    } elseif (request()->post('action') === 'add_location') {
                        $tier_limits = get_tier_limits($plan);
                        $max_locations = $tier_limits['max_locations'] ?? 1;
                        $current_count = (int) $db->fetchValue("SELECT COUNT(*) FROM company_locations WHERE company_id = ?", [$company_id]);

                        if ($max_locations !== -1 && $current_count >= $max_locations) {
                            http_response_code(400);
                            $error_msg = "Dosiahli ste maximálny limit počtu pobočiek ($max_locations) pre váš plán.";
                        } else {
                            if ($db->execute(
                                "INSERT INTO company_locations (company_id, name, address, city, zip, is_primary) VALUES (?, ?, ?, ?, ?, ?)",
                                [$company_id, $loc_name, $loc_address, $loc_city, $loc_zip, $is_primary]
                            )) {
                                $success_msg = "Pobočka bola pridaná.";
                                $reload_needed = true;
                            } else {
                                http_response_code(500);
                                $error_msg = "Chyba pri pridávaní pobočky.";
                            }
                        }
                    }
                }
            }

            if (request()->post('action') === 'delete_location' && !empty(request()->post('location_id'))) {
                $loc_id = (int) request()->post('location_id');
                $db = Database::getInstance();
                $is_prim = $db->fetchValue("SELECT is_primary FROM company_locations WHERE id=? AND company_id=?", [$loc_id, $company_id]);

                if ($db->execute("DELETE FROM company_locations WHERE id=? AND company_id=?", [$loc_id, $company_id])) {
                    if ($is_prim) {
                        $first_rem = $db->fetchValue("SELECT id FROM company_locations WHERE company_id=? ORDER BY id ASC LIMIT 1", [$company_id]);
                        if ($first_rem) {
                            $db->execute("UPDATE company_locations SET is_primary=1 WHERE id=?", [$first_rem]);
                        }
                    }
                    $success_msg = "Pobočka bola odstránená.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri odstraňovaní pobočky.";
                }
            }
        }

        return $reload_needed;
    }
}
