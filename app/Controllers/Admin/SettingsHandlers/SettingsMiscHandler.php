<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;

/**
 * Miscellaneous Settings & Review Moderation Handler
 *
 * Handles auxiliary administrative tasks in settings, specifically the deletion
 * and moderation of customer reviews for the tenant company.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Scoped strictly to company_id to prevent deleting reviews of other tenants
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Executes review deletion on company_reviews
 */
class SettingsMiscHandler extends SettingsHandlerBase
{
    /**
     * Handles miscellaneous actions such as customer review deletion.
     *
     * Processes 'delete_review_id' POST parameter.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('delete_review_id')) {
            $rev_id = (int) request()->post('delete_review_id');
            if (Database::getInstance()->execute("DELETE FROM company_reviews WHERE id = ? AND company_id = ?", [$rev_id, $company_id])) {
                $success_msg = "Hodnotenie bolo odstránené.";
            }
        }

        return $reload_needed;
    }
}
