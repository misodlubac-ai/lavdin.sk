<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;
use Exception;

/**
 * Featured Showcase Services Settings Handler
 *
 * Manages highlighted hero showcase cards, custom promotional titles, banner images,
 * and featured service spotlights displayed on the merchant's public website.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Governed by 'custom_branding' permission gate in context
 * - Validates service existence within the company before linkage
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists company_showcase_services
 * - upload_company_media(): Uploads showcase promotional banner images
 */
class SettingsShowcaseHandler extends SettingsHandlerBase
{
    /**
     * Handles adding and deleting featured showcase banners.
     *
     * Processes 'add_showcase' and 'delete_showcase' POST requests.
     *
     * @param string|null $success_msg Pass-by-reference output success message
     * @param string|null $error_msg Pass-by-reference output error message
     * @return bool True if reload is needed, false otherwise
     */
    public function handle(?string &$success_msg, ?string &$error_msg): bool
    {
        extract($this->context, EXTR_SKIP);
        $reload_needed = false;

        if (request()->hasPost('add_showcase')) {
            $img_url = request()->post('sc_image_url') ?? '';
            if (isset($_FILES['sc_image_file']) && $_FILES['sc_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_res = upload_company_media($company_id, $_FILES['sc_image_file'], 'showcase');
                if ($upload_res) {
                    $img_url = $upload_res;
                }
            }

            if (!empty(request()->post('sc_title')) || !empty($img_url)) {
                $sc_service_id = !empty(request()->post('sc_service_id')) ? (int) request()->post('sc_service_id') : null;
                if ($sc_service_id) {
                    $valid_svc = Database::getInstance()->fetchValue("SELECT id FROM services WHERE id = ? AND company_id = ?", [$sc_service_id, $company_id]);
                    if (!$valid_svc) {
                        $sc_service_id = null;
                    }
                }
                $is_top = request()->hasPost('sc_is_top') ? 1 : 0;
                $sort_order = (int) (request()->post('sc_sort_order') ?? 0);
                try {
                    Database::getInstance()->execute(
                        "INSERT INTO company_showcase_services (company_id, service_id, title, subtitle, description, image_url, is_top, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                        [$company_id, $sc_service_id, request()->post('sc_title'), request()->post('sc_subtitle'), request()->post('sc_description'), $img_url, $is_top, $sort_order]
                    );
                    $success_msg = "Showcase pridaný.";
                } catch (\App\Core\Exceptions\HttpResponseException $e) {
                    throw $e;
                } catch (Exception $e) {
                    $error_msg = "Chyba pri pridávaní showcase: " . $e->getMessage();
                }
            }
        }

        if (request()->hasPost('delete_showcase')) {
            if (Database::getInstance()->execute("DELETE FROM company_showcase_services WHERE id=? AND company_id=?", [request()->post('delete_showcase'), $company_id])) {
                $success_msg = "Showcase odstránený.";
            }
        }

        return $reload_needed;
    }
}
