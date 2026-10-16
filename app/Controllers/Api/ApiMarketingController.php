<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\Marketing;
use App\Services\SuperAdmin\SuperAdminMail;
use App\Core\Classes\Database;
use Exception;
use Throwable;

use function defined;
use function in_array;
use function intval;
use function is_array;
use function strlen;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * Controller handling company marketing settings, campaign tracking, and newsletter subscriptions.
 */
class ApiMarketingController extends \App\Core\Classes\BaseController
{
    /**
     * Summary of resolveCompanyId
     * @return int|null
     */
    private function resolveCompanyId(): ?int
    {
        $role = $_SESSION['role'] ?? '';
        $user_id = (int) ($_SESSION['user_id'] ?? 0);

        // 1. If superadmin, check explicit impersonation or session
        if ($role === 'superadmin') {
            $company_id = (int) (request()->get('company_id') ?? request()->post('company_id') ?? $_SESSION['company_id'] ?? 0);
            return $company_id ?: null;
        }

        // 2. Regular users: get from session first
        $company_id = (int) ($_SESSION['company_id'] ?? 0);
        if ($company_id) {
            return $company_id;
        }

        // 3. Fallback: try users table
        $db = Database::getInstance();
        $user_company = (int) $db->fetchValue("SELECT company_id FROM users WHERE id = ?", [$user_id]);
        if ($user_company) {
            return $user_company;
        }

        // 4. Fallback: try legacy owner query
        if ($role === 'company_admin') {
            $companyData = $db->fetchRow("SELECT id FROM companies WHERE owner_id = ?", [$user_id]);
            if ($companyData) {
                return (int) $companyData['id'];
            }
        }

        // 5. Fallback: employees/other relations
        $company = $db->fetchRow(
            "SELECT c.id FROM companies c JOIN users u ON u.id = ? 
            WHERE u.company_id = c.id OR c.email = u.email OR c.id = (
            SELECT company_id FROM employees WHERE user_id = ? 
            LIMIT 1) LIMIT 1",
            [$user_id, $user_id]
        );

        return $company ? (int) $company['id'] : null;
    }

    /**
     * Retrieves marketing configuration and automation settings for company.
     *
     * @return void
     */
    public function settings(): void
    {
        $this->requireMethod('GET');
        $this->requirePermission('view_marketing');

        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], 'Unauthorized', 403);
        }

        $company_id = $this->resolveCompanyId();

        if (!$company_id) {
            if ($role === 'superadmin') {
                $this->jsonResponse(true, ['settings' => null]);
            }
            $this->jsonResponse(false, [], 'Company not found', 404);
        }

        try {
            $settings = Marketing::getSettings($company_id);
            $this->jsonResponse(true, ['settings' => $settings]);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log("Failed to fetch marketing settings: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error', 500);
        }
    }

    /**
     * Retrieves email marketing dispatch statistics and campaign performance metrics.
     *
     * @return void
     */
    public function stats(): void
    {
        $this->requireMethod('GET');
        $this->requireAuth();

        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], 'Unauthorized', 403);
        }

        $company_id = $this->resolveCompanyId();

        if (!$company_id) {
            if ($role === 'superadmin') {
                $this->jsonResponse(true, [
                    'summary' => [],
                    'total_sent' => 0,
                    'monthly' => [],
                    'recent' => []
                ]);
            }
            $this->jsonResponse(false, [], 'Company not found', 404);
        }

        try {
            $stats = Marketing::getStats($company_id);
            $this->jsonResponse(true, $stats);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log("Failed to fetch marketing stats: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error', 500);
        }
    }

    /**
     * Updates marketing automation and notification settings for company.
     *
     * @return void
     */
    public function updateSettings(): void
    {
        $this->requireMethod('POST');
        $this->requirePermission('view_marketing');
        $this->requireCsrf();

        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], 'Unauthorized', 403);
        }

        $company_id = $this->resolveCompanyId();

        if (!$company_id) {
            $this->jsonResponse(false, [], 'Company not found', 404);
        }

        try {
            Marketing::updateSettings($company_id, request()->getPostArray());
            $this->jsonResponse(true, []);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log("Failed to update marketing settings: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error', 500);
        }
    }

    /**
     * Updates global marketing automation defaults across all companies (superadmin).
     *
     * @return void
     */
    public function updateGlobalSettings(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->requireCsrf();
        $this->requireRole('superadmin');

        $fields = [
            'json_campaign_enabled' => filter_var(request()->post('json_campaign_enabled') ?? 1, FILTER_VALIDATE_INT) ? 1 : 0,
            'json_campaign_batch_size' => max(1, min(500, intval(request()->post('json_campaign_batch_size') ?? 10))),
            'json_campaign_body' => trim(request()->post('json_campaign_body') ?? ''),
            'reminder_enabled' => filter_var(request()->post('reminder_enabled') ?? 1, FILTER_VALIDATE_INT) ? 1 : 0,
            'reminder_hours_before' => max(1, min(168, intval(request()->post('reminder_hours_before') ?? 24))),
            'followup_enabled' => filter_var(request()->post('followup_enabled') ?? 1, FILTER_VALIDATE_INT) ? 1 : 0,
            'followup_hours_after' => max(1, min(168, intval(request()->post('followup_hours_after') ?? 24))),
            'winback_enabled' => filter_var(request()->post('winback_enabled') ?? 0, FILTER_VALIDATE_INT) ? 1 : 0,
            'winback_days_threshold' => max(7, min(365, intval(request()->post('winback_days_threshold') ?? 60))),
            'birthday_enabled' => filter_var(request()->post('birthday_enabled') ?? 0, FILTER_VALIDATE_INT) ? 1 : 0,
        ];

        try {
            Marketing::updateGlobalSettings($fields);
            $this->jsonResponse(true, []);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("update_marketing_global_settings error: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Updates bulk email campaign configurations and email templates.
     *
     * @return void
     */
    public function updateCampaign(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->requireCsrf();
        $this->requireRole('superadmin');

        $is_active = request()->hasPost('is_active') && request()->post('is_active') === '1' ? 1 : 0;
        $batch_size = request()->hasPost('batch_size') ? max(1, intval(request()->post('batch_size'))) : 10;
        $current_json_file = request()->post('current_json_file') ?? '';
        $custom_email_body = request()->post('custom_email_body') ?? '';

        try {
            Marketing::updateCampaignSettings($is_active, $batch_size, $current_json_file, $custom_email_body);
            $this->jsonResponse(true, []);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log("Failed to update campaign settings: " . $e->getMessage());
            $this->jsonResponse(false, [], 'Database error', 500);
        }
    }

    /**
     * Triggers asynchronous background execution of the email campaign worker.
     *
     * @return void
     */
    public function runCampaign(): void
    {
        $this->requireMethod('POST');
        $this->requireAuth();
        $this->requireCsrf();
        $this->requireRole('superadmin');

        $script_path = dirname(__DIR__, 2) . '/Cron/cron_email_campaign.php';

        if (!file_exists($script_path)) {
            $this->jsonResponse(false, [], 'Cron skript nebol nájdený.', 404);
        }

        $output = [];
        $return_var = 0;
        exec("php " . escapeshellarg($script_path) . " 2>&1", $output, $return_var);

        $log = implode("\n", $output);

        $this->jsonResponse(true, [
            'log' => $log,
            'return_code' => $return_var
        ]);
    }

    /**
     * Ingests email open tracking pixel and returns brand tracking asset.
     *
     * @return void
     */
    public function trackEmail(): void
    {
        $this->requireMethod('GET');

        $hash = request()->get('hash') ?? '';

        if (!empty($hash) && preg_match('/^[a-f0-9]{32}$/i', $hash)) {
            try {
                SuperAdminMail::markOpened($hash);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Exception $e) {
                error_log("Tracking pixel error: " . $e->getMessage());
            }
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        $pixel = '';
        $contentType = 'image/gif';

        $site_logo = get_option('site_logo');
        if (!$site_logo) {
            $site_logo = 'assets/images/brand/lavdin.webp';
        }

        $path = ltrim($site_logo, '/');
        // Check for webp variant
        $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
        $fullPathWebp = dirname(__DIR__, 3) . '/' . $webpPath;
        $fullPathOriginal = dirname(__DIR__, 3) . '/' . $path;

        $baseDir = realpath(dirname(__DIR__, 3));
        $resolvedWebp = realpath($fullPathWebp);
        $resolvedOrig = realpath($fullPathOriginal);

        if ($resolvedWebp && str_starts_with($resolvedWebp, $baseDir) && $path !== $webpPath) {
            $pixel = file_get_contents($resolvedWebp);
            $contentType = 'image/webp';
        } elseif ($resolvedOrig && str_starts_with($resolvedOrig, $baseDir)) {
            $pixel = file_get_contents($resolvedOrig);
            $ext = strtolower(pathinfo($fullPathOriginal, PATHINFO_EXTENSION));
            $contentType = match ($ext) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                'gif' => 'image/gif',
                default => 'image/png'
            };
        } else {
            // Ultimate fallback to 1x1 invisible gif if file is missing completely
            $pixel = base64_decode('R0lGODlhAQABAJAAAP8AAAAAACH5BAUQAAAALAAAAAABAAEAAAICBAEAOw==');
            $contentType = 'image/gif';
        }

        header("Content-Type: $contentType");
        header('Content-Length: ' . strlen($pixel));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $pixel;
        exit;
    }

    /**
     * Subscribes a recipient email address to the newsletter.
     *
     * @return void
     */
    public function subscribe(): void
    {
        $this->requireMethod('POST');

        $raw = ($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"));
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            $data = request()->getPostArray();
        }

        $email = trim($data['email'] ?? '');
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            log_action("Newsletter - Invalid email", null, ["email" => $email]);
            $this->jsonResponse(false, [], 'Neplatny email.', 400);
        }

        $result = Marketing::subscribeNewsletter($email);

        if ($result === 'exists') {
            log_action("Newsletter - Already subscribed", null, ["email" => $email]);
            $this->jsonResponse(true, ['message' => 'Email uz je prihlaseny.']);
        } elseif ($result === true) {
            log_action("Newsletter - Success", null, ["email" => $email]);
            $this->jsonResponse(true, ['message' => 'Dakujeme za odber.']);
        } else {
            log_action("Newsletter - Save failed", null, ["email" => $email]);
            $this->jsonResponse(false, [], 'Ulozenie zlyhalo.', 500);
        }
    }
}
