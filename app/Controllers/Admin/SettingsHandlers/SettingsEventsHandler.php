<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;
use Exception;
use Throwable;

/**
 * Special Events & Workshops Settings Handler
 *
 * Processes creation, capacity updates, and deletion of scheduled promotional events,
 * group workshops, and company announcements.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Validates date interval constraints: event end datetime must be later than start datetime
 * - Enforces company isolation on event deletions and capacity updates
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists company_events records
 * - upload_company_media(): Uploads promotional banner image
 * - lavdin_datetime_parse(): Normalizes input dates
 */
class SettingsEventsHandler extends SettingsHandlerBase
{
    /**
     * Handles event creation, capacity modification, and event deletion.
     *
     * Processes 'add_event', 'delete_event', and 'update_event_cap' POST requests.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('add_event')) {
            try {
                $event_title = trim(request()->post('event_title') ?? '');
                $event_desc = trim(request()->post('event_description') ?? '');
                $event_start_raw = request()->post('event_start') ?? '';
                $event_end_raw = request()->post('event_end') ?? '';

                $event_start = lavdin_datetime_parse($event_start_raw);
                $event_end = lavdin_datetime_parse($event_end_raw);
                // UPDATE 2 [EVENT-001]: reject an invalid interval server-side instead of storing end <= start.
                if ($event_start && $event_end && strtotime($event_end) <= strtotime($event_start)) {
                    http_response_code(422);
                    $error_msg = 'Koniec udalosti musí byť neskôr ako začiatok.';
                    return false;
                }
                $event_image = '';

                if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === UPLOAD_ERR_OK) {
                    $upload_res = upload_company_media($company_id, $_FILES['event_image'], 'events');
                    if ($upload_res) {
                        $event_image = $upload_res;
                    }
                }

                if (!empty($event_title) && !empty($event_start) && !empty($event_end)) {
                    $allow_res = request()->hasPost('event_allow_reservations') ? 1 : 0;
                    $max_cap = (int) (request()->post('event_max_capacity') ?? 0);

                    $is_active = 1;
                    try {
                        Database::getInstance()->execute(
                            "INSERT INTO company_events (company_id, title, description, image_path, start_date, end_date, allow_reservations, max_capacity, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                            [$company_id, $event_title, $event_desc, $event_image, $event_start, $event_end, $allow_res, $max_cap, $is_active]
                        );
                        $success_msg = "Udalosť úspešne pridaná.";
                    } catch (\App\Core\Exceptions\HttpResponseException $e) {
                        throw $e;
                    } catch (Exception $e) {
                        throw $e;
                    }
                } else {
                    http_response_code(400);
                    $error_msg = "Vyplňte názov a platný dátum začiatku a konca.";
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error_msg = "Chyba pri ukladaní udalosti: " . $e->getMessage();
            }
        }

        if (request()->hasPost('delete_event')) {
            try {
                $ev_id = (int) request()->post('delete_event');
                if (Database::getInstance()->execute("DELETE FROM company_events WHERE id = ? AND company_id = ?", [$ev_id, $company_id])) {
                    $success_msg = "Udalosť vymazaná.";
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error_msg = "Chyba pri mazaní udalosti: " . $e->getMessage();
            }
        }

        if (request()->hasPost('update_event_cap')) {
            try {
                $ev_id = (int) request()->post('update_event_cap');
                $new_cap = (int) (request()->getPostArray()['event_cap'][$ev_id] ?? 0);
                if (Database::getInstance()->execute("UPDATE company_events SET max_capacity = ? WHERE id = ? AND company_id = ?", [$new_cap, $ev_id, $company_id])) {
                    $success_msg = "Kapacita udalosti bola aktualizovaná.";
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                $error_msg = "Chyba pri aktualizácii kapacity: " . $e->getMessage();
            }
        }

        return $reload_needed;
    }
}
