<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;
use Exception;

/**
 * Business Opening & Working Hours Settings Handler
 *
 * Persists daily opening and closing operating hours, closed-day flags, and mid-day
 * lunch breaks across each day of the week (Monday through Sunday) for the tenant.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Scoped strictly to company_id in context
 * - Uses UPSERT query (ON DUPLICATE KEY UPDATE) to safely maintain opening_hours records
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and upserts opening_hours table
 */
class SettingsHoursHandler extends SettingsHandlerBase
{
    /**
     * Handles updating weekly business hours and breaks.
     *
     * Iterates over submitted days, parses start/close hours, open/closed booleans,
     * and optional break intervals, upserting into the opening_hours table.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('hours')) {
            $all_ok = true;
            foreach (request()->post('hours') as $day => $data) {
                $is_open = isset($data['open']) ? 1 : 0;
                $start = $data['start'] ?? '09:00';
                $end = $data['end'] ?? '17:00';

                // Only update break if the key actually exists in the payload (prevents truncation bugs)
                $break_start = isset($data['break_start']) ? (!empty($data['break_start']) ? $data['break_start'] : null) : ($hours_data[$day]['break_start'] ?? null);
                $break_end = isset($data['break_end']) ? (!empty($data['break_end']) ? $data['break_end'] : null) : ($hours_data[$day]['break_end'] ?? null);

                $is_closed = $is_open ? 0 : 1;
                try {
                    Database::getInstance()->execute(
                        "INSERT INTO opening_hours (company_id, day_of_week, open_time, close_time, is_closed, break_start, break_end) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE open_time = ?, close_time = ?, is_closed = ?, break_start = ?, break_end = ?",
                        [$company_id, $day, $start, $end, $is_closed, $break_start, $break_end, $start, $end, $is_closed, $break_start, $break_end]
                    );
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (Exception $e) {
                    $all_ok = false;
                }
            }

            if ($all_ok) {
                if (request()->hasPost('update_hours') || request()->has('view') && request()->get('view') === 'hours') {
                    $success_msg = 'Otváracie hodiny boli uložené.';
                }
            } else {
                $error_msg = 'Niektoré otváracie hodiny sa nepodarilo uložiť.';
            }
        }

        return $reload_needed;
    }
}
