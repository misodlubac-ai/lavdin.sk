<?php

namespace App\Controllers\Superadmin;

use App\Core\Classes\View;

/**
 * Superadmin live tenant theme preview controller.
 *
 * Simulates and renders customized tenant storefront themes using temporary
 * in-memory configuration and base64 uploaded media without modifying database state.
 *
 * HTTP Endpoints:
 * - POST /superadmin/tenant_preview
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 *
 * Dependencies:
 * - TenantDataProvider (theme schema fallback data)
 * - JsLoader & View::renderPage()
 */
class SuperadminTenantPreviewController
{
    /**
     * Renders simulated tenant theme with dynamically passed POST configurations.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/tenant-preview';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;


        // Auth Check
        if (!isset($_SESSION['user_id']) || ($role ?? false) !== 'superadmin') {
            header("location: /login");
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            die('Preview requires POST data.');
        }

        // Define constants expected by themes

        $is_preview = true;
        $company_id = 0; // Trigger fallback logic but override with our custom data

        $address = trim(request()->post('new_company_street') ?? '') . ', ' . trim(request()->post('new_company_city') ?? '');
        if (trim($address) === ',') {
            $address = 'Hlavná ulica 1, Mesto';
        }

        // Mock company data based on POST
        $company = [
            'name' => trim(request()->post('new_company_name') ?? '') ?: 'Názov firmy',
            'contact_email' => trim(request()->post('new_company_email') ?? '') ?: 'kontakt@firma.sk',
            'contact_phone' => trim(request()->post('new_company_phone') ?? '') ?: '+421 900 000 000',
            'contact_address' => $address,

            'theme_layout' => trim(request()->post('theme_layout') ?? 'theme_compact.php'),
            'primary_color' => trim(request()->post('primary_color') ?? '#2563eb'),
            'secondary_color' => trim(request()->post('secondary_color') ?? '#10b981'),

            'hero_title' => trim(request()->post('hero_title') ?? '') ?: 'Vitajte v našom salóne',
            'hero_description' => trim(request()->post('hero_description') ?? '') ?: 'Toto je živý náhľad vašej prevádzky.',
            'about_title' => trim(request()->post('about_title') ?? '') ?: 'Kto sme',
            'about_text' => trim(request()->post('about_text') ?? '') ?: 'Zatiaľ nebol zadaný žiadny text o firme.',

            // Default placeholder structures to make preview look good
            'services' => [],
            'hero_rating' => 5.0,
            'hero_reviews_count' => 0
        ];

        // Handle temporary file uploads for the live preview (convert to inline base64 data URIs)
        $preview_image_keys = ['about_logo', 'banner_image', 'about_image_primary', 'about_image_secondary', 'auth_visual_bg'];
        foreach ($preview_image_keys as $key) {
            if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                $tmp = $_FILES[$key]['tmp_name'];
                $type = mime_content_type($tmp) ?: $_FILES[$key]['type'];
                if (strpos($type, 'image/') === 0) {
                    $base64 = base64_encode(file_get_contents($tmp));
                    $company[$key] = 'data:' . $type . ';base64,' . $base64;
                }
            }
        }

        require_once dirname(__DIR__, 2) . '/Core/Classes/TenantDataProvider.php';
        $tenantData = \App\Core\Classes\TenantDataProvider::getTenantData(0, true);

        $company = array_merge($tenantData['company'] ?? [], $company);
        $tenantData['company'] = $company;

        $viewData = [...get_defined_vars(), ...$tenantData];

        // Ensure active_theme is set based on the theme_layout for the preview
        $theme_layout = $company['theme_layout'] ?? 'theme_compact.php';
        if ($theme_layout === 'theme_elegant.php') {
            $viewData['active_theme'] = 'elegant';
        } elseif ($theme_layout === 'theme_compact.php') {
            $viewData['active_theme'] = 'compact';
        } else {
            $viewData['active_theme'] = 'unified';
        }

        $theme_file = 'theme_master.php';

        // Render the selected theme
        \App\Core\Classes\JsLoader::addScript('tenant_theme_master.js');
        \App\Core\Classes\JsLoader::addScript('tenant_gallery.js');
        \App\Core\Classes\JsLoader::addScript('knowledges.js');
        \App\Core\Classes\JsLoader::addScript('products.js');
        \App\Core\Classes\JsLoader::addScript('company_event_modal.js');

        View::renderPage('tenant/' . $theme_file, $viewData);
    }
}
