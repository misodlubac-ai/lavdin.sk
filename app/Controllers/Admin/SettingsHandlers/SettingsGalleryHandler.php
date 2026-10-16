<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Core\Classes\Database;

/**
 * Photo Gallery & Categories Settings Handler
 *
 * Manages photo gallery uploads, photo removals, category taxonomy management,
 * and photo reassignments. Enforces plan tier quotas on maximum stored gallery images.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Governed by 'custom_branding' permission gate in context
 * - Enforces tier max gallery image limit (max_gallery_images)
 * - Sanitizes category associations to avoid cross-tenant category pollution
 *
 * Downstream Dependencies:
 * - App\Core\Classes\Database: Queries and persists company_gallery and gallery_categories
 * - upload_company_media(): Processes uploaded media files
 * - get_tier_limits(): Resolves gallery storage ceilings
 */
class SettingsGalleryHandler extends SettingsHandlerBase
{
    /**
     * Handles gallery media upload, deletion, and categorization actions.
     *
     * Processes 'upload_gallery', 'delete_gallery', 'add_gallery_category',
     * 'delete_gallery_category', and 'update_gallery_photo_category' POST requests.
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
            if (request()->post('action') === 'upload_gallery') {
                if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {

                    $tier_limits = get_tier_limits($plan);
                    $max_images = $tier_limits['max_gallery_images'] ?? -1;
                    $current_count = (int) Database::getInstance()->fetchValue("SELECT COUNT(*) FROM company_gallery WHERE company_id = ?", [$company_id]);

                    $files = $_FILES['gallery_images'];
                    $uploaded_count = 0;

                    $allowed_to_upload = $max_images === -1 ? count($files['name']) : max(0, $max_images - $current_count);

                    if ($max_images !== -1 && $allowed_to_upload <= 0) {
                        http_response_code(400);
                        $error_msg = "Dosiahli ste maximálny limit počtu obrázkov v galérii ($max_images) pre váš plán.";
                        return false;
                    }

                    $gallery_cat_id = !empty(request()->post('gallery_category_id')) ? (int) request()->post('gallery_category_id') : null;
                    if ($gallery_cat_id) {
                        $valid_cat = Database::getInstance()->fetchValue("SELECT id FROM gallery_categories WHERE id = ? AND company_id = ?", [$gallery_cat_id, $company_id]);
                        if (!$valid_cat) {
                            $gallery_cat_id = null;
                        }
                    }
                    foreach ($files['name'] as $i => $name) {
                        if ($uploaded_count >= $allowed_to_upload) {
                            break; // Stop if limit reached during loop
                        }
                        if ($files['error'][$i] === UPLOAD_ERR_OK) {
                            $file = [
                                'name' => $files['name'][$i],
                                'type' => $files['type'][$i],
                                'tmp_name' => $files['tmp_name'][$i],
                                'error' => $files['error'][$i],
                                'size' => $files['size'][$i]
                            ];
                            $upload_result = upload_company_media($company_id, $file, 'gallery');
                            if ($upload_result) {
                                Database::getInstance()->execute("INSERT INTO company_gallery (company_id, image_path, category_id) VALUES (?, ?, ?)", [$company_id, $upload_result, $gallery_cat_id]);
                                $uploaded_count++;
                            }
                        }
                    }
                    if ($uploaded_count > 0) {
                        $success_msg = "Úspešne nahraných $uploaded_count obrázkov.";
                        $reload_needed = true;
                    } else {
                        http_response_code(400);
                        $error_msg = "Nepodarilo sa nahrať žiadne obrázky.";
                    }
                }
            }

            if (request()->post('action') === 'delete_gallery' && request()->hasPost('gallery_id')) {
                $gallery_id = (int) request()->post('gallery_id');
                if (Database::getInstance()->execute("DELETE FROM company_gallery WHERE id = ? AND company_id = ?", [$gallery_id, $company_id])) {
                    $success_msg = "Obrázok bol odstránený z galérie.";
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri odstraňovaní obrázka.";
                }
            }

            if (request()->post('action') === 'add_gallery_category') {
                $cat_name = trim(request()->post('gallery_cat_name') ?? '');
                if (!empty($cat_name)) {
                    $existing = Database::getInstance()->fetchValue("SELECT id FROM gallery_categories WHERE company_id = ? AND name = ?", [$company_id, $cat_name]);
                    if ($existing) {
                        http_response_code(400);
                        $error_msg = "Kategória s týmto názvom už existuje.";
                    } else {
                        if (Database::getInstance()->execute("INSERT INTO gallery_categories (company_id, name) VALUES (?, ?)", [$company_id, $cat_name])) {
                            $success_msg = "Kategória galérie pridaná.";
                            $reload_needed = true;
                        } else {
                            http_response_code(500);
                            $error_msg = "Chyba pri pridávaní kategórie.";
                        }
                    }
                } else {
                    http_response_code(400);
                    $error_msg = "Zadajte názov kategórie.";
                }
            }

            if (request()->post('action') === 'delete_gallery_category' && request()->hasPost('gallery_cat_id')) {
                $cat_id = (int) request()->post('gallery_cat_id');
                // Move photos from this category to uncategorized before deleting
                Database::getInstance()->execute("UPDATE company_gallery SET category_id = NULL WHERE category_id = ? AND company_id = ?", [$cat_id, $company_id]);
                if (Database::getInstance()->execute("DELETE FROM gallery_categories WHERE id = ? AND company_id = ?", [$cat_id, $company_id])) {
                    $success_msg = "Kategória galérie odstránená.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri odstraňovaní kategórie.";
                }
            }

            if (request()->post('action') === 'update_gallery_photo_category' && request()->hasPost('gallery_id')) {
                $photo_id = (int) request()->post('gallery_id');
                $new_cat_id = !empty(request()->post('new_category_id')) ? (int) request()->post('new_category_id') : null;
                if ($new_cat_id) {
                    $valid_cat = Database::getInstance()->fetchValue("SELECT id FROM gallery_categories WHERE id = ? AND company_id = ?", [$new_cat_id, $company_id]);
                    if (!$valid_cat) {
                        $new_cat_id = null;
                    }
                }
                if (Database::getInstance()->execute("UPDATE company_gallery SET category_id = ? WHERE id = ? AND company_id = ?", [$new_cat_id, $photo_id, $company_id])) {
                    $success_msg = "Kategória fotografie aktualizovaná.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri aktualizácii kategórie.";
                }
            }
        }

        return $reload_needed;
    }
}
