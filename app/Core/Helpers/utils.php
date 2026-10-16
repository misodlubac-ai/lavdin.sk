<?php

use App\Core\AdvancedLogger;
use App\Models\Media;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * General utility functions.
 */

if (!function_exists('dashboard_log')) {
    /**
     * Appends a log entry to storage/logs/dashboard.log and forwards to AdvancedLogger.
     *
     * @param mixed $message Log message or structured context
     * @param string $type Log severity level ('info', 'error', 'warning', etc.)
     * @return void
     */
    function dashboard_log(mixed $message, string $type = 'info')
    {
        // UPDATE 2 [CODE-LOGGER-001]: the imported App\Core\AdvancedLogger must be checked by its resolved class name.
        if (class_exists(AdvancedLogger::class)) {
            AdvancedLogger::log($message, $type);
        }

        $log_dir = dirname(__DIR__, 3) . '/storage/logs';
        if (!is_dir($log_dir)) {
            @mkdir($log_dir, 0755, true);
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $uid = $_SESSION['user_id'] ?? 'guest';
        $msg = "[" . date('Y-m-d H:i:s') . "] [" . strtoupper($type) . "] [IP: $ip] [UID: $uid] " . $message . "\n";
        file_put_contents("$log_dir/dashboard.log", $msg, FILE_APPEND);
    }
}

/**
 * Formats a date string according to the specified format.
 *
 * @param string|null $date Input date string
 * @param string $format Target date format (defaults to 'd.m.Y')
 * @return string Formatted date or empty string on invalid/empty input
 */
function lavdin_date_format(?string $date, string $format = 'd.m.Y'): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '';
    }
    return date($format, strtotime($date));
}

/**
 * Parses user input date into ISO format (YYYY-MM-DD).
 *
 * @param string|null $date Input date string in standard or European notation
 * @return string ISO date string or empty string
 */
function lavdin_date_parse(?string $date): string
{
    if (empty($date)) {
        return '';
    }
    $date = trim($date);
    if (preg_match('/^(\d{1,2})[\.\-\/](\d{1,2})[\.\-\/](\d{4})$/', $date, $matches)) {
        return sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
    }
    $ts = strtotime($date);
    return $ts ? date('Y-m-d', $ts) : '';
}

/**
 * Parses a datetime string into standard SQL datetime format (YYYY-MM-DD HH:MM:SS).
 *
 * @param string|null $datetime Input datetime string
 * @return string Formatted SQL datetime or empty string
 */
function lavdin_datetime_parse(?string $datetime): string
{
    if (empty($datetime)) {
        return '';
    }
    $datetime = str_replace('T', ' ', trim($datetime));
    $ts = strtotime($datetime);
    if ($ts) {
        return date('Y-m-d H:i:s', $ts);
    }
    if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})\s+(\d{1,2}):(\d{1,2})/', $datetime, $matches)) {
        return sprintf('%04d-%02d-%02d %02d:%02d:00', $matches[3], $matches[2], $matches[1], $matches[4], $matches[5]);
    }
    return '';
}

/**
 * Formats an SQL datetime string into localized presentation format.
 *
 * @param string|null $datetime Input SQL datetime
 * @param string $format Target format (default 'd.m.Y H:i')
 * @return string Formatted datetime or empty string
 */
function lavdin_datetime_format(?string $datetime, string $format = 'd.m.Y H:i'): string
{
    if (empty($datetime)) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

/**
 * Generates a formatted alphanumeric campaign promo token.
 *
 * @param string $prefix Token prefix code (default 'CP')
 * @param int $length Alphanumeric random character length (default 6)
 * @return string Formatted campaign token (e.g. 'CP-ABCD-EF')
 */
function generate_campaign_token(string $prefix = 'CP', int $length = 6)
{
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $res = "$prefix-";
    for ($i = 0; $i < $length; $i++) {
        $res .= $chars[random_int(0, strlen($chars) - 1)];
        if (($i + 1) % 4 === 0 && $i + 1 < $length) {
            $res .= '-';
        }
    }
    return $res;
}

if (!function_exists('get_company_url')) {
    /**
     * Resolves the canonical URL for a tenant company by subdomain.
     *
     * @param string $subdomain Tenant subdomain identifier
     * @return string Fully qualified company URL
     */
    function get_company_url(string $subdomain = ''): string
    {
        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'localhost';
        $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
        $is_local = strpos($domain, 'localhost') !== false || filter_var(explode(':', $domain)[0], FILTER_VALIDATE_IP);
        if (!empty($subdomain)) {
            return "$protocol$subdomain.$domain";
        }
        return $is_local ? "$protocol$domain" : "{$protocol}www.$domain";
    }
}

if (!function_exists('get_app_url')) {
    /**
     * Resolves the base application URL.
     *
     * @return string Fully qualified root application URL
     */
    function get_app_url(): string
    {
        $domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'localhost';
        $protocol = defined('APP_PROTOCOL') ? APP_PROTOCOL : 'https://';
        $is_local = strpos($domain, 'localhost') !== false || filter_var(explode(':', $domain)[0], FILTER_VALIDATE_IP);
        return $is_local ? "$protocol$domain" : "{$protocol}www.$domain";
    }
}

/**
 * Resolves the appropriate dashboard landing route based on active session role.
 *
 * @return string Dashboard path (e.g. '/admin/', '/superadmin/', '/user/', '/employee/')
 */
function get_dashboard_link(): string
{
    global $is_logged_in, $role, $user_role;
    $effectiveRole = (!empty($role) ? $role : null)
        ?? (!empty($user_role) ? $user_role : null)
        ?? ($_SESSION['active_role'] ?? $_SESSION['role'] ?? 'guest');
    $base = match ($effectiveRole) {
        'user' =>  '/user/',
        'employee' => '/employee/',
        'superadmin' => '/superadmin/',
        'admin', 'company_admin' => '/admin/',
        default => '/'
    };
    return $base;
}

/**
 * Generates iCalendar (.ics) event string for booking confirmation downloads.
 *
 * @param array{summary?: string, start: int, end: int, uid?: string} $data Appointment event details
 * @return string VCALENDAR/VEVENT formatted payload
 */
function generate_ics_content(array $data): string
{
    $summary = $data['summary'] ?? 'Rezervácia';
    $start = gmdate('Ymd\THis\Z', $data['start']);
    $end = gmdate('Ymd\THis\Z', $data['end']);
    $stamp = gmdate('Ymd\THis\Z', time());
    $fallback_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'localhost';
    $uid = $data['uid'] ?? uniqid() . '@' . $fallback_domain;

    $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Lavdin//NONSGML Event//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:REQUEST\r\nBEGIN:VEVENT\r\n";
    $ics .= "UID:$uid\r\nDTSTAMP:$stamp\r\nDTSTART:$start\r\nDTEND:$end\r\n";

    $summary = str_replace(["\r", "\n"], ' ', $summary);

    $ics .= "SUMMARY:" . preg_replace('/([\,;])/', '\\\$1', $summary) . "\r\n";
    $ics .= "END:VEVENT\r\nEND:VCALENDAR\r\n";
    return $ics;
}

/**
 * Fetches recent customer reviews for a given company.
 *
 * @param int $company_id Company identifier
 * @param int $limit Number of reviews to retrieve (default 3)
 * @return array<int, array<string, mixed>> List of review records
 */
function get_company_latest_reviews(int $company_id, int $limit = 3): array
{
    return \Database::getInstance()->fetchAll("
        SELECT r.*, MIN(u.id) as reviewer_user_id 
        FROM company_reviews r 
        LEFT JOIN users u ON r.user_name = CONCAT(u.firstname, ' ', u.lastname)
        WHERE r.company_id = ? 
        GROUP BY r.id
        ORDER BY r.created_at DESC 
        LIMIT ?
    ", [$company_id, $limit]);
}

/**
 * Validate an employee invite token.
 * Returns the company row (with at least 'id' and 'name') on success, or null on failure.
 */
function validate_invite_token(string $token): ?array
{
    if (empty($token)) {
        return null;
    }

    $db = \Database::getInstance();

    $invite = $db->fetchRow(
        "SELECT ei.*, c.id as company_id, c.name as name
         FROM employee_invites ei
         JOIN companies c ON c.id = ei.company_id
         WHERE ei.token = ?
           AND ei.used_at IS NULL
           AND ei.expires_at > NOW()
         LIMIT 1",
        [$token]
    );

    if (!$invite) {
        return null;
    }

    return [
        'id' => (int) $invite['company_id'],
        'name' => $invite['name'],
        'email' => $invite['email'] ?? null,
        'token' => $token,
    ];
}

/**
 * Get all main categories from the database.
 */
function get_all_categories(): array
{
    static $categories = null;
    if ($categories !== null) {
        return $categories;
    }

    try {
        if (class_exists('Database')) {
            $db = \Database::getInstance();
            $rows = $db->fetchAll("SELECT name FROM business_categories WHERE parent_id IS NULL ORDER BY name ASC");
            $categories = array_column($rows, 'name');
            $categories = array_unique([...$categories, 'Služba', 'Prevádzka', 'Prevádzkovateľ', 'Produkt']);
            sort($categories);
            return $categories;
        }
    } catch (\Throwable $e) {
        // Fallback if DB fails
    }

    $fallback = ['Školy a kurzy', 'Krása a zdravie', 'Odborné služby', 'Remeslá a stavba', 'Šport a voľný čas', 'Kurzy a vzdelávanie'];
    $fallback = array_unique([...$fallback, 'Služba', 'Prevádzka', 'Prevádzkovateľ', 'Produkt']);
    sort($fallback);
    return $fallback;
}

/**
 * Get all subcategories for a given main category name.
 */
function get_subcategories_for(string $mainCategoryName): array
{
    try {
        if (class_exists('Database')) {
            $db = \Database::getInstance();
            $rows = $db->fetchAll("
                SELECT sub.name 
                FROM business_categories sub
                JOIN business_categories parent ON sub.parent_id = parent.id
                WHERE parent.name = ? 
                ORDER BY sub.name ASC
            ", [$mainCategoryName]);
            return array_column($rows, 'name');
        }
    } catch (\Throwable $e) {
    }
    return [];
}

// Upload helper (depends on Media class)
if (!function_exists('upload_company_media')) {
    /**
     * Uploads company media assets to uploads/companies/{company_id}/{prefix}.
     *
     * @param int|null $company_id Company identifier
     * @param array $file $_FILES file structure
     * @param string $prefix Subfolder categorization prefix (default 'upload')
     * @return string|false Relative file path on success, false on validation failure
     */
    function upload_company_media(?int $company_id, array $file, string $prefix = 'upload'): string|false
    {
        $prefix = preg_replace('/[^a-zA-Z0-9_\-]/', '', $prefix);
        $subdir = $prefix ? "/$prefix" : '';
        return Media::upload($file, 'uploads/companies/' . (int) $company_id . $subdir, [
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'max_size' => 5 * 1024 * 1024
        ]);
    }
}

if (!function_exists('has_permission')) {
    /**
     * Verifies whether a specific user holds a named authorization permission.
     *
     * @param int $user_id User identifier
     * @param string $permissionKey Permission key to verify
     * @return bool True if permission is granted, false otherwise
     */
    function has_permission(int $user_id, string $permissionKey): bool
    {
        global $app;
        if (empty($user_id) || empty($app)) {
            return false;
        }
        try {
            return $app->get(\App\Core\PermissionGuard::class)->hasPermission((int) $user_id, $permissionKey);
        } catch (\Exception $e) {
            error_log('Permission check failed: ' . $e->getMessage());
            return false;
        }
    }
}

/** Global CSRF Functions */
if (!function_exists('generate_csrf_token')) {
    /**
     * Generates or retrieves the active session anti-CSRF token.
     *
     * @return string Cryptographic token string
     */
    function generate_csrf_token(): string
    {
        return \Security::generateCsrfToken();
    }
}
if (!function_exists('csrf_field')) {
    /**
     * Outputs an HTML hidden input tag containing the anti-CSRF token.
     *
     * @param string|null $field Input name attribute (default 'csrf_token')
     * @return void
     */
    function csrf_field(?string $field = 'csrf_token'): void
    {
        echo \Security::csrfField($field);
    }
}
if (!function_exists('verify_csrf_token')) {
    /**
     * Cryptographically validates an anti-CSRF token against the session token.
     *
     * @param mixed $token Inbound token to verify
     * @return bool True if valid, false otherwise
     */
    function verify_csrf_token(mixed $token): bool
    {
        return \Security::verifyCsrfToken($token);
    }
}
