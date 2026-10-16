<?php

namespace App\Controllers\Superadmin;

use Exception;
use App\Models\Media;
use App\Models\Company;
use App\Core\Classes\View;
use App\Core\Classes\Database;

use function in_array;
use function intval;

/**
 * Superadmin company profile editing controller.
 *
 * Allows platform superadministrators to inspect and directly modify tenant
 * company profile details, addresses, contacts, social links, and logos.
 *
 * HTTP Endpoints:
 * - ANY /superadmin/company_edit
 *
 * Authorization:
 * - Requires authenticated session with 'superadmin' role.
 * - POST action updates verify CSRF token.
 *
 * Dependencies:
 * - Company model (profile fetch and update operations)
 * - Media model (logo file upload handling)
 * - Database (PDO wrapper)
 * - View::renderPage()
 */
class SuperadminCompanyEditController
{
    /**
     * Renders company editing interface and processes profile update form submissions.
     *
     * @return void
     */
    public function index()
    {
        extract($GLOBALS, EXTR_SKIP);
        $current_page = 'superadmin/company-edit';

        global $user_id, $role, $is_admin, $is_superadmin, $is_logged_in, $is_c_admin, $is_employee;


        if (!isset($_SESSION['user_id']) || $role !== 'superadmin') {
            header('Location: /login');
            exit;
        }
        $company_id = intval(request()->get('id') ?? 0);
        $companyService = new Company(Database::getInstance());
        $company = $companyService->getProfileData($company_id);


        $success_msg = '';
        $error_msg = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(request()->post('action')) && request()->post('action') === 'update_profile') {
            try {
                if (!verify_csrf_token(request()->post('csrf_token') ?? '')) {
                    $error_msg = 'Neplatný bezpečnostný token.';
                } else {
                    $update = [
                        'name' => request()->post('name') ?? $company['name'],
                        'category' => in_array(request()->post('category') ?? '', get_all_categories()) ? request()->post('category') : '',
                        'about_text' => request()->post('description') ?? '',
                        'city' => request()->post('city') ?? '',
                        'street' => request()->post('address') ?? '',
                        'phone' => request()->post('phone') ?? '',
                        'email' => request()->post('v_email') ?? '',
                        'social_web' => request()->post('website') ?? '',
                        'social_facebook' => request()->post('social_facebook') ?? '',
                        'social_instagram' => request()->post('social_instagram') ?? '',
                    ];
                    // Logo upload
                    if (!empty($_FILES['logo']['name'])) {
                        $uploaded = Media::upload($_FILES['logo'], "uploads/companies/$company_id", ['allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp'], 'max_size' => 3 * 1024 * 1024]);
                        if ($uploaded) {
                            $update['about_logo'] = $uploaded;
                        }
                    }
                    $companyService->updateProfile($company_id, $update);
                    $company = $companyService->getProfileData($company_id);
                    $success_msg = 'Profil bol úspešne aktualizovaný.';
                }
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (\Throwable $e) {
                error_log("company_edit POST Handler Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
                error_log($e->getTraceAsString());
                $error_msg = 'Vyskytla sa interná chyba pri ukladaní nastavení.';
            }
        }

        $page_title = 'Úprava firmy - Lavdin Superadmin';
        $has_dashboard_layout = true;
        $csrf = generate_csrf_token();
        View::renderPage('Superadmin/company-edit', get_defined_vars());
    }
}
