<?php

namespace App\Controllers\Admin\SettingsHandlers;

use App\Models\Company;
use App\Core\Classes\Database;

use function in_array;

/**
 * Custom Website Sections Settings Handler
 *
 * Processes CRUD mutations for tenant custom website sections, allowing merchants
 * to add, update, delete, reorder, or toggle active status of dynamic content blocks
 * on their public landing storefront.
 *
 * Architectural Role: Modular settings section handler
 * Upstream Callers:
 * - App\Controllers\Admin\AdminSettingsPostHandlerController: Invoked during settings POST processing
 *
 * Authorization & Security:
 * - Governed by 'custom_branding' permission gate in context
 * - Enforces content validation: active sections must contain non-empty title or body
 *
 * Downstream Dependencies:
 * - App\Models\Company: CRUD operations for company custom sections
 * - App\Core\Classes\Database: Queries and reorders custom sections
 */
class SettingsCustomSectionsHandler extends SettingsHandlerBase
{
    /**
     * Handles custom sections creation, modification, deletion, and reordering.
     *
     * Inspects $_POST 'action' parameter for actions:
     * - 'add_custom_section': Validates and creates a new section
     * - 'update_custom_section': Updates title, content, sort order, and active state
     * - 'delete_custom_section': Deletes section record
     * - 'reorder_custom_sections': Updates display order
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
            if (request()->post('action') === 'add_custom_section') {
                $section_data = [
                    'title' => trim((string) (request()->post('section_title') ?? '')),
                    'content' => trim((string) (request()->post('section_content') ?? '')),
                    'is_active' => request()->hasPost('section_is_active') ? 1 : 0,
                    'sort_order' => (int) (request()->post('section_sort_order') ?? 0),
                ];
                // UPDATE 2 [CUSTOM-001]: an active section needs actual content; inactive empty sections may remain drafts.
                if ($section_data['is_active'] && $section_data['title'] === '' && $section_data['content'] === '') {
                    http_response_code(422);
                    $error_msg = 'Aktívna sekcia nemôže byť úplne prázdna.';
                    return false;
                }
                $res = $GLOBALS["app"]->get(Company::class)->addCustomSection($company_id, $section_data);
                if ($res) {
                    $success_msg = "Sekcia pridaná.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri pridávaní sekcie.";
                }
            }

            if (request()->post('action') === 'update_custom_section' && request()->hasPost('section_id')) {
                $section_id = (int) request()->post('section_id');
                $section_data = [
                    'title' => trim((string) (request()->post('section_title') ?? '')),
                    'content' => trim((string) (request()->post('section_content') ?? '')),
                    'is_active' => request()->hasPost('section_is_active') ? 1 : 0,
                    'sort_order' => (int) (request()->post('section_sort_order') ?? 0),
                ];
                // UPDATE 2 [CUSTOM-001]: keep the same validation on edit as on create.
                if ($section_data['is_active'] && $section_data['title'] === '' && $section_data['content'] === '') {
                    http_response_code(422);
                    $error_msg = 'Aktívna sekcia nemôže byť úplne prázdna.';
                    return false;
                }
                $res = $GLOBALS["app"]->get(Company::class)->updateCustomSection($section_id, $company_id, $section_data);
                if ($res) {
                    $success_msg = "Sekcia upravená.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri úprave sekcie.";
                }
            }

            if (request()->post('action') === 'update_custom_section_field' && request()->hasPost('section_id') && request()->hasPost('field') && request()->hasPost('value')) {
                $section_id = (int) request()->post('section_id');
                $field = request()->post('field');
                $value = request()->post('value');

                if (in_array($field, ['title', 'content'])) {
                    $res = Database::getInstance()->execute("UPDATE company_custom_sections SET `$field` = ? WHERE id = ? AND company_id = ?", [$value, $section_id, $company_id]);
                    if ($res) {
                        $success_msg = "Sekcia bola aktualizovaná.";
                    } else {
                        http_response_code(500);
                        $error_msg = "Chyba pri aktualizácii sekcie.";
                    }
                } else {
                    http_response_code(400);
                    $error_msg = "Neplatné pole pre aktualizáciu.";
                }
            }

            if (request()->post('action') === 'delete_custom_section' && request()->hasPost('section_id')) {
                $section_id = (int) request()->post('section_id');
                $res = $GLOBALS["app"]->get(Company::class)->deleteCustomSection($section_id, $company_id);
                if ($res) {
                    $success_msg = "Sekcia odstránená.";
                    $reload_needed = true;
                } else {
                    http_response_code(500);
                    $error_msg = "Chyba pri odstraňovaní sekcie.";
                }
            }
        }

        return $reload_needed;
    }
}
