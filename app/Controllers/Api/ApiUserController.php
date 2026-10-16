<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Media;
use App\Models\User;
use App\Core\Classes\Database;

use function array_key_exists;
use function count;
use function defined;
use function floatval;
use function in_array;
use function intval;
use function ord;
use function strlen;

if (!defined('IN_LAVDIN')) {
    exit;
}

/**
 * User & Profile Management API Controller handling company landing profile edits, user account settings,
 * community rule acceptance, content reporting, avatar/banner uploads, public forum profile cards, and chat contact lists.
 *
 * Depends on:
 * - `App\Models\User`, `App\Models\Company`, `App\Models\Employee`, `App\Models\Media`, `App\Models\LegalAcceptance`
 * - `App\Core\Classes\Database`, `App\Core\Http\Request`, `App\Core\Http\Response`
 */
class ApiUserController extends \App\Core\Classes\BaseController
{
    /**
     * Updates allowlisted company landing page profile fields (`Company::updateProfile()`).
     *
     * @param Request $request
     * @return Response
     */
    public function updateProfile(Request $request): Response
    {
        $this->requireCsrf();

        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin', 'superadmin'])) {
            return Response::json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }
        if ($role === 'company_admin' && !isset($_SESSION['company_id'])) {
            return Response::json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $company_id = $request->post('company_id', $_SESSION['company_id'] ?? null);

        if (!$company_id) {
            return Response::json(['success' => false, 'message' => 'Missing company ID.'], 400);
        }

        if ($role !== 'superadmin') {
            if ((int) $company_id !== (int) $_SESSION['company_id']) {
                return Response::json(['success' => false, 'message' => 'Unauthorized: You can only update your own company.'], 403);
            }
        }

        $data = $request->all();

        $allowed_fields = [
            'name',
            'hero_title',
            'hero_title_color',
            'hero_badge',
            'hero_description',
            'hero_rating',
            'hero_reviews_count',
            'about_title',
            'about_subtitle',
            'about_text',
            'about_text_2',
            'about_title_2',
            'about_text_3',
            'about_text_4',
            'about_highlight',
            'about_label',
            'services_title',
            'services_label',
            'contact_phone',
            'contact_email',
            'contact_address',
            'contact_hours',
            'reviews_title',
            'reviews_label',
            'contact_title',
            'contact_subtitle',
            'location_subtitle',
            'theme_layout',
            'social_instagram',
            'social_facebook',
            'social_tiktok',
            'social_web',
            'category',
            'primary_color',
            'secondary_color'
        ];

        $clean_data = [];
        foreach ($data as $key => $val) {
            if (in_array($key, $allowed_fields)) {
                if ($key === 'hero_rating') {
                    $val = floatval(str_replace(',', '.', $val));
                    if ($val < 0) {
                        $val = 0;
                    }
                    if ($val > 5) {
                        $val = 5;
                    }
                } elseif ($key === 'hero_reviews_count') {
                    $val = intval($val);
                    if ($val < 0) {
                        $val = 0;
                    }
                }
                $clean_data[$key] = $val;
            }
        }

        if (empty($clean_data)) {
            return Response::json(['success' => false, 'message' => 'No valid fields provided for update.'], 400);
        }

        $company_id = (int) $company_id;

        if ($this->container->get(Company::class)->updateProfile($company_id, $clean_data)) {
            return Response::json(['success' => true, 'updated_fields' => array_keys($clean_data), 'message' => 'Profile updated successfully.']);
        } else {
            return Response::json(['success' => false, 'message' => 'Failed to update profile. Check server logs.'], 500);
        }
    }

    /**
     * Handles personal account mutations (`update_profile`, `update_password`, `delete_account`, `toggle_login_confirmation`)
     * while blocking mass-assignment privilege escalation attempts.
     *
     * @return void
     */
    public function updateAccount(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $user_id = $this->requireAuth();

        $content_type = $_SERVER['CONTENT_TYPE'] ?? '';
        $input = (strpos($content_type, 'application/json') !== false) ? ($GLOBALS['JSON_INPUT'] ?? json_decode($GLOBALS['RAW_INPUT'] ?? file_get_contents("php://input"), true)) ?? [] : request()->getPostArray();

        $csrf_token = $input['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $this->jsonResponse(false, [], 'Neplatný CSRF token.', 403);
        }

        $action = $input['action'] ?? '';

        $protected_fields = ['role', 'is_active', 'company_id', 'user_id', 'id', 'deleted_at', 'permissions'];
        foreach ($protected_fields as $field) {
            if (array_key_exists($field, $input)) {
                log_action("SECURITY ALERT: Privilege Hijack Attempt", $user_id, [
                    "attempted_field" => $field,
                    "value" => $input[$field],
                    "action" => $action
                ]);
                $this->jsonResponse(false, [], 'Bezpečnostný systém: Zaznamenaný pokus o neoprávnenú zmenu systémových oprávnení.', 403);
            }
        }

        switch ($action) {
            case 'update_profile':
                $firstname = trim($input['firstname'] ?? '');
                $lastname = trim($input['lastname'] ?? '');
                $email = trim($input['email'] ?? '');

                $field_errors = [];
                if (empty($firstname)) {
                    $field_errors['firstname'] = 'Meno je povinné.';
                }
                if (empty($lastname)) {
                    $field_errors['lastname'] = 'Priezvisko je povinné.';
                }
                if (empty($email)) {
                    $field_errors['email'] = 'Email je povinný.';
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $field_errors['email'] = 'Neplatný formát emailu.';
                }

                if (!empty($field_errors)) {
                    $this->jsonResponse(false, $field_errors, 'Prosím opravte chyby vo formulári.', 422);
                }

                $res = $this->container->get(User::class)->updateProfile($user_id, $input);

                if ($res['success']) {
                    $_SESSION['logged_user_name'] = $firstname;
                    $_SESSION['logged_user_surname'] = $lastname;
                    $_SESSION['username'] = "$firstname $lastname";
                    log_action("Profile Updated", $user_id, ["fields" => "name,email,phone"]);

                    $this->jsonResponse(true, [
                        'firstname' => $firstname,
                        'lastname' => $lastname,
                        'email' => $email,
                        'phone' => trim($input['phone'] ?? ''),
                        'display_name' => "$firstname $lastname"
                    ]);
                } else {
                    log_action("Profile Update Failed", $user_id, ["action" => $action]);
                    $this->jsonResponse(false, $res['field_errors'] ?? [], $res['error'], $res['code'] ?? 500);
                }
                break;

            case 'update_password':
                $current_password = $input['current_password'] ?? '';
                $new_password = $input['new_password'] ?? '';
                $confirm_password = $input['confirm_password'] ?? '';

                $field_errors = [];
                if (empty($current_password)) {
                    $field_errors['current_password'] = 'Zadajte súčasné heslo.';
                }
                if (empty($new_password)) {
                    $field_errors['new_password'] = 'Zadajte nové heslo.';
                } elseif (strlen($new_password) < 6) {
                    $field_errors['new_password'] = 'Heslo musí mať aspoň 8 znakov.';
                }
                if ($new_password !== $confirm_password) {
                    $field_errors['confirm_password'] = 'Nové heslá sa nezhodujú.';
                }

                if (!empty($field_errors)) {
                    $this->jsonResponse(false, $field_errors, 'Prosím opravte chyby vo formulári.', 422);
                }

                $res = $this->container->get(User::class)->changePassword($user_id, $current_password, $new_password);

                if ($res['success']) {
                    log_action("Password Changed", $user_id);
                    $this->jsonResponse(true, []);
                } else {
                    log_action("Password Change Failed", $user_id);
                    $this->jsonResponse(false, $res['field_errors'] ?? [], $res['error'], $res['code'] ?? 500);
                }
                break;

            case 'delete_account':
                $password = $input['password'] ?? '';

                if (empty($password)) {
                    $this->jsonResponse(false, ['password' => 'Heslo je povinné.'], 'Pre potvrdenie zadajte heslo.', 422);
                }

                $res = $this->container->get(User::class)->deactivateAccount($user_id, $password);

                if ($res['success']) {
                    log_action("Account Deleted", $user_id);
                    session_destroy();
                    $this->jsonResponse(true, ['redirect' => '/']);
                } else {
                    log_action("Account Deactivation Failed", $user_id);
                    $this->jsonResponse(false, $res['field_errors'] ?? [], $res['error'], $res['code'] ?? 500);
                }
                break;

            case 'toggle_login_confirmation':
                $enabled = !empty($input['enabled']) ? 1 : 0;
                $db = Database::getInstance();
                $res = $db->execute("UPDATE users SET login_confirmation_enabled = ? WHERE id = ?", [$enabled, $user_id]);

                if ($res) {
                    log_action("Login Confirmation Setting Updated", $user_id, ["enabled" => $enabled]);
                    $this->jsonResponse(true, []);
                } else {
                    $this->jsonResponse(false, [], 'Chyba pri ukladaní nastavenia.', 500);
                }
                break;

            default:
                $this->jsonResponse(false, [], 'Neznáma akcia: ' . htmlspecialchars($action), 400);
        }
    }

    /**
     * Records the authenticated user's acceptance of the Community Rules (`LegalAcceptance::recordAcceptance()`).
     *
     * @return void
     */
    public function acceptCommunityRules(): void
    {
        $this->requireMethod('POST');
        $user_id = $this->requireAuth();
        $this->requireCsrf();

        $legalAcceptance = new \App\Models\LegalAcceptance(Database::getInstance());
        if ($legalAcceptance->recordAcceptance($user_id, null, 'community', 'first_community_action')) {
            $this->jsonResponse(true, [], 'Pravidlá komunity boli úspešne prijaté.');
        } else {
            $this->jsonResponse(false, [], 'Chyba pri ukladaní prijatia pravidiel.', 500);
        }
    }

    /**
     * Submits a user content moderation report into the `reports` table.
     *
     * @return void
     */
    public function reportContent(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

        // Get JSON body if any
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }

        $content_type = trim($data['content_type'] ?? '');
        $content_id = (int)($data['content_id'] ?? 0);
        $content_url = trim($data['content_url'] ?? '');
        $reason_category = trim($data['reason_category'] ?? '');
        $details = trim($data['details'] ?? '');

        if (!$content_type || !$reason_category) {
            $this->jsonResponse(false, [], 'Chýbajú povinné údaje.', 400);
        }

        $db = Database::getInstance();
        $success = $db->execute(
            "INSERT INTO reports (reporter_id, content_type, content_id, content_url, reason_category, details, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')",
            [$user_id, $content_type, $content_id, $content_url, $reason_category, $details]
        );

        if ($success) {
            $this->jsonResponse(true, [], 'Obsah bol úspešne nahlásený.');
        } else {
            $this->jsonResponse(false, [], 'Chyba pri ukladaní nahlásenia.', 500);
        }
    }

    /**
     * Uploads and replaces a user or employee avatar image (`Media::replace()`) and updates the database path.
     *
     * @return void
     */
    public function uploadAvatar(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();
        $user_id = $this->requireAuth();

        $type = request()->post('type') ?? 'user';
        $company_id = $_SESSION['company_id'] ?? null;
        $role = $_SESSION['role'] ?? '';

        $target_emp_id = ($type === 'employee') ? (request()->hasPost('id') ? (int) request()->post('id') : null) : null;

        if ($type === 'employee' && $target_emp_id && !in_array($role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], "Nemáte oprávnenie meniť fotku iným zamestnancom.", 403);
        }

        $oldPath = null;
        $oldPath = ($type === 'employee' && $company_id) ? ($target_emp_id ? Employee::getAvatarPath($target_emp_id, $company_id) : Employee::getAvatarPathByUserId($user_id, $company_id)) : $this->container->get(User::class)->getAvatarPath($user_id);

        $webPath = Media::replace($oldPath, $_FILES['image'], 'uploads/avatars', [
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'max_size' => 2 * 1024 * 1024
        ]);

        if (!$webPath) {
            $this->jsonResponse(false, [], "Nepodarilo sa nahrať súbor. Skontrolujte formát (JPG, PNG, WebP, GIF) a veľkosť (max 2MB).", 400);
        }

        $success = false;
        $success = ($type === 'employee' && $company_id) ? ($target_emp_id ? Employee::updateAvatar($target_emp_id, $company_id, $webPath) : Employee::updateAvatarByUserId($user_id, $company_id, $webPath)) : $this->container->get(User::class)->updateAvatar($user_id, $webPath);

        if ($success) {
            log_action("Avatar Uploaded", $user_id, ["type" => $type, "path" => $webPath]);
            $this->jsonResponse(true, ['path' => Media::getUrl($webPath)], "Profilová fotka bola úspešne aktualizovaná.");
        } else {
            log_action("Avatar DB Update Failed", $user_id, ["type" => $type, "path" => $webPath]);
            Media::delete($webPath);
            $this->jsonResponse(false, [], "Nepodarilo sa aktualizovať databázu.", 500);
        }
    }

    /**
     * Uploads and replaces a company profile image field (`banner_image`, `about_image_primary`, `about_image_secondary`, `about_logo`, `auth_visual_bg`).
     *
     * @return void
     */
    public function uploadProfileImage(): void
    {
        $this->requireMethod('POST');
        $this->requireCsrf();

        $role = $_SESSION['role'] ?? '';
        if (!in_array($role, ['company_admin', 'superadmin'])) {
            $this->jsonResponse(false, [], "Neoprávnený prístup.", 403);
        }
        if ($role === 'company_admin' && !isset($_SESSION['company_id'])) {
            $this->jsonResponse(false, [], "Neoprávnený prístup.", 403);
        }

        $allowed_fields = ['banner_image', 'about_image_primary', 'about_image_secondary', 'about_logo', 'auth_visual_bg'];
        $field = request()->post('field') ?? '';
        if (!in_array($field, $allowed_fields)) {
            $this->jsonResponse(false, [], "Neplatné pole pre nahrávanie.", 400);
        }

        $company_id = request()->post('company_id') ?? $_SESSION['company_id'] ?? null;
        if (!$company_id) {
            $this->jsonResponse(false, [], "Chýbajúce ID spoločnosti.", 400);
        }

        if ($role !== 'superadmin') {
            if ((int) $company_id !== (int) $_SESSION['company_id']) {
                $this->jsonResponse(false, [], "Neoprávnený prístup k ID spoločnosti.", 403);
            }
        }
        $company_id = (int) $company_id;

        $profile = $this->container->get(Company::class)->getProfileData($company_id);
        $oldPath = $profile[$field] ?? null;

        $webPath = Media::replace($oldPath, $_FILES['image'], "uploads/companies/$company_id", [
            'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'max_size' => 5 * 1024 * 1024
        ]);

        if (!$webPath) {
            $this->jsonResponse(false, [], "Nepodarilo sa nahrať súbor. Skontrolujte formát (JPG, PNG, WebP, GIF) a veľkosť (max 5MB).", 400);
        }

        if ($this->container->get(Company::class)->updateProfile($company_id, [$field => $webPath])) {
            log_action("Profile Image Upload", null, ["company_id" => $company_id, "field" => $field, "path" => $webPath]);
            $this->jsonResponse(true, ['path' => Media::getUrl($webPath)], 'Obrázok bol úspešne aktualizovaný.');
        } else {
            Media::delete($webPath);
            $this->jsonResponse(false, [], "Nepodarilo sa uložiť cestu k obrázku do databázy.", 500);
        }
    }

    /**
     * Returns public user profile card metadata, forum post/topic counts, and recent community activity.
     *
     * @param Request $request
     * @return Response
     */
    public function getProfile(Request $request): Response
    {
        $viewed_user_id = (int) $request->get('id', 0);
        if (!$viewed_user_id) {
            return Response::json(['success' => false, 'message' => 'Invalid User ID'], 400);
        }

        $db = Database::getInstance();

        $user = $db->fetchRow(
            "SELECT u.id, u.username, u.firstname, u.lastname, u.user_profile, u.created_at, u.role, u.company_id, c.name as company_name, c.subdomain as company_subdomain, cat.name as company_category
             FROM users u 
             LEFT JOIN companies c ON u.company_id = c.id 
             LEFT JOIN business_categories cat ON c.category_id = cat.id
             WHERE u.id = ? LIMIT 1",
            [$viewed_user_id]
        );

        if (!$user) {
            return Response::json(['success' => false, 'message' => 'User not found'], 404);
        }

        $profile_display_name = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
        if ($profile_display_name === '') {
            $profile_display_name = $user['username'] ?? '';
        }
        if ($profile_display_name === '') {
            $profile_display_name = 'Anonymný používateľ';
        }

        $member_since = $user['created_at'] ? date('d.m.Y', strtotime($user['created_at'])) : '—';
        $avatar = $user['user_profile'] ?? '';
        $profile_initial = mb_strtoupper(mb_substr($profile_display_name, 0, 1));
        $palette = ['#6366f1', '#3b82f6', '#3b82f6', '#3b82f6', '#ef4444', '#3b82f6'];
        $avatar_color = $palette[ord($profile_initial) % count($palette)];

        $post_count = (int) $db->fetchValue("SELECT COUNT(*) FROM forum_posts WHERE user_id = ?", [$viewed_user_id]);
        $topic_count = (int) $db->fetchValue("SELECT COUNT(*) FROM forum_topics WHERE user_id = ?", [$viewed_user_id]);
        $review_count = (int) $db->fetchValue("SELECT COUNT(*) FROM company_reviews WHERE user_id = ?", [$viewed_user_id]);
        $reservation_count = (int) $db->fetchValue("SELECT COUNT(*) FROM orders WHERE user_id = ?", [$viewed_user_id]);

        $recent_topics = $db->fetchAll("
            SELECT t.id, t.title, t.created_at, c.name as category_name,
                /* UPDATE 2 [FOR-004]: exclude the initial topic post from reply counts. */
                (SELECT GREATEST(COUNT(*) - 1, 0) FROM forum_posts p WHERE p.topic_id = t.id) as replies
            FROM forum_topics t
            LEFT JOIN forum_categories c ON t.category_id = c.id
            WHERE t.user_id = ?
            ORDER BY t.created_at DESC LIMIT 5
        ", [$viewed_user_id]);

        $recent_posts = $db->fetchAll("
            SELECT p.id, p.content, p.created_at, t.id as topic_id, t.title as topic_title
            FROM forum_posts p
            JOIN forum_topics t ON p.topic_id = t.id
            WHERE p.user_id = ?
              /* UPDATE 2 [FOR-004]: recent replies must not include the topic initial post. */
              AND p.id <> (SELECT MIN(p0.id) FROM forum_posts p0 WHERE p0.topic_id = p.topic_id)
            ORDER BY p.created_at DESC LIMIT 5
        ", [$viewed_user_id]);

        foreach ($recent_topics as &$t) {
            $t['date_formatted'] = date('d.m.Y', strtotime($t['created_at']));
        }
        foreach ($recent_posts as &$p) {
            $p['date_formatted'] = date('d.m.Y H:i', strtotime($p['created_at']));
            $p['content_preview'] = strip_tags($p['content']);
        }

        $is_logged_in = isset($_SESSION['user_id']);
        $can_message = $is_logged_in && $_SESSION['user_id'] !== $user['id'];

        return Response::json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'display_name' => $profile_display_name,
                    'initial' => $profile_initial,
                    'avatar' => $avatar ? Media::getUrl($avatar) : null,
                    'avatar_color' => $avatar_color,
                    'member_since' => $member_since,
                    'role' => $user['role'],
                    'company_name' => $user['company_name'],
                    'company_subdomain' => $user['company_subdomain'],
                    'company_category' => $user['company_category']
                ],
                'stats' => [
                    'topics' => $topic_count,
                    'posts' => $post_count,
                    'reviews' => $review_count,
                    'reservations' => $reservation_count
                ],
                'activity' => [
                    'topics' => $recent_topics,
                    'posts' => $recent_posts
                ],
                'permissions' => [
                    'can_message' => $can_message
                ]
            ]
        ]);
    }

    /**
     * Fetches the contact list, unread message counts, last message previews, and online indicators for the chat sidebar.
     *
     * @return void
     */
    public function getUsersData(): void
    {
        $this->requireMethod('GET');

        if (!isset($_SESSION['username'])) {
            dashboard_log("[Chat API] get_users_data authentication failure. Session ID: " . session_id(), "error");
            echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
            exit;
        }

        $me = $_SESSION['username'];
        $role = $_SESSION['role'] ?? 'user';
        $user_id = $_SESSION['user_id'] ?? 0;
        session_write_close();

        $base_sql = "SELECT u.id, u.username, u.user_profile, u.last_active, u.role, u.company_id,
                        (SELECT COUNT(*) FROM users_chat WHERE sender_username = u.username AND reciever_username = ? AND msg_status = 'unread') as unread_count,
                        (SELECT msg_content FROM users_chat 
                         WHERE (sender_username = ? AND reciever_username = u.username) OR (sender_username = u.username AND reciever_username = ?)
                         ORDER BY msg_date DESC LIMIT 1) as last_msg_content,
                        (SELECT msg_date FROM users_chat 
                         WHERE (sender_username = ? AND reciever_username = u.username) OR (sender_username = u.username AND reciever_username = ?)
                         ORDER BY msg_date DESC LIMIT 1) as last_msg_date,
                        (SELECT sender_username FROM users_chat 
                         WHERE (sender_username = ? AND reciever_username = u.username) OR (sender_username = u.username AND reciever_username = ?)
                         ORDER BY msg_date DESC LIMIT 1) as last_msg_sender
                     FROM users u
                     WHERE u.username != ?";

        $db = Database::getInstance();

        if ($role === 'user') {
            $active_user_query = request()->get('user_name') ?? '';
            $sql = "$base_sql AND u.role IN ('superadmin','company_admin','employee')
                      AND (
                          u.role = 'superadmin'
                          OR EXISTS (SELECT 1 FROM user_contacts uc WHERE uc.user_id = ? AND uc.company_id = u.company_id)
                          OR EXISTS (SELECT 1 FROM users_chat uc2 WHERE uc2.sender_username = u.username AND uc2.reciever_username = ?)
                          OR u.username = ?
                      )";
            $users = $db->fetchAll($sql, [$me, $me, $me, $me, $me, $me, $me, $me, $user_id, $me, $active_user_query]);
        } elseif ($role === 'superadmin') {
            $active_user_query = request()->get('user_name') ?? '';
            $sql = "$base_sql AND (
                          u.role = 'superadmin'
                          OR EXISTS (SELECT 1 FROM users_chat uc WHERE (uc.sender_username = u.username AND uc.reciever_username = ?) OR (uc.sender_username = ? AND uc.reciever_username = u.username))
                          OR u.username = ?
                      )";
            $users = $db->fetchAll($sql, [$me, $me, $me, $me, $me, $me, $me, $me, $me, $me, $active_user_query]);
        } else {
            $my_company_id = $_SESSION['company_id'] ?? 0;
            $active_user_query = request()->get('user_name') ?? '';
            $sql = "$base_sql AND (
                          (u.role = 'superadmin' AND u.id = (SELECT MIN(id) FROM users WHERE role = 'superadmin'))
                          OR (u.role IN ('company_admin','employee') AND u.company_id = ?)
                          OR EXISTS (SELECT 1 FROM users_chat uc WHERE (uc.sender_username = u.username AND uc.reciever_username = ?) OR (uc.sender_username = ? AND uc.reciever_username = u.username))
                          OR u.username = ?
                      )";
            $users = $db->fetchAll($sql, [$me, $me, $me, $me, $me, $me, $me, $me, $my_company_id, $me, $me, $active_user_query]);
        }

        $now_ts = time();
        $active_user = request()->get('user_name') ?? '';
        $contacts = [];
        $my_company_id = $_SESSION['company_id'] ?? 0;

        foreach ($users as $u) {
            $uname = $u['username'];
            $avatar = Media::getUrl($u['user_profile'], '/assets/images/avatars/prof1.png');
            $is_online = is_user_online($u['id'] ?? 0, $u['last_active']);

            $is_team = $u['company_id'] !== 0 && $u['company_id'] == $my_company_id;

            $display_name = $uname;
            if ($u['role'] === 'superadmin') {
                $display_name = 'Lavdin Podpora 🛡️';
            } elseif ($is_team && $role !== 'user') {
                $display_name = "$uname (Tím)";
            }

            $unread_count = (int) ($u['unread_count'] ?? 0);
            $last_message = '';
            $last_message_time = '';

            if (!empty($u['last_msg_content'])) {
                $preview = mb_substr($u['last_msg_content'], 0, 45);
                if (mb_strlen($u['last_msg_content']) > 45) {
                    $preview .= '…';
                }
                $prefix = ($u['last_msg_sender'] === $me) ? 'Ty: ' : '';
                $last_message = "$prefix$preview";

                $msg_ts = strtotime($u['last_msg_date']);
                $last_message_time = (date('Y-m-d', $msg_ts) === date('Y-m-d')) ? date('H:i', $msg_ts) : date('d.m', $msg_ts);
            }

            $contacts[] = [
                'id' => $u['id'],
                'username' => $uname,
                'display_name' => $display_name,
                'avatar' => $avatar,
                'is_online' => $is_online,
                'status_text' => $is_online ? 'Active now' : 'Offline',
                'unread_count' => $unread_count,
                'last_message' => $last_message,
                'last_message_time' => $last_message_time,
                'role' => $u['role'],
                'is_active' => ($uname === $active_user),
                'is_team' => $is_team
            ];
        }

        if ($role === 'superadmin') {
            $s_rows = $db->fetchAll("
                SELECT session_id, visitor_name, MAX(created_at) as last_msg_date, 
                       COUNT(IF(is_read=0 AND sender_type='visitor',1,NULL)) as unread_count,
                       (SELECT message FROM support_messages sm2 WHERE sm2.session_id = sm.session_id ORDER BY created_at DESC LIMIT 1) as last_msg_content,
                       (SELECT sender_type FROM support_messages sm2 WHERE sm2.session_id = sm.session_id ORDER BY created_at DESC LIMIT 1) as last_msg_sender
                FROM support_messages sm
                GROUP BY session_id
                HAVING MAX(status) != 'closed'
            ");
            foreach ($s_rows as $s_row) {
                $sess_id = $s_row['session_id'];
                $visitor_name = $s_row['visitor_name'] ?: 'Neznámy hosť';
                $preview = mb_substr($s_row['last_msg_content'], 0, 45);
                if (mb_strlen($s_row['last_msg_content']) > 45) {
                    $preview .= '…';
                }
                $prefix = ($s_row['last_msg_sender'] === 'admin') ? 'Ty: ' : '';
                $msg_ts = strtotime($s_row['last_msg_date']);
                $last_message_time = (date('Y-m-d', $msg_ts) === date('Y-m-d')) ? date('H:i', $msg_ts) : date('d.m', $msg_ts);
                $contacts[] = [
                    'id' => 0,
                    'username' => "support_$sess_id",
                    'display_name' => "Podpora: $visitor_name",
                    'avatar' => Media::getUrl('', '/assets/images/avatars/prof1.png'),
                    'is_online' => true,
                    'status_text' => 'Live Chat',
                    'unread_count' => (int) $s_row['unread_count'],
                    'last_message' => "$prefix$preview",
                    'last_message_time' => $last_message_time,
                    'role' => 'visitor',
                    'is_active' => ("support_$sess_id" === $active_user),
                    'is_team' => false
                ];
            }
        }

        usort($contacts, function ($a, $b) {
            if ($a['unread_count'] !== $b['unread_count']) {
                return $b['unread_count'] <=> $a['unread_count'];
            }
            if ($a['is_team'] !== $b['is_team']) {
                return $b['is_team'] <=> $a['is_team'];
            }
            return ($b['last_message_time'] !== '') <=> ($a['last_message_time'] !== '');
        });

        echo json_encode(['status' => 'success', 'contacts' => $contacts]);
    }
}
