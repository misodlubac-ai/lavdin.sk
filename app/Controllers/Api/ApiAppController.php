<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Classes\Database;
use Exception;
use Throwable;
use App\Models\User;
use App\Models\Analytics;
use App\Models\Company;

use function count;
use function defined;
use function in_array;
use function intval;

if (!defined('IN_LAVDIN')) {
    exit;
}

use App\Core\Http\Request;
use App\Core\Http\Response;

/**
 * Controller handling global application API requests, telemetry, and utilities.
 */
class ApiAppController extends \App\Core\Classes\BaseController
{
    /**
     * Ingests pageview tracking, heartbeat telemetry, and event analytics.
     *
     * @return void
     */
    public function analytics(): void
    {
        $this->requireMethod('POST');

        $raw_input = ($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"));
        $data = json_decode($raw_input, true);

        if (!$data) {
            $this->jsonResponse(false, [], 'Invalid JSON', 400);
        }

        $action = $data['action'] ?? '';
        $page_view_id = $data['page_view_id'] ?? '';
        $session_id = $data['session_id'] ?? '';

        if (empty($action) || empty($page_view_id) || empty($session_id)) {
            $this->jsonResponse(false, [], 'Missing required fields', 400);
        }

        $page_url = $data['page_url'] ?? '';
        $page_title = $data['page_title'] ?? '';
        $referrer = !empty($data['referrer']) ? $data['referrer'] : null;
        $duration = intval($data['duration'] ?? 0);
        $exit_destination = !empty($data['exit_destination']) ? $data['exit_destination'] : null;
        $clicks_data = isset($data['clicks_data']) ? json_encode($data['clicks_data'], JSON_UNESCAPED_UNICODE) : null;
        $user_id = $_SESSION['user_id'] ?? null;
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        $utm_source = !empty($data['utm_source']) ? substr($data['utm_source'], 0, 255) : null;
        $utm_medium = !empty($data['utm_medium']) ? substr($data['utm_medium'], 0, 255) : null;
        $utm_campaign = !empty($data['utm_campaign']) ? substr($data['utm_campaign'], 0, 255) : null;

        $event_category = !empty($data['event_category']) ? substr($data['event_category'], 0, 100) : null;
        $event_action_name = !empty($data['event_action']) ? substr($data['event_action'], 0, 100) : null;
        $event_label = !empty($data['event_label']) ? substr($data['event_label'], 0, 255) : null;
        $event_value = intval($data['event_value'] ?? 1);
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        $company_id = null;
        if (isset($_SESSION['company_id'])) {
            $company_id = intval($_SESSION['company_id']);
        }
        session_write_close();

        if (!empty($page_url)) {
            $parsed_url = parse_url($page_url);
            $host = $parsed_url['host'] ?? '';
            if (!empty($host)) {
                if (strpos($host, ':') !== false) {
                    $host = explode(':', $host)[0];
                }
                $base_domain = defined('APP_DOMAIN') ? APP_DOMAIN : 'localhost';
                if ($host !== $base_domain && $host !== "www.$base_domain" && $host !== "panel.$base_domain" && !filter_var($host, FILTER_VALIDATE_IP) && $host !== 'localhost' && $host !== '127.0.0.1') {
                    $parts = explode('.', $host);
                    if (count($parts) > 2 || count($parts) == 2 && strpos($base_domain, '.') === false) {
                        $sub = strtolower($parts[0]);
                        if (!in_array($sub, ['www', 'panel', 'ftp', 'mail', 'forum', 'chat'])) {
                            try {
                                $comp_id = Database::getInstance()->fetchValue("SELECT id FROM companies WHERE subdomain = ?", [$sub]);
                                if ($comp_id) {
                                    $company_id = intval($comp_id);
                                }
                            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                                throw $e;
                            } catch (Throwable $e) {
                                error_log("API Error in AppController@analytics: " . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }

        try {
            $trackingData = [
                'session_id' => $session_id,
                'company_id' => $company_id,
                'user_id' => $user_id,
                'page_view_id' => $page_view_id,
                'page_url' => $page_url,
                'page_title' => $page_title,
                'referrer' => $referrer,
                'duration' => $duration,
                'exit_destination' => $exit_destination,
                'clicks_data' => $clicks_data,
                'ip_address' => $ip_address,
                'user_agent' => $user_agent,
                'utm_source' => $utm_source,
                'utm_medium' => $utm_medium,
                'utm_campaign' => $utm_campaign,
                'event_category' => $event_category,
                'event_action' => $event_action_name,
                'event_label' => $event_label,
                'event_value' => $event_value
            ];

            if ($action === 'event') {
                if (empty($event_category) || empty($event_action_name)) {
                    $this->jsonResponse(false, [], 'Missing event_category or event_action', 400);
                }
                Analytics::trackEvent($trackingData);
                $this->jsonResponse(true, []);
            }

            if ($action === 'enter') {
                Analytics::trackEnter($trackingData);
            } elseif ($action === 'exit') {
                Analytics::trackExit($trackingData);
            } else {
                Analytics::trackHeartbeat($trackingData);
            }

            $this->jsonResponse(true, []);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log("API Error in AppController@analytics: " . $e->getMessage());
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Marks the onboarding tutorial completed for the authenticated user.
     *
     * @return void
     */
    public function completeTutorial(): void
    {
        $this->requireAuth();
        try {
            $db = Database::getInstance();
            $db->execute("UPDATE users SET tutorial_completed = 1 WHERE id = ?", [$_SESSION['user_id']]);

            if (isset($_SESSION['start_tutorial'])) {
                unset($_SESSION['start_tutorial']);
            }

            $this->jsonResponse(true, []);
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->jsonResponse(false, [], $e->getMessage(), 500);
        }
    }

    /**
     * Retrieves documentation content for a specific user manual page.
     *
     * @return void
     */
    public function getManualPage(): void
    {
        $this->requireMethod('GET');

        if (empty($_SESSION['role']) && !isset($_SESSION['is_logged_in'])) {
            $this->jsonResponse(false, [], 'Unauthorized access.', 403);
        }

        $page = request()->get('page') ?? '';

        if (empty($page)) {
            $this->jsonResponse(false, [], 'Page parameter is required.', 400);
        }

        $manualPath = dirname(__DIR__, 2) . '/Views/Modals/global/manual.php';
        if (!is_readable($manualPath)) {
            $this->jsonResponse(false, [], 'Manual content not found.', 500);
        }

        require_once $manualPath;

        if (!isset($manual_pages) || !isset($manual_pages[$page])) {
            $this->jsonResponse(false, [], 'Manual page not found.', 404);
        }
        /**
         * @var mixed $manual_pages
         */
        $page_help = (array) ($manual_pages[$page] ?? []);

        $this->jsonResponse(true, [
            'title' => (string) ($page_help['title'] ?? ''),
            'icon' => (string) ($page_help['icon'] ?? ''),
            'content' => (string) ($page_help['content'] ?? '')
        ]);
    }

    /**
     * Adds an authenticated user to a service waitlist.
     *
     * @return void
     */
    public function joinWaitlist(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $user_id = $this->requireAuth();

        $input = ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true));
        if (!$input) {
            $this->jsonResponse(false, [], 'Invalid JSON.', 400);
        }

        $company_id = (int) ($input['company_id'] ?? 0);
        $service_id = (int) ($input['service_id'] ?? 0);
        $employee_id = (int) ($input['employee_id'] ?? 0);
        $target_date = $input['target_date'] ?? '';

        if (!$company_id || !$service_id || !$target_date) {
            $this->jsonResponse(false, [], 'Chýbajúce parametre.', 400);
        }

        try {
            $db = Database::getInstance();
            $exists = $db->fetchValue("SELECT id FROM waitlists WHERE user_id = ? AND company_id = ? AND service_id = ? AND date = ?", [$user_id, $company_id, $service_id, $target_date]);
            if ($exists) {
                $this->jsonResponse(false, [], 'Už ste na zozname čakateľov na tento deň.', 400);
            }

            $db->execute("INSERT INTO waitlists (company_id, user_id, service_id, employee_id, date) VALUES (?, ?, ?, ?, ?)", [
                $company_id,
                $user_id,
                $service_id,
                $employee_id ?: null,
                $target_date
            ]);

            $this->jsonResponse(true, [], 'Boli ste úspešne pridaný na zoznam čakateľov. Budeme vás informovať, ak sa uvoľní termín.');
        } catch (\App\Core\Exceptions\HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            error_log('Waitlist error: ' . $e->getMessage());
            $this->jsonResponse(false, [], 'Nastala chyba.', 500);
        }
    }

    /**
     * Manages company announcements and notices (create/delete).
     *
     * @return void
     */
    public function manageNotices(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $user_id = $this->requireAuth();

        $role = $_SESSION['role'] ?? '';
        $is_admin = in_array($role, ['company_admin', 'superadmin']);

        if (!$is_admin) {
            $this->jsonResponse(false, [], 'Unauthorized', 403);
        }

        $company_id = $_SESSION['company_id'] ?? 0;
        $action = request()->post('action') ?? '';

        $company = new Company(Database::getInstance());

        if ($action === 'create') {
            $title = trim(request()->post('title') ?? '');
            $content = trim(request()->post('content') ?? '');
            $type = request()->post('type') ?? 'info';

            if (empty($title) || empty($content)) {
                $this->jsonResponse(false, [], 'Vyplňte názov a text oznamu.', 400);
            }

            if ($company->createNotice($company_id, $user_id, $title, $content, $type)) {
                $this->jsonResponse(true, []);
            } else {
                $this->jsonResponse(false, [], 'Chyba databázy.', 500);
            }
        } elseif ($action === 'delete') {
            $id = intval(request()->post('id') ?? 0);
            $target_company = ($role === 'superadmin') ? null : $company_id;

            if ($company->deleteNotice($id, $target_company)) {
                $this->jsonResponse(true, []);
            } else {
                $this->jsonResponse(false, [], 'Chyba databázy alebo oznam neexistuje.', 500);
            }
        } else {
            $this->jsonResponse(false, [], 'Neplatná akcia.', 400);
        }
    }

    /**
     * Increments and records view count for an event.
     *
     * @param Request $request
     * @return Response
     */
    public function markEventSeen(Request $request): Response
    {
        $input = $request->all();
        $event_id = (int)($input['event_id'] ?? 0);

        if ($event_id > 0) {
            $key = "event_shown_count_$event_id";
            if (!isset($_SESSION[$key])) {
                $_SESSION[$key] = 0;
            }
            $_SESSION[$key]++;

            return Response::json(['success' => true, 'data' => ['count' => $_SESSION[$key]]]);
        }

        return Response::json(['success' => false, 'message' => 'Invalid event ID'], 400);
    }

    /**
     * Performs reverse geocoding via OpenStreetMap Nominatim proxy.
     *
     * @param Request $request
     * @return Response
     */
    public function reverseGeocode(Request $request): Response
    {
        $lat = $request->get('lat');
        $lon = $request->get('lon');

        if (!$lat || !$lon) {
            return Response::json(['success' => false, 'message' => 'Missing coordinates'], 400);
        }

        $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=" . urlencode((string) $lat) . "&lon=" . urlencode((string) $lon) . "&accept-language=sk&email=support@lavdin.sk";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'lavdin.sk Backend Proxy/1.0');
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        if ($httpcode >= 200 && $httpcode < 300 && $response) {
            // We need to return it as a direct Response if it's raw JSON, or we can use Response::json.
            // Since Nominatim returns raw JSON, we can just echo it and exit, or return a custom Response.
            // For now, let's keep the legacy approach of echoing and exiting to ensure identical behavior
            header('Content-Type: application/json');
            echo $response;
            exit;
        } else {
            return Response::json([
                'success' => false,
                'message' => 'Failed to fetch from Nominatim',
                'data' => [
                    'http_code' => $httpcode,
                    'curl_error' => $error
                ]
            ], $httpcode ?: 500);
        }
    }

    /**
     * Updates notification popup read/dismissal status for the current user.
     *
     * @param Request $request
     * @return Response
     */
    public function updatePopupStatus(Request $request): Response
    {
        $user_id = $this->requireAuth();

        if ($request->post('action') === 'mark_read') {
            try {
                $this->container->get(User::class)->markPopupShown($user_id);
                return Response::json(['success' => true, 'message' => "Popup bol označený ako prečítaný."]);
            } catch (\App\Core\Exceptions\HttpResponseException $e) {
                throw $e;
            } catch (Throwable $e) {
                error_log("API Error in AppController@updatePopupStatus: " . $e->getMessage());
                log_action("Popup Error", $user_id, $e->getMessage());
                return Response::json(['success' => false, 'message' => "Chyba na serveri"], 500);
            }
        }

        return Response::json(['success' => false, 'message' => "Neplatná požiadavka"], 400);
    }

    /**
     * Switches the active application localization language.
     *
     * @param Request $request
     * @return Response
     */
    public function setLocale(Request $request): Response
    {
        $locale = $request->get('locale') ?? 'sk';
        $allowed = ['sk', 'en', 'cz', 'hu'];
        if (in_array($locale, $allowed, true)) {
            \App\Core\Classes\Translator::getInstance()->setLocale($locale);
        }

        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        if (strpos($referer, '/api/app/set-locale') !== false) {
            $referer = '/';
        }

        header("Location: $referer");
        exit;
    }
}
